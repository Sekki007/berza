package rs.kupitelefon.app.ui.screens

import androidx.compose.animation.AnimatedVisibility
import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.background
import androidx.compose.foundation.border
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
import androidx.compose.foundation.layout.offset
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.lazy.grid.GridCells
import androidx.compose.foundation.lazy.grid.GridItemSpan
import androidx.compose.foundation.lazy.grid.LazyVerticalGrid
import androidx.compose.foundation.lazy.grid.itemsIndexed
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.ArrowBack
import androidx.compose.material.icons.automirrored.filled.ViewList
import androidx.compose.material.icons.filled.Call
import androidx.compose.material.icons.filled.Close
import androidx.compose.material.icons.filled.GridView
import androidx.compose.material.icons.filled.LocationOn
import androidx.compose.material.icons.filled.Search
import androidx.compose.material.icons.filled.Share
import androidx.compose.material.icons.filled.Star
import androidx.compose.material.icons.filled.Storefront
import androidx.compose.material.icons.filled.Verified
import androidx.compose.material3.Button
import androidx.compose.material3.ButtonDefaults
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.DropdownMenu
import androidx.compose.material3.DropdownMenuItem
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.HorizontalDivider
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.OutlinedTextFieldDefaults
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.material3.TopAppBar
import androidx.compose.material3.TopAppBarDefaults
import androidx.compose.material3.pulltorefresh.PullToRefreshBox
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
import androidx.compose.ui.graphics.Brush
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import coil.compose.AsyncImage
import kotlinx.coroutines.delay
import kotlinx.coroutines.launch
import rs.kupitelefon.app.data.model.AdCard
import rs.kupitelefon.app.data.model.SellerInfo
import rs.kupitelefon.app.data.model.ShopCategoryItem
import rs.kupitelefon.app.data.model.ShopCounts
import rs.kupitelefon.app.data.repository.KupiTelefonRepository
import rs.kupitelefon.app.ui.components.AdGridCard
import rs.kupitelefon.app.ui.components.AdListCard
import rs.kupitelefon.app.ui.components.EmptyState
import rs.kupitelefon.app.ui.components.ErrorState
import rs.kupitelefon.app.ui.components.ExternalActions
import rs.kupitelefon.app.ui.theme.KtBlueVerified
import rs.kupitelefon.app.ui.theme.KtGreen
import rs.kupitelefon.app.ui.theme.KtGreenDark
import rs.kupitelefon.app.ui.theme.KtGreenSoft
import rs.kupitelefon.app.ui.theme.KtYellow
import java.util.Locale

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun ShopScreen(
    slug: String?,
    sellerId: Int?,
    repository: KupiTelefonRepository,
    onBack: () -> Unit,
    onAdClick: (Int) -> Unit,
    onShowMessage: (String) -> Unit,
) {
    val context = LocalContext.current
    val scope = rememberCoroutineScope()
    val favoriteIds by repository.favoriteIds.collectAsState()

    var seller by remember { mutableStateOf<SellerInfo?>(null) }
    var counts by remember { mutableStateOf(ShopCounts()) }
    var serverBrands by remember { mutableStateOf<List<String>>(emptyList()) }
    var shopCategories by remember { mutableStateOf<List<ShopCategoryItem>>(emptyList()) }
    var items by remember { mutableStateOf<List<AdCard>>(emptyList()) }
    var filteredTotal by remember { mutableIntStateOf(0) }

    var selectedType by remember { mutableStateOf("") }
    var selectedShopCat by remember { mutableStateOf("") }
    var selectedBrand by remember { mutableStateOf("") }
    var selectedSort by remember { mutableStateOf("newest") }
    var searchQuery by remember { mutableStateOf("") }
    var isGridView by rememberSaveable { mutableStateOf(true) }
    var showSortMenu by remember { mutableStateOf(false) }
    var bioExpanded by remember { mutableStateOf(false) }

    var page by remember { mutableIntStateOf(1) }
    var hasMore by remember { mutableStateOf(false) }
    var isLoading by remember { mutableStateOf(true) }
    var isRefreshing by remember { mutableStateOf(false) }
    var isLoadingMore by remember { mutableStateOf(false) }
    var error by remember { mutableStateOf<String?>(null) }

    fun load(targetPage: Int, refresh: Boolean = false) {
        scope.launch {
            if (targetPage == 1) {
                if (refresh) isRefreshing = true else isLoading = true
                error = null
            } else {
                if (isLoadingMore || !hasMore) return@launch
                isLoadingMore = true
            }
            repository.getShop(
                slug = slug,
                sellerId = sellerId,
                type = selectedType,
                query = searchQuery,
                brand = selectedBrand,
                cat = selectedShopCat,
                sort = selectedSort,
                page = targetPage,
            )
                .onSuccess { res ->
                    seller = res.seller
                    counts = res.counts
                    if (res.brands.isNotEmpty()) serverBrands = res.brands
                    if (res.shopCategories.isNotEmpty()) shopCategories = res.shopCategories
                    items = if (targetPage == 1) res.items else (items + res.items).distinctBy { it.id }
                    filteredTotal = res.total
                    page = res.page
                    hasMore = res.hasMore
                }
                .onFailure {
                    error = repository.parseError(it)
                }
            isLoading = false
            isRefreshing = false
            isLoadingMore = false
        }
    }

    LaunchedEffect(slug, sellerId, selectedType, selectedBrand, selectedShopCat, selectedSort) {
        load(1)
    }

    LaunchedEffect(searchQuery) {
        delay(280)
        load(1)
    }

    // Brendovi iz baze + fallback iz učitanih oglasa (radi i pre git pull-a na VPS-u!)
    val availableBrands = remember(serverBrands, items) {
        if (serverBrands.isNotEmpty()) serverBrands
        else items.map { it.brand.trim() }.filter { it.isNotBlank() }.distinct().sorted()
    }

    // Lokalna dopuna filtriranja/sortiranja za trenutni odziv čak i pre ažuriranja servera
    val displayItems = remember(items, selectedBrand, selectedSort) {
        val base = if (selectedBrand.isNotBlank() && serverBrands.isEmpty()) {
            items.filter { it.brand.equals(selectedBrand, ignoreCase = true) || it.title.contains(selectedBrand, ignoreCase = true) }
        } else {
            items
        }
        when (selectedSort) {
            "price_asc" -> base.sortedBy { extractNumericPrice(it.price) ?: Long.MAX_VALUE }
            "price_desc" -> base.sortedByDescending { extractNumericPrice(it.price) ?: -1L }
            else -> base
        }
    }

    fun shareShop() {
        val s = seller ?: return
        val url = s.shopUrl.ifBlank {
            val sl = s.shopSlug.ifBlank { s.username }
            "https://kupitelefon.rs/izlog/$sl"
        }
        ExternalActions.shareText(context, "${s.name} — Izlog na KupiTelefon.rs", url)
    }

    Scaffold(
        topBar = {
            Column {
                TopAppBar(
                    title = {
                        Row(
                            verticalAlignment = Alignment.CenterVertically,
                            horizontalArrangement = Arrangement.spacedBy(5.dp),
                        ) {
                            Text(
                                text = seller?.name ?: "Izlog prodavca",
                                maxLines = 1,
                                overflow = TextOverflow.Ellipsis,
                                fontWeight = FontWeight.ExtraBold,
                                fontSize = 18.sp,
                            )
                            if (seller?.verifiedSeller == true) {
                                Icon(
                                    imageVector = Icons.Filled.Verified,
                                    contentDescription = "Verifikovan",
                                    tint = KtBlueVerified,
                                    modifier = Modifier.size(17.dp),
                                )
                            }
                        }
                    },
                    navigationIcon = {
                        IconButton(onClick = onBack) {
                            Icon(Icons.AutoMirrored.Filled.ArrowBack, contentDescription = "Nazad")
                        }
                    },
                    actions = {
                        if (seller != null) {
                            IconButton(onClick = ::shareShop) {
                                Icon(Icons.Filled.Share, contentDescription = "Podeli izlog", tint = KtGreen)
                            }
                        }
                    },
                    colors = TopAppBarDefaults.topAppBarColors(containerColor = MaterialTheme.colorScheme.surface),
                )
                HorizontalDivider(color = MaterialTheme.colorScheme.outline)
            }
        },
    ) { padding ->
        when {
            isLoading && seller == null -> Box(
                modifier = Modifier
                    .fillMaxSize()
                    .padding(padding),
                contentAlignment = Alignment.Center,
            ) { CircularProgressIndicator(color = KtGreen) }

            error != null && seller == null -> Box(
                modifier = Modifier
                    .fillMaxSize()
                    .padding(padding),
                contentAlignment = Alignment.Center,
            ) { ErrorState(message = error ?: "Izlog nije pronađen.", onRetry = { load(1) }) }

            else -> {
                val s = seller
                PullToRefreshBox(
                    isRefreshing = isRefreshing,
                    onRefresh = { load(1, refresh = true) },
                    modifier = Modifier
                        .fillMaxSize()
                        .padding(padding)
                        .background(MaterialTheme.colorScheme.background),
                ) {
                    LazyVerticalGrid(
                        columns = GridCells.Fixed(2),
                        contentPadding = PaddingValues(12.dp),
                        horizontalArrangement = Arrangement.spacedBy(10.dp),
                        verticalArrangement = Arrangement.spacedBy(10.dp),
                        modifier = Modifier.fillMaxSize(),
                    ) {
                        // =========================================================
                        // HERO KARTICA IZLOGA (BANER + LOGO + KPI + KONTAKT)
                        // =========================================================
                        if (s != null) {
                            item(span = { GridItemSpan(2) }) {
                                ShopHeroCard(
                                    seller = s,
                                    totalAdsCount = counts.all,
                                    bioExpanded = bioExpanded,
                                    onToggleBio = { bioExpanded = !bioExpanded },
                                    onCall = { s.callUrl?.let { ExternalActions.dial(context, it) } },
                                    onWhatsApp = { s.whatsappUrl?.let { ExternalActions.openUrl(context, it) } },
                                    onViber = { s.viberUrl?.let { ExternalActions.openUrl(context, it) } },
                                    onShare = ::shareShop,
                                )
                            }
                        }

                        // =========================================================
                        // PRETRAGA + KATEGORIJE + BRENDOVI + SORT & PRIKAZ
                        // =========================================================
                        item(span = { GridItemSpan(2) }) {
                            Column(verticalArrangement = Arrangement.spacedBy(10.dp)) {
                                // Pretraga u izlogu
                                OutlinedTextField(
                                    value = searchQuery,
                                    onValueChange = { searchQuery = it },
                                    placeholder = {
                                        Text(
                                            text = "Pretraži ponudu u ${s?.name ?: "izlogu"}…",
                                            fontSize = 14.sp,
                                        )
                                    },
                                    leadingIcon = { Icon(Icons.Filled.Search, contentDescription = null, tint = KtGreen) },
                                    trailingIcon = {
                                        if (searchQuery.isNotEmpty()) {
                                            IconButton(onClick = { searchQuery = "" }) {
                                                Icon(Icons.Filled.Close, contentDescription = "Obriši", modifier = Modifier.size(18.dp))
                                            }
                                        }
                                    },
                                    singleLine = true,
                                    shape = RoundedCornerShape(14.dp),
                                    colors = OutlinedTextFieldDefaults.colors(
                                        focusedContainerColor = MaterialTheme.colorScheme.surface,
                                        unfocusedContainerColor = MaterialTheme.colorScheme.surface,
                                        focusedBorderColor = KtGreen,
                                        unfocusedBorderColor = MaterialTheme.colorScheme.outline,
                                    ),
                                    modifier = Modifier.fillMaxWidth(),
                                )

                                // Glavni tabovi tipova oglasa (Sve / Telefoni / Delovi / Servis)
                                Row(
                                    horizontalArrangement = Arrangement.spacedBy(7.dp),
                                    modifier = Modifier.horizontalScroll(rememberScrollState()),
                                ) {
                                    ShopPillTab(
                                        label = "Sve (${counts.all})",
                                        selected = selectedType == "" && selectedShopCat == "",
                                        onClick = {
                                            selectedType = ""
                                            selectedShopCat = ""
                                        },
                                    )
                                    if (counts.telefon > 0) {
                                        ShopPillTab(
                                            label = "Telefoni (${counts.telefon})",
                                            selected = selectedType == "telefon" && selectedShopCat == "",
                                            onClick = {
                                                selectedType = "telefon"
                                                selectedShopCat = ""
                                            },
                                        )
                                    }
                                    if (counts.delovi > 0) {
                                        ShopPillTab(
                                            label = "Delovi/Oprema (${counts.delovi})",
                                            selected = selectedType == "delovi" && selectedShopCat == "",
                                            onClick = {
                                                selectedType = "delovi"
                                                selectedShopCat = ""
                                            },
                                        )
                                    }
                                    if (counts.servis > 0) {
                                        ShopPillTab(
                                            label = "Servis (${counts.servis})",
                                            selected = selectedType == "servis" && selectedShopCat == "",
                                            onClick = {
                                                selectedType = "servis"
                                                selectedShopCat = ""
                                            },
                                        )
                                    }
                                    // Prilagođene kategorije radnje ako ih prodavac ima
                                    shopCategories.forEach { cat ->
                                        ShopPillTab(
                                            label = "${cat.name} (${cat.count})",
                                            selected = selectedShopCat == cat.slug || selectedShopCat == cat.id,
                                            onClick = {
                                                selectedType = ""
                                                selectedShopCat = cat.slug.ifBlank { cat.id }
                                            },
                                        )
                                    }
                                }

                                // Brzi filter po brendovima iz ponude radnje
                                AnimatedVisibility(visible = availableBrands.size >= 2) {
                                    Row(
                                        horizontalArrangement = Arrangement.spacedBy(6.dp),
                                        modifier = Modifier.horizontalScroll(rememberScrollState()),
                                    ) {
                                        ShopBrandChip(
                                            label = "Svi brendovi",
                                            selected = selectedBrand.isBlank(),
                                            onClick = { selectedBrand = "" },
                                        )
                                        availableBrands.forEach { b ->
                                            ShopBrandChip(
                                                label = b,
                                                selected = selectedBrand.equals(b, ignoreCase = true),
                                                onClick = {
                                                    selectedBrand = if (selectedBrand.equals(b, ignoreCase = true)) "" else b
                                                },
                                            )
                                        }
                                    }
                                }

                                // Traka: Broj rezultata + Sortiranje + Grid / List prekidač
                                Row(
                                    modifier = Modifier.fillMaxWidth(),
                                    horizontalArrangement = Arrangement.spacedBy(8.dp),
                                    verticalAlignment = Alignment.CenterVertically,
                                ) {
                                    Text(
                                        text = "${if (filteredTotal > 0 && selectedBrand.isBlank()) filteredTotal else displayItems.size} oglasa",
                                        fontSize = 12.5.sp,
                                        fontWeight = FontWeight.Bold,
                                        color = MaterialTheme.colorScheme.onSurfaceVariant,
                                    )

                                    Box(modifier = Modifier.weight(1f)) {
                                        val sortLabel = when (selectedSort) {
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
                                                fontSize = 12.5.sp,
                                                fontWeight = FontWeight.SemiBold,
                                                modifier = Modifier.padding(horizontal = 11.dp, vertical = 8.dp),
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
                                            ).forEach { (key, lbl) ->
                                                DropdownMenuItem(
                                                    text = {
                                                        Text(
                                                            lbl,
                                                            fontWeight = if (selectedSort == key) FontWeight.Bold else FontWeight.Normal,
                                                            color = if (selectedSort == key) KtGreen else MaterialTheme.colorScheme.onSurface,
                                                        )
                                                    },
                                                    onClick = {
                                                        showSortMenu = false
                                                        selectedSort = key
                                                    },
                                                )
                                            }
                                        }
                                    }

                                    // Grid / List prekidač
                                    Surface(
                                        shape = RoundedCornerShape(10.dp),
                                        border = BorderStroke(1.dp, MaterialTheme.colorScheme.outline),
                                        color = MaterialTheme.colorScheme.surface,
                                    ) {
                                        Row {
                                            Box(
                                                modifier = Modifier
                                                    .clip(RoundedCornerShape(topStart = 10.dp, bottomStart = 10.dp))
                                                    .background(if (isGridView) KtGreen else Color.Transparent)
                                                    .clickable { isGridView = true }
                                                    .padding(horizontal = 10.dp, vertical = 7.dp),
                                            ) {
                                                Icon(
                                                    imageVector = Icons.Filled.GridView,
                                                    contentDescription = "Mreža",
                                                    tint = if (isGridView) Color.White else MaterialTheme.colorScheme.onSurfaceVariant,
                                                    modifier = Modifier.size(18.dp),
                                                )
                                            }
                                            Box(
                                                modifier = Modifier
                                                    .clip(RoundedCornerShape(topEnd = 10.dp, bottomEnd = 10.dp))
                                                    .background(if (!isGridView) KtGreen else Color.Transparent)
                                                    .clickable { isGridView = false }
                                                    .padding(horizontal = 10.dp, vertical = 7.dp),
                                            ) {
                                                Icon(
                                                    imageVector = Icons.AutoMirrored.Filled.ViewList,
                                                    contentDescription = "Lista",
                                                    tint = if (!isGridView) Color.White else MaterialTheme.colorScheme.onSurfaceVariant,
                                                    modifier = Modifier.size(18.dp),
                                                )
                                            }
                                        }
                                    }
                                }
                            }
                        }

                        // =========================================================
                        // PONUDA OGLASA (MREŽA ILI LISTA — BEZ PONAVLJANJA PRODAVCA)
                        // =========================================================
                        if (displayItems.isEmpty() && !isLoading) {
                            item(span = { GridItemSpan(2) }) {
                                EmptyState(
                                    title = "Nema oglasa za ovaj filter",
                                    subtitle = "Probaj drugi brend, kategoriju ili obriši tekst pretrage.",
                                    actionLabel = if (selectedBrand.isNotBlank() || selectedType.isNotBlank() || searchQuery.isNotBlank()) "Prikaži sve" else null,
                                    onAction = {
                                        selectedBrand = ""
                                        selectedType = ""
                                        selectedShopCat = ""
                                        searchQuery = ""
                                    },
                                )
                            }
                        } else if (isGridView) {
                            itemsIndexed(displayItems, key = { _, ad -> ad.id }) { idx, ad ->
                                if (idx >= displayItems.size - 4 && hasMore && !isLoadingMore) {
                                    LaunchedEffect(page) { load(page + 1) }
                                }
                                AdGridCard(
                                    ad = ad,
                                    isFavorite = favoriteIds.contains(ad.id) || ad.favorite,
                                    showSeller = false,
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
                        } else {
                            itemsIndexed(
                                items = displayItems,
                                key = { _, ad -> "list_${ad.id}" },
                                span = { _, _ -> GridItemSpan(2) },
                            ) { idx, ad ->
                                if (idx >= displayItems.size - 4 && hasMore && !isLoadingMore) {
                                    LaunchedEffect(page) { load(page + 1) }
                                }
                                AdListCard(
                                    ad = ad,
                                    isFavorite = favoriteIds.contains(ad.id) || ad.favorite,
                                    showSeller = false,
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
                        }

                        if (isLoadingMore) {
                            item(span = { GridItemSpan(2) }) {
                                Box(
                                    modifier = Modifier
                                        .fillMaxWidth()
                                        .padding(16.dp),
                                    contentAlignment = Alignment.Center,
                                ) { CircularProgressIndicator(modifier = Modifier.size(26.dp), color = KtGreen) }
                            }
                        }
                    }
                }
            }
        }
    }
}

@Composable
private fun ShopHeroCard(
    seller: SellerInfo,
    totalAdsCount: Int,
    bioExpanded: Boolean,
    onToggleBio: () -> Unit,
    onCall: () -> Unit,
    onWhatsApp: () -> Unit,
    onViber: () -> Unit,
    onShare: () -> Unit,
) {
    Card(
        shape = RoundedCornerShape(18.dp),
        colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
        border = BorderStroke(1.dp, MaterialTheme.colorScheme.outline),
        elevation = CardDefaults.cardElevation(defaultElevation = 2.dp),
        modifier = Modifier.fillMaxWidth(),
    ) {
        Column {
            // Gornji brendirani baner (prava cover slika ili luksuzni zeleni gradijent)
            Box(
                modifier = Modifier
                    .fillMaxWidth()
                    .height(84.dp),
            ) {
                if (!seller.coverUrl.isNullOrBlank()) {
                    AsyncImage(
                        model = seller.coverUrl,
                        contentDescription = null,
                        contentScale = ContentScale.Crop,
                        modifier = Modifier.fillMaxSize(),
                    )
                    Box(
                        modifier = Modifier
                            .fillMaxSize()
                            .background(
                                Brush.verticalGradient(
                                    listOf(Color(0x33000000), Color(0x88000000)),
                                )
                            ),
                    )
                } else {
                    Box(
                        modifier = Modifier
                            .fillMaxSize()
                            .background(
                                Brush.linearGradient(
                                    colors = listOf(Color(0xFF144D27), KtGreen, Color(0xFF2E8B47)),
                                )
                            ),
                    )
                }

                // Gornji desni bedž (Verifikovana radnja / Prodavac)
                if (seller.verifiedSeller || seller.isBusiness) {
                    Surface(
                        color = Color(0xD9FFFFFF),
                        shape = RoundedCornerShape(99.dp),
                        modifier = Modifier
                            .align(Alignment.TopEnd)
                            .padding(10.dp),
                    ) {
                        Row(
                            modifier = Modifier.padding(horizontal = 9.dp, vertical = 4.dp),
                            verticalAlignment = Alignment.CenterVertically,
                            horizontalArrangement = Arrangement.spacedBy(4.dp),
                        ) {
                            Icon(Icons.Filled.Verified, contentDescription = null, tint = KtBlueVerified, modifier = Modifier.size(13.dp))
                            Text(
                                text = if (seller.isBusiness) "Verifikovana radnja" else "Verifikovan prodavac",
                                fontSize = 10.5.sp,
                                fontWeight = FontWeight.Bold,
                                color = Color(0xFF0F172A),
                            )
                        }
                    }
                }
            }

            // Identitet sa preklopljenim avatarom / logoom
            Column(
                modifier = Modifier
                    .fillMaxWidth()
                    .padding(horizontal = 14.dp)
                    .padding(bottom = 14.dp),
            ) {
                Row(
                    verticalAlignment = Alignment.Bottom,
                    horizontalArrangement = Arrangement.spacedBy(12.dp),
                    modifier = Modifier.offset(y = (-24).dp),
                ) {
                    // Logo ili Monogram sa belim prstenom
                    Box(
                        modifier = Modifier
                            .size(68.dp)
                            .clip(CircleShape)
                            .background(MaterialTheme.colorScheme.surface)
                            .border(3.dp, MaterialTheme.colorScheme.surface, CircleShape)
                            .padding(3.dp)
                            .clip(CircleShape)
                            .background(KtGreen),
                        contentAlignment = Alignment.Center,
                    ) {
                        if (!seller.logoUrl.isNullOrBlank()) {
                            AsyncImage(
                                model = seller.logoUrl,
                                contentDescription = seller.name,
                                contentScale = ContentScale.Crop,
                                modifier = Modifier.fillMaxSize(),
                            )
                        } else {
                            val initials = seller.name
                                .split(" ")
                                .filter { it.isNotBlank() }
                                .take(2)
                                .joinToString("") { it.first().uppercase() }
                                .ifBlank { "KT" }
                            Text(
                                text = initials,
                                color = Color.White,
                                fontSize = 22.sp,
                                fontWeight = FontWeight.ExtraBold,
                            )
                        }
                    }

                    Column(
                        modifier = Modifier
                            .weight(1f)
                            .padding(top = 26.dp),
                        verticalArrangement = Arrangement.spacedBy(2.dp),
                    ) {
                        Row(
                            verticalAlignment = Alignment.CenterVertically,
                            horizontalArrangement = Arrangement.spacedBy(5.dp),
                        ) {
                            Text(
                                text = seller.name,
                                fontSize = 19.sp,
                                fontWeight = FontWeight.ExtraBold,
                                color = MaterialTheme.colorScheme.onSurface,
                                maxLines = 1,
                                overflow = TextOverflow.Ellipsis,
                            )
                            if (seller.verifiedSeller) {
                                Icon(Icons.Filled.Verified, contentDescription = null, tint = KtBlueVerified, modifier = Modifier.size(18.dp))
                            }
                        }
                        Row(
                            verticalAlignment = Alignment.CenterVertically,
                            horizontalArrangement = Arrangement.spacedBy(6.dp),
                        ) {
                            Icon(Icons.Filled.Storefront, contentDescription = null, tint = KtGreen, modifier = Modifier.size(13.dp))
                            Text(
                                text = "Zvanični izlog na KupiTelefon.rs",
                                fontSize = 11.5.sp,
                                fontWeight = FontWeight.Medium,
                                color = MaterialTheme.colorScheme.onSurfaceVariant,
                            )
                        }
                    }
                }

                // 3-kolonska KPI traka (Oglasi · Ocena/Status · Lokacija)
                Surface(
                    shape = RoundedCornerShape(12.dp),
                    color = MaterialTheme.colorScheme.surfaceVariant.copy(alpha = 0.65f),
                    modifier = Modifier
                        .fillMaxWidth()
                        .offset(y = (-12).dp),
                ) {
                    Row(
                        modifier = Modifier
                            .fillMaxWidth()
                            .padding(vertical = 9.dp, horizontal = 8.dp),
                        horizontalArrangement = Arrangement.SpaceEvenly,
                        verticalAlignment = Alignment.CenterVertically,
                    ) {
                        ShopStatCell(
                            value = totalAdsCount.toString(),
                            label = "Aktivnih oglasa",
                            valueColor = KtGreenDark,
                            modifier = Modifier.weight(1f),
                        )
                        Box(
                            modifier = Modifier
                                .width(1.dp)
                                .height(26.dp)
                                .background(MaterialTheme.colorScheme.outline),
                        )
                        if (seller.ratingCount > 0) {
                            ShopStatCell(
                                value = "★ ${String.format(Locale.US, "%.1f", seller.ratingAvg)}",
                                label = "${seller.ratingCount} ocena",
                                valueColor = Color(0xFFB45309),
                                modifier = Modifier.weight(1f),
                            )
                        } else {
                            ShopStatCell(
                                value = if (seller.verifiedSeller) "Potvrđen" else "Aktivan",
                                label = "Status naloga",
                                valueColor = if (seller.verifiedSeller) KtBlueVerified else KtGreenDark,
                                modifier = Modifier.weight(1f),
                            )
                        }
                        Box(
                            modifier = Modifier
                                .width(1.dp)
                                .height(26.dp)
                                .background(MaterialTheme.colorScheme.outline),
                        )
                        ShopStatCell(
                            value = seller.location.ifBlank { "Srbija" },
                            label = "Lokacija",
                            valueColor = MaterialTheme.colorScheme.onSurface,
                            modifier = Modifier.weight(1f),
                        )
                    }
                }

                // Skraćeni opis sa "Prikaži više" (da ponuda bude odmah vidljiva!)
                if (seller.bio.isNotBlank()) {
                    Column(
                        modifier = Modifier
                            .fillMaxWidth()
                            .offset(y = (-4).dp)
                            .clickable(onClick = onToggleBio),
                        verticalArrangement = Arrangement.spacedBy(2.dp),
                    ) {
                        Text(
                            text = seller.bio,
                            fontSize = 13.sp,
                            lineHeight = 18.sp,
                            color = MaterialTheme.colorScheme.onSurfaceVariant,
                            maxLines = if (bioExpanded) 12 else 2,
                            overflow = TextOverflow.Ellipsis,
                        )
                        if (seller.bio.length > 85) {
                            Text(
                                text = if (bioExpanded) "Prikaži manje ▴" else "Više o radnji ▾",
                                fontSize = 11.5.sp,
                                fontWeight = FontWeight.Bold,
                                color = KtGreen,
                            )
                        }
                    }
                    Spacer(Modifier.height(6.dp))
                }

                // Kontakt akcije (uravnotežen red sa Pozovi / WA / Viber / Podeli)
                Row(
                    modifier = Modifier.fillMaxWidth(),
                    horizontalArrangement = Arrangement.spacedBy(8.dp),
                    verticalAlignment = Alignment.CenterVertically,
                ) {
                    if (!seller.callUrl.isNullOrBlank()) {
                        Button(
                            onClick = onCall,
                            colors = ButtonDefaults.buttonColors(containerColor = KtGreen, contentColor = Color.White),
                            shape = RoundedCornerShape(12.dp),
                            contentPadding = PaddingValues(horizontal = 14.dp, vertical = 10.dp),
                            modifier = Modifier.weight(1f),
                        ) {
                            Icon(Icons.Filled.Call, contentDescription = null, modifier = Modifier.size(17.dp))
                            Spacer(Modifier.width(6.dp))
                            Text(
                                text = if (seller.phoneDisplay.isNotBlank() && seller.whatsappUrl.isNullOrBlank() && seller.viberUrl.isNullOrBlank()) {
                                    "Pozovi · ${seller.phoneDisplay}"
                                } else {
                                    "Pozovi"
                                },
                                fontWeight = FontWeight.Bold,
                                fontSize = 13.5.sp,
                                maxLines = 1,
                            )
                        }
                    }
                    if (!seller.whatsappUrl.isNullOrBlank()) {
                        Button(
                            onClick = onWhatsApp,
                            colors = ButtonDefaults.buttonColors(containerColor = Color(0xFF128C7E), contentColor = Color.White),
                            shape = RoundedCornerShape(12.dp),
                            contentPadding = PaddingValues(horizontal = 12.dp, vertical = 10.dp),
                        ) {
                            Text("WhatsApp", fontWeight = FontWeight.Bold, fontSize = 12.5.sp)
                        }
                    }
                    if (!seller.viberUrl.isNullOrBlank()) {
                        Button(
                            onClick = onViber,
                            colors = ButtonDefaults.buttonColors(containerColor = Color(0xFF7360F2), contentColor = Color.White),
                            shape = RoundedCornerShape(12.dp),
                            contentPadding = PaddingValues(horizontal = 12.dp, vertical = 10.dp),
                        ) {
                            Text("Viber", fontWeight = FontWeight.Bold, fontSize = 12.5.sp)
                        }
                    }
                    OutlinedButton(
                        onClick = onShare,
                        shape = RoundedCornerShape(12.dp),
                        border = BorderStroke(1.dp, MaterialTheme.colorScheme.outline),
                        contentPadding = PaddingValues(horizontal = 12.dp, vertical = 10.dp),
                    ) {
                        Icon(Icons.Filled.Share, contentDescription = "Podeli", tint = KtGreenDark, modifier = Modifier.size(17.dp))
                        if (seller.whatsappUrl.isNullOrBlank() && seller.viberUrl.isNullOrBlank()) {
                            Spacer(Modifier.width(5.dp))
                            Text("Podeli", color = KtGreenDark, fontWeight = FontWeight.Bold, fontSize = 13.sp)
                        }
                    }
                }
            }
        }
    }
}

@Composable
private fun ShopStatCell(
    value: String,
    label: String,
    valueColor: Color,
    modifier: Modifier = Modifier,
) {
    Column(
        modifier = modifier,
        horizontalAlignment = Alignment.CenterHorizontally,
        verticalArrangement = Arrangement.spacedBy(1.dp),
    ) {
        Text(
            text = value,
            fontSize = 14.sp,
            fontWeight = FontWeight.ExtraBold,
            color = valueColor,
            maxLines = 1,
            overflow = TextOverflow.Ellipsis,
        )
        Text(
            text = label,
            fontSize = 10.5.sp,
            color = MaterialTheme.colorScheme.onSurfaceVariant,
            maxLines = 1,
        )
    }
}

@Composable
private fun ShopPillTab(
    label: String,
    selected: Boolean,
    onClick: () -> Unit,
) {
    Surface(
        shape = RoundedCornerShape(99.dp),
        color = if (selected) KtGreen else MaterialTheme.colorScheme.surface,
        border = BorderStroke(1.dp, if (selected) KtGreen else MaterialTheme.colorScheme.outline),
        modifier = Modifier.clickable(onClick = onClick),
    ) {
        Text(
            text = label,
            fontSize = 12.5.sp,
            fontWeight = if (selected) FontWeight.Bold else FontWeight.Medium,
            color = if (selected) Color.White else MaterialTheme.colorScheme.onSurface,
            modifier = Modifier.padding(horizontal = 14.dp, vertical = 8.dp),
        )
    }
}

@Composable
private fun ShopBrandChip(
    label: String,
    selected: Boolean,
    onClick: () -> Unit,
) {
    Surface(
        shape = RoundedCornerShape(9.dp),
        color = if (selected) KtGreenSoft else MaterialTheme.colorScheme.surface,
        border = BorderStroke(1.dp, if (selected) KtGreen else MaterialTheme.colorScheme.outline),
        modifier = Modifier.clickable(onClick = onClick),
    ) {
        Text(
            text = label,
            fontSize = 12.sp,
            fontWeight = if (selected) FontWeight.Bold else FontWeight.Medium,
            color = if (selected) KtGreenDark else MaterialTheme.colorScheme.onSurfaceVariant,
            modifier = Modifier.padding(horizontal = 11.dp, vertical = 6.dp),
        )
    }
}

private fun extractNumericPrice(formatted: String): Long? {
    val digits = formatted.filter(Char::isDigit)
    return digits.toLongOrNull()
}
