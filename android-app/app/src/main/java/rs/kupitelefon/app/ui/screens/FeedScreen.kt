package rs.kupitelefon.app.ui.screens

import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.Image
import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.horizontalScroll
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.statusBarsPadding
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.LazyRow
import androidx.compose.foundation.lazy.grid.GridCells
import androidx.compose.foundation.lazy.grid.GridItemSpan
import androidx.compose.foundation.lazy.grid.LazyVerticalGrid
import androidx.compose.foundation.lazy.grid.itemsIndexed
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.lazy.itemsIndexed
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.text.KeyboardActions
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.Close
import androidx.compose.material.icons.filled.GridView
import androidx.compose.material.icons.filled.NotificationsActive
import androidx.compose.material.icons.filled.Search
import androidx.compose.material.icons.filled.Tune
import androidx.compose.material.icons.filled.ViewAgenda
import androidx.compose.material3.Button
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.DropdownMenu
import androidx.compose.material3.DropdownMenuItem
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.FilterChip
import androidx.compose.material3.FilterChipDefaults
import androidx.compose.material3.HorizontalDivider
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.ModalBottomSheet
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.OutlinedTextFieldDefaults
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.material3.pulltorefresh.PullToRefreshBox
import androidx.compose.material3.rememberModalBottomSheetState
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableIntStateOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.saveable.rememberSaveable
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.platform.LocalFocusManager
import androidx.compose.ui.res.painterResource
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.ImeAction
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import kotlinx.coroutines.delay
import kotlinx.coroutines.launch
import rs.kupitelefon.app.R
import rs.kupitelefon.app.data.model.AdCard
import rs.kupitelefon.app.data.model.FeedFilters
import rs.kupitelefon.app.data.model.SearchSuggestion
import rs.kupitelefon.app.data.repository.KupiTelefonRepository
import rs.kupitelefon.app.ui.components.AdGridCard
import rs.kupitelefon.app.ui.components.AdListCard
import rs.kupitelefon.app.ui.components.EmptyState
import rs.kupitelefon.app.ui.components.ErrorState
import rs.kupitelefon.app.ui.components.FeedSkeletonList

private val POPULAR_BRANDS = listOf(
    "Apple", "Samsung", "Xiaomi", "Huawei", "Honor", "Google", "OnePlus", "Motorola", "Realme", "Sony"
)

private val POPULAR_CITIES = listOf(
    "Beograd", "Novi Sad", "Niš", "Kragujevac", "Subotica", "Čačak", "Zrenjanin", "Pančevo", "Kraljevo", "Novi Pazar"
)

private val CONDITIONS = listOf("Novo", "Kao novo", "Polovno", "Oštećeno/Za delove")

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun FeedScreen(
    repository: KupiTelefonRepository,
    onAdClick: (Int) -> Unit,
    onSellerClick: (slug: String, sellerId: Int) -> Unit,
    onShowMessage: (String) -> Unit,
) {
    val scope = rememberCoroutineScope()
    val focusManager = LocalFocusManager.current
    val favoriteIds by repository.favoriteIds.collectAsState()

    var filters by remember { mutableStateOf(FeedFilters()) }
    var searchInput by rememberSaveable { mutableStateOf("") }
    var suggestions by remember { mutableStateOf<List<SearchSuggestion>>(emptyList()) }
    var showSuggestions by remember { mutableStateOf(false) }

    var items by remember { mutableStateOf<List<AdCard>>(emptyList()) }
    var topDeals by remember { mutableStateOf<List<AdCard>>(emptyList()) }
    var totalCount by remember { mutableIntStateOf(0) }
    var currentPage by remember { mutableIntStateOf(1) }
    var hasMore by remember { mutableStateOf(false) }
    var isLoading by remember { mutableStateOf(true) }
    var isRefreshing by remember { mutableStateOf(false) }
    var isLoadingMore by remember { mutableStateOf(false) }
    var errorMessage by remember { mutableStateOf<String?>(null) }

    var isGridView by rememberSaveable { mutableStateOf(false) }
    var showFilterSheet by remember { mutableStateOf(false) }
    var showSortMenu by remember { mutableStateOf(false) }

    fun loadPage(targetFilters: FeedFilters, page: Int, refresh: Boolean = false) {
        scope.launch {
            if (page == 1) {
                if (refresh) isRefreshing = true else isLoading = true
                errorMessage = null
            } else {
                if (isLoadingMore || !hasMore) return@launch
                isLoadingMore = true
            }
            repository.getAds(targetFilters, page)
                .onSuccess { res ->
                    items = if (page == 1) res.items else (items + res.items).distinctBy { it.id }
                    if (page == 1) {
                        topDeals = res.topDeals
                    }
                    totalCount = res.total
                    currentPage = res.page
                    hasMore = res.hasMore
                    errorMessage = null
                }
                .onFailure { err ->
                    val msg = repository.parseError(err)
                    if (page == 1 && items.isEmpty()) errorMessage = msg else onShowMessage(msg)
                }
            isLoading = false
            isRefreshing = false
            isLoadingMore = false
        }
    }

    LaunchedEffect(filters) {
        loadPage(filters, page = 1)
    }

    LaunchedEffect(searchInput) {
        if (searchInput.trim().length < 2) {
            suggestions = emptyList()
            showSuggestions = false
            return@LaunchedEffect
        }
        delay(220)
        suggestions = repository.getSearchSuggestions(searchInput)
        showSuggestions = suggestions.isNotEmpty()
    }

    fun submitSearch(query: String) {
        showSuggestions = false
        focusManager.clearFocus()
        searchInput = query
        filters = filters.copy(query = query.trim())
    }

    Column(
        modifier = Modifier
            .fillMaxSize()
            .background(MaterialTheme.colorScheme.background),
    ) {
        // Branded compact top bar + search
        Surface(
            color = MaterialTheme.colorScheme.surface,
            shadowElevation = 1.dp,
        ) {
            Column(
                modifier = Modifier
                    .fillMaxWidth()
                    .statusBarsPadding()
                    .padding(horizontal = 12.dp, vertical = 8.dp),
                verticalArrangement = Arrangement.spacedBy(8.dp),
            ) {
                Row(
                    modifier = Modifier.fillMaxWidth(),
                    verticalAlignment = Alignment.CenterVertically,
                    horizontalArrangement = Arrangement.SpaceBetween,
                ) {
                    Row(
                        verticalAlignment = Alignment.CenterVertically,
                        horizontalArrangement = Arrangement.spacedBy(8.dp),
                    ) {
                        Image(
                            painter = painterResource(id = R.drawable.ic_brand_logo),
                            contentDescription = "KupiTelefon",
                            modifier = Modifier
                                .size(30.dp)
                                .clip(CircleShape),
                        )
                        Row {
                            Text(
                                text = "Kupi",
                                fontSize = 20.sp,
                                fontWeight = FontWeight.ExtraBold,
                                color = MaterialTheme.colorScheme.primary,
                            )
                            Text(
                                text = "Telefon",
                                fontSize = 20.sp,
                                fontWeight = FontWeight.ExtraBold,
                                color = MaterialTheme.colorScheme.onSurface,
                            )
                        }
                    }

                    if (totalCount > 0) {
                        Text(
                            text = "$totalCount oglasa",
                            fontSize = 12.sp,
                            fontWeight = FontWeight.SemiBold,
                            color = MaterialTheme.colorScheme.onSurfaceVariant,
                        )
                    }
                }

                // Search input
                OutlinedTextField(
                    value = searchInput,
                    onValueChange = { searchInput = it },
                    placeholder = {
                        Text("Pretraži telefon, model, grad ili servis…", fontSize = 14.sp)
                    },
                    singleLine = true,
                    leadingIcon = {
                        Icon(Icons.Filled.Search, contentDescription = null, modifier = Modifier.size(20.dp))
                    },
                    trailingIcon = {
                        if (searchInput.isNotBlank()) {
                            IconButton(onClick = { submitSearch("") }) {
                                Icon(Icons.Filled.Close, contentDescription = "Obriši pretragu", modifier = Modifier.size(18.dp))
                            }
                        }
                    },
                    shape = RoundedCornerShape(12.dp),
                    colors = OutlinedTextFieldDefaults.colors(
                        unfocusedContainerColor = MaterialTheme.colorScheme.surfaceVariant,
                        focusedContainerColor = MaterialTheme.colorScheme.surface,
                        unfocusedBorderColor = MaterialTheme.colorScheme.outline,
                    ),
                    keyboardOptions = KeyboardOptions(imeAction = ImeAction.Search),
                    keyboardActions = KeyboardActions(onSearch = { submitSearch(searchInput) }),
                    modifier = Modifier.fillMaxWidth(),
                )

                // Autocomplete dropdown
                if (showSuggestions && suggestions.isNotEmpty()) {
                    Surface(
                        shape = RoundedCornerShape(10.dp),
                        border = BorderStroke(1.dp, MaterialTheme.colorScheme.outline),
                        tonalElevation = 2.dp,
                        modifier = Modifier.fillMaxWidth(),
                    ) {
                        Column {
                            suggestions.take(6).forEachIndexed { idx, s ->
                                Row(
                                    modifier = Modifier
                                        .fillMaxWidth()
                                        .clickable { submitSearch(s.label) }
                                        .padding(horizontal = 12.dp, vertical = 10.dp),
                                    horizontalArrangement = Arrangement.SpaceBetween,
                                    verticalAlignment = Alignment.CenterVertically,
                                ) {
                                    Column(modifier = Modifier.weight(1f)) {
                                        Text(s.label, fontSize = 14.sp, fontWeight = FontWeight.SemiBold)
                                        if (s.sub.isNotBlank()) {
                                            Text(s.sub, fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                                        }
                                    }
                                    Text(
                                        text = when (s.type) {
                                            "brand" -> "Brend"
                                            "city" -> "Grad"
                                            "model" -> "Model"
                                            else -> "Pretraga"
                                        },
                                        fontSize = 11.sp,
                                        color = MaterialTheme.colorScheme.onSurfaceVariant,
                                    )
                                }
                                if (idx < suggestions.take(6).lastIndex) {
                                    HorizontalDivider(color = MaterialTheme.colorScheme.outline.copy(alpha = 0.5f))
                                }
                            }
                        }
                    }
                }

                // Single clean category pill strip
                val categories = listOf(
                    "" to "Sve",
                    "telefon" to "Telefoni",
                    "delovi" to "Delovi",
                    "oprema" to "Oprema",
                    "servis" to "Servis",
                )
                Row(
                    modifier = Modifier
                        .fillMaxWidth()
                        .horizontalScroll(rememberScrollState()),
                    horizontalArrangement = Arrangement.spacedBy(7.dp),
                ) {
                    categories.forEach { (key, label) ->
                        val selected = filters.category == key
                        FilterChip(
                            selected = selected,
                            onClick = { filters = filters.copy(category = key) },
                            label = {
                                Text(label, fontWeight = if (selected) FontWeight.Bold else FontWeight.Medium)
                            },
                            shape = RoundedCornerShape(99.dp),
                            colors = FilterChipDefaults.filterChipColors(
                                selectedContainerColor = MaterialTheme.colorScheme.primary,
                                selectedLabelColor = MaterialTheme.colorScheme.onPrimary,
                            ),
                        )
                    }
                }
            }
        }

        // Controls bar: Filteri | Sort | List/Grid
        Row(
            modifier = Modifier
                .fillMaxWidth()
                .padding(horizontal = 12.dp, vertical = 8.dp),
            horizontalArrangement = Arrangement.spacedBy(8.dp),
            verticalAlignment = Alignment.CenterVertically,
        ) {
            Surface(
                onClick = { showFilterSheet = true },
                shape = RoundedCornerShape(10.dp),
                color = if (filters.activeFilterCount > 0) MaterialTheme.colorScheme.primaryContainer else MaterialTheme.colorScheme.surface,
                border = BorderStroke(
                    1.dp,
                    if (filters.activeFilterCount > 0) MaterialTheme.colorScheme.primary else MaterialTheme.colorScheme.outline
                ),
            ) {
                Row(
                    modifier = Modifier.padding(horizontal = 12.dp, vertical = 8.dp),
                    verticalAlignment = Alignment.CenterVertically,
                    horizontalArrangement = Arrangement.spacedBy(5.dp),
                ) {
                    Icon(
                        imageVector = Icons.Filled.Tune,
                        contentDescription = null,
                        tint = if (filters.activeFilterCount > 0) MaterialTheme.colorScheme.primary else MaterialTheme.colorScheme.onSurface,
                        modifier = Modifier.size(16.dp),
                    )
                    Text(
                        text = if (filters.activeFilterCount > 0) "Filteri (${filters.activeFilterCount})" else "Filteri",
                        fontSize = 13.sp,
                        fontWeight = FontWeight.Bold,
                        color = if (filters.activeFilterCount > 0) MaterialTheme.colorScheme.primary else MaterialTheme.colorScheme.onSurface,
                    )
                }
            }

            Box(modifier = Modifier.weight(1f)) {
                val sortLabel = when (filters.sort) {
                    "price_asc" -> "Cena: najniža"
                    "price_desc" -> "Cena: najviša"
                    else -> "Najnovije"
                }
                Surface(
                    onClick = { showSortMenu = true },
                    shape = RoundedCornerShape(10.dp),
                    color = MaterialTheme.colorScheme.surface,
                    border = BorderStroke(1.dp, MaterialTheme.colorScheme.outline),
                    modifier = Modifier.fillMaxWidth(),
                ) {
                    Text(
                        text = "$sortLabel ▾",
                        fontSize = 13.sp,
                        fontWeight = FontWeight.Medium,
                        modifier = Modifier.padding(horizontal = 12.dp, vertical = 8.dp),
                    )
                }
                DropdownMenu(
                    expanded = showSortMenu,
                    onDismissRequest = { showSortMenu = false },
                ) {
                    listOf(
                        "newest" to "Najnovije",
                        "price_asc" to "Cena: najniža",
                        "price_desc" to "Cena: najviša",
                    ).forEach { (key, label) ->
                        DropdownMenuItem(
                            text = { Text(label, fontWeight = if (filters.sort == key) FontWeight.Bold else FontWeight.Normal) },
                            onClick = {
                                showSortMenu = false
                                filters = filters.copy(sort = key)
                            },
                        )
                    }
                }
            }

            Surface(
                shape = RoundedCornerShape(10.dp),
                border = BorderStroke(1.dp, MaterialTheme.colorScheme.outline),
                color = MaterialTheme.colorScheme.surface,
            ) {
                Row {
                    Box(
                        modifier = Modifier
                            .background(if (!isGridView) MaterialTheme.colorScheme.primary else Color.Transparent)
                            .clickable { isGridView = false }
                            .padding(horizontal = 10.dp, vertical = 7.dp),
                    ) {
                        Icon(
                            imageVector = Icons.Filled.ViewAgenda,
                            contentDescription = "Lista",
                            tint = if (!isGridView) MaterialTheme.colorScheme.onPrimary else MaterialTheme.colorScheme.onSurfaceVariant,
                            modifier = Modifier.size(18.dp),
                        )
                    }
                    Box(
                        modifier = Modifier
                            .background(if (isGridView) MaterialTheme.colorScheme.primary else Color.Transparent)
                            .clickable { isGridView = true }
                            .padding(horizontal = 10.dp, vertical = 7.dp),
                    ) {
                        Icon(
                            imageVector = Icons.Filled.GridView,
                            contentDescription = "Mreža",
                            tint = if (isGridView) MaterialTheme.colorScheme.onPrimary else MaterialTheme.colorScheme.onSurfaceVariant,
                            modifier = Modifier.size(18.dp),
                        )
                    }
                }
            }
        }

        // Brzo čuvanje aktivne pretrage za obaveštenja
        if (filters.query.isNotBlank() || filters.activeFilterCount > 0) {
            val currentUser by repository.currentUser.collectAsState()
            Row(
                modifier = Modifier
                    .fillMaxWidth()
                    .padding(horizontal = 12.dp)
                    .padding(bottom = 8.dp),
                horizontalArrangement = Arrangement.SpaceBetween,
                verticalAlignment = Alignment.CenterVertically,
            ) {
                Surface(
                    onClick = {
                        if (currentUser == null) {
                            onShowMessage("Prijavi se u Moj nalog da sačuvaš pretragu za obaveštenja.")
                        } else {
                            scope.launch {
                                repository.createSavedSearch(filters)
                                    .onSuccess { msg -> onShowMessage(msg) }
                                    .onFailure { err -> onShowMessage(repository.parseError(err)) }
                            }
                        }
                    },
                    shape = RoundedCornerShape(10.dp),
                    color = MaterialTheme.colorScheme.primaryContainer,
                    border = BorderStroke(1.dp, MaterialTheme.colorScheme.primary.copy(alpha = 0.5f)),
                ) {
                    Row(
                        modifier = Modifier.padding(horizontal = 11.dp, vertical = 6.dp),
                        verticalAlignment = Alignment.CenterVertically,
                        horizontalArrangement = Arrangement.spacedBy(5.dp),
                    ) {
                        Icon(
                            imageVector = Icons.Filled.NotificationsActive,
                            contentDescription = null,
                            tint = MaterialTheme.colorScheme.primary,
                            modifier = Modifier.size(15.dp),
                        )
                        Text(
                            text = "Sačuvaj ovu pretragu (alarm)",
                            fontSize = 12.sp,
                            fontWeight = FontWeight.Bold,
                            color = MaterialTheme.colorScheme.onPrimaryContainer,
                        )
                    }
                }
                TextButton(
                    onClick = {
                        searchInput = ""
                        filters = FeedFilters()
                    },
                    contentPadding = PaddingValues(horizontal = 8.dp, vertical = 0.dp),
                ) {
                    Text("Poništi", fontSize = 12.sp, fontWeight = FontWeight.Bold)
                }
            }
        }

        // Main feed content
        PullToRefreshBox(
            isRefreshing = isRefreshing,
            onRefresh = { loadPage(filters, page = 1, refresh = true) },
            modifier = Modifier.weight(1f),
        ) {
            when {
                isLoading && items.isEmpty() -> FeedSkeletonList()
                errorMessage != null && items.isEmpty() -> ErrorState(
                    message = errorMessage ?: "Greška pri učitavanju.",
                    onRetry = { loadPage(filters, page = 1) },
                )
                items.isEmpty() -> EmptyState(
                    title = "Nema oglasa za ove filtere",
                    subtitle = "Probaj da proširiš pretragu ili poništi aktivne filtere.",
                    actionLabel = "Poništi filtere",
                    onAction = {
                        searchInput = ""
                        filters = FeedFilters()
                    },
                )
                isGridView -> {
                    val showTopDeals = topDeals.isNotEmpty() && filters.query.isBlank() && filters.activeFilterCount == 0
                    LazyVerticalGrid(
                        columns = GridCells.Fixed(2),
                        contentPadding = PaddingValues(start = 12.dp, end = 12.dp, top = 2.dp, bottom = 18.dp),
                        horizontalArrangement = Arrangement.spacedBy(10.dp),
                        verticalArrangement = Arrangement.spacedBy(10.dp),
                        modifier = Modifier.fillMaxSize(),
                    ) {
                        if (showTopDeals) {
                            item(span = { GridItemSpan(2) }) {
                                TopDealsStrip(
                                    deals = topDeals,
                                    favoriteIds = favoriteIds,
                                    onAdClick = onAdClick,
                                    onToggleFavorite = { adId ->
                                        scope.launch {
                                            repository.toggleFavorite(adId).onFailure {
                                                onShowMessage(repository.parseError(it))
                                            }
                                        }
                                    },
                                )
                            }
                        }
                        itemsIndexed(items, key = { _, ad -> ad.id }) { idx, ad ->
                            if (idx >= items.size - 4 && hasMore && !isLoadingMore) {
                                LaunchedEffect(currentPage) {
                                    loadPage(filters, page = currentPage + 1)
                                }
                            }
                            AdGridCard(
                                ad = ad,
                                isFavorite = favoriteIds.contains(ad.id) || ad.favorite,
                                onClick = { onAdClick(ad.id) },
                                onToggleFavorite = {
                                    scope.launch {
                                        repository.toggleFavorite(ad.id).onFailure {
                                            onShowMessage(repository.parseError(it))
                                        }
                                    }
                                },
                            )
                        }
                        if (isLoadingMore) {
                            item(span = { GridItemSpan(2) }) {
                                Box(
                                    modifier = Modifier
                                        .fillMaxWidth()
                                        .padding(16.dp),
                                    contentAlignment = Alignment.Center,
                                ) {
                                    CircularProgressIndicator(modifier = Modifier.size(28.dp))
                                }
                            }
                        }
                    }
                }
                else -> {
                    val showTopDeals = topDeals.isNotEmpty() && filters.query.isBlank() && filters.activeFilterCount == 0
                    LazyColumn(
                        contentPadding = PaddingValues(start = 12.dp, end = 12.dp, top = 2.dp, bottom = 18.dp),
                        verticalArrangement = Arrangement.spacedBy(10.dp),
                        modifier = Modifier.fillMaxSize(),
                    ) {
                        if (showTopDeals) {
                            item(key = "top_deals_strip") {
                                TopDealsStrip(
                                    deals = topDeals,
                                    favoriteIds = favoriteIds,
                                    onAdClick = onAdClick,
                                    onToggleFavorite = { adId ->
                                        scope.launch {
                                            repository.toggleFavorite(adId).onFailure {
                                                onShowMessage(repository.parseError(it))
                                            }
                                        }
                                    },
                                )
                            }
                        }
                        itemsIndexed(items, key = { _, ad -> ad.id }) { idx, ad ->
                            if (idx >= items.size - 4 && hasMore && !isLoadingMore) {
                                LaunchedEffect(currentPage) {
                                    loadPage(filters, page = currentPage + 1)
                                }
                            }
                            AdListCard(
                                ad = ad,
                                isFavorite = favoriteIds.contains(ad.id) || ad.favorite,
                                onClick = { onAdClick(ad.id) },
                                onToggleFavorite = {
                                    scope.launch {
                                        repository.toggleFavorite(ad.id).onFailure {
                                            onShowMessage(repository.parseError(it))
                                        }
                                    }
                                },
                                onSellerClick = if (ad.sellerShopSlug.isNotBlank()) {
                                    { onSellerClick(ad.sellerShopSlug, ad.sellerId) }
                                } else null,
                            )
                        }
                        if (isLoadingMore) {
                            item {
                                Box(
                                    modifier = Modifier
                                        .fillMaxWidth()
                                        .padding(16.dp),
                                    contentAlignment = Alignment.Center,
                                ) {
                                    CircularProgressIndicator(modifier = Modifier.size(28.dp))
                                }
                            }
                        }
                    }
                }
            }
        }
    }

    if (showFilterSheet) {
        FilterBottomSheet(
            initial = filters,
            onDismiss = { showFilterSheet = false },
            onApply = { next ->
                filters = next
                showFilterSheet = false
            },
            onReset = {
                searchInput = ""
                filters = FeedFilters()
                showFilterSheet = false
            },
        )
    }
}

@OptIn(ExperimentalMaterial3Api::class)
@Composable
private fun FilterBottomSheet(
    initial: FeedFilters,
    onDismiss: () -> Unit,
    onApply: (FeedFilters) -> Unit,
    onReset: () -> Unit,
) {
    val sheetState = rememberModalBottomSheetState(skipPartiallyExpanded = true)
    var draft by remember { mutableStateOf(initial) }

    ModalBottomSheet(
        onDismissRequest = onDismiss,
        sheetState = sheetState,
    ) {
        Column(
            modifier = Modifier
                .fillMaxWidth()
                .verticalScroll(rememberScrollState())
                .padding(horizontal = 16.dp, vertical = 4.dp),
            verticalArrangement = Arrangement.spacedBy(14.dp),
        ) {
            Row(
                modifier = Modifier.fillMaxWidth(),
                horizontalArrangement = Arrangement.SpaceBetween,
                verticalAlignment = Alignment.CenterVertically,
            ) {
                Text("Filteri oglasa", style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.Bold)
                TextButton(onClick = onReset) { Text("Poništi sve") }
            }

            // Namera
            Text("Namera", fontWeight = FontWeight.Bold, fontSize = 13.sp)
            Row(horizontalArrangement = Arrangement.spacedBy(8.dp), modifier = Modifier.horizontalScroll(rememberScrollState())) {
                listOf("" to "Sve", "sell" to "Prodajem", "buy" to "Tražim", "trade" to "Zamena").forEach { (k, lbl) ->
                    FilterChip(
                        selected = draft.listingType == k,
                        onClick = { draft = draft.copy(listingType = k) },
                        label = { Text(lbl) },
                    )
                }
            }

            // Brend
            Text("Brend", fontWeight = FontWeight.Bold, fontSize = 13.sp)
            Row(horizontalArrangement = Arrangement.spacedBy(8.dp), modifier = Modifier.horizontalScroll(rememberScrollState())) {
                FilterChip(
                    selected = draft.brand.isBlank(),
                    onClick = { draft = draft.copy(brand = "") },
                    label = { Text("Svi") },
                )
                POPULAR_BRANDS.forEach { b ->
                    FilterChip(
                        selected = draft.brand.equals(b, ignoreCase = true),
                        onClick = { draft = draft.copy(brand = if (draft.brand == b) "" else b) },
                        label = { Text(b) },
                    )
                }
            }

            // Grad
            Text("Grad", fontWeight = FontWeight.Bold, fontSize = 13.sp)
            Row(horizontalArrangement = Arrangement.spacedBy(8.dp), modifier = Modifier.horizontalScroll(rememberScrollState())) {
                FilterChip(
                    selected = draft.location.isBlank(),
                    onClick = { draft = draft.copy(location = "") },
                    label = { Text("Svi gradovi") },
                )
                POPULAR_CITIES.forEach { city ->
                    FilterChip(
                        selected = draft.location.equals(city, ignoreCase = true),
                        onClick = { draft = draft.copy(location = if (draft.location == city) "" else city) },
                        label = { Text(city) },
                    )
                }
            }

            // Stanje
            Text("Stanje", fontWeight = FontWeight.Bold, fontSize = 13.sp)
            Row(horizontalArrangement = Arrangement.spacedBy(8.dp), modifier = Modifier.horizontalScroll(rememberScrollState())) {
                FilterChip(
                    selected = draft.condition.isBlank(),
                    onClick = { draft = draft.copy(condition = "") },
                    label = { Text("Sve") },
                )
                CONDITIONS.forEach { cond ->
                    FilterChip(
                        selected = draft.condition == cond,
                        onClick = { draft = draft.copy(condition = if (draft.condition == cond) "" else cond) },
                        label = { Text(cond) },
                    )
                }
            }

            // Cena
            Text("Cena (€)", fontWeight = FontWeight.Bold, fontSize = 13.sp)
            Row(horizontalArrangement = Arrangement.spacedBy(8.dp), modifier = Modifier.fillMaxWidth()) {
                OutlinedTextField(
                    value = draft.minPrice,
                    onValueChange = { draft = draft.copy(minPrice = it.filter(Char::isDigit)) },
                    label = { Text("Od €") },
                    singleLine = true,
                    keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
                    modifier = Modifier.weight(1f),
                )
                OutlinedTextField(
                    value = draft.maxPrice,
                    onValueChange = { draft = draft.copy(maxPrice = it.filter(Char::isDigit)) },
                    label = { Text("Do €") },
                    singleLine = true,
                    keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
                    modifier = Modifier.weight(1f),
                )
            }
            Row(horizontalArrangement = Arrangement.spacedBy(8.dp), modifier = Modifier.horizontalScroll(rememberScrollState())) {
                listOf(
                    Triple("do 100€", "", "100"),
                    Triple("100–300€", "100", "300"),
                    Triple("300–600€", "300", "600"),
                    Triple("600€+", "600", ""),
                ).forEach { (label, min, max) ->
                    val on = draft.minPrice == min && draft.maxPrice == max
                    FilterChip(
                        selected = on,
                        onClick = {
                            draft = if (on) draft.copy(minPrice = "", maxPrice = "")
                            else draft.copy(minPrice = min, maxPrice = max)
                        },
                        label = { Text(label) },
                    )
                }
            }

            // Baterija BH%
            Text("Zdravlje baterije (BH)", fontWeight = FontWeight.Bold, fontSize = 13.sp)
            Row(horizontalArrangement = Arrangement.spacedBy(8.dp), modifier = Modifier.horizontalScroll(rememberScrollState())) {
                listOf("" to "Sve", "80" to "80%+", "85" to "85%+", "90" to "90%+", "95" to "95%+").forEach { (v, lbl) ->
                    FilterChip(
                        selected = draft.minBattery == v,
                        onClick = { draft = draft.copy(minBattery = v) },
                        label = { Text(lbl) },
                    )
                }
            }

            Row(
                modifier = Modifier
                    .fillMaxWidth()
                    .padding(vertical = 12.dp),
                horizontalArrangement = Arrangement.spacedBy(10.dp),
            ) {
                OutlinedButton(
                    onClick = onDismiss,
                    modifier = Modifier.weight(1f),
                ) {
                    Text("Zatvori")
                }
                Button(
                    onClick = { onApply(draft) },
                    modifier = Modifier.weight(2f),
                ) {
                    Text("Primeni filtere", fontWeight = FontWeight.Bold)
                }
            }
            Spacer(Modifier.height(16.dp))
        }
    }
}

@Composable
private fun TopDealsStrip(
    deals: List<AdCard>,
    favoriteIds: Set<Int>,
    onAdClick: (Int) -> Unit,
    onToggleFavorite: (Int) -> Unit,
) {
    Surface(
        shape = RoundedCornerShape(16.dp),
        color = MaterialTheme.colorScheme.primaryContainer.copy(alpha = 0.35f),
        border = BorderStroke(1.dp, MaterialTheme.colorScheme.primary.copy(alpha = 0.3f)),
        modifier = Modifier.fillMaxWidth(),
    ) {
        Column(
            modifier = Modifier.padding(vertical = 10.dp),
            verticalArrangement = Arrangement.spacedBy(8.dp),
        ) {
            Column(modifier = Modifier.padding(horizontal = 12.dp)) {
                Text(
                    text = "🔥 Top prilike danas",
                    fontSize = 15.sp,
                    fontWeight = FontWeight.ExtraBold,
                    color = MaterialTheme.colorScheme.onSurface,
                )
                Text(
                    text = "Telefoni sa cenom ispod proseka na KupiTelefon",
                    fontSize = 11.5.sp,
                    color = MaterialTheme.colorScheme.onSurfaceVariant,
                )
            }
            LazyRow(
                contentPadding = PaddingValues(horizontal = 12.dp),
                horizontalArrangement = Arrangement.spacedBy(10.dp),
            ) {
                items(deals, key = { "deal_${it.id}" }) { dealAd ->
                    Box(modifier = Modifier.width(172.dp)) {
                        AdGridCard(
                            ad = dealAd,
                            isFavorite = favoriteIds.contains(dealAd.id) || dealAd.favorite,
                            onClick = { onAdClick(dealAd.id) },
                            onToggleFavorite = { onToggleFavorite(dealAd.id) },
                            showSeller = false,
                        )
                    }
                }
            }
        }
    }
}
