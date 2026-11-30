package rs.kupitelefon.app.ui.screens

import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.background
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
import androidx.compose.material.icons.filled.Call
import androidx.compose.material.icons.filled.LocationOn
import androidx.compose.material.icons.filled.Search
import androidx.compose.material.icons.filled.Star
import androidx.compose.material.icons.filled.Verified
import androidx.compose.material3.Button
import androidx.compose.material3.ButtonDefaults
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.FilterChip
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Text
import androidx.compose.material3.TopAppBar
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableIntStateOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import kotlinx.coroutines.delay
import kotlinx.coroutines.launch
import rs.kupitelefon.app.data.model.AdCard
import rs.kupitelefon.app.data.model.SellerInfo
import rs.kupitelefon.app.data.model.ShopCounts
import rs.kupitelefon.app.data.repository.KupiTelefonRepository
import rs.kupitelefon.app.ui.components.AdGridCard
import rs.kupitelefon.app.ui.components.EmptyState
import rs.kupitelefon.app.ui.components.ErrorState
import rs.kupitelefon.app.ui.components.ExternalActions
import rs.kupitelefon.app.ui.theme.KtBlueVerified
import rs.kupitelefon.app.ui.theme.KtGreen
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
    var items by remember { mutableStateOf<List<AdCard>>(emptyList()) }
    var selectedType by remember { mutableStateOf("") }
    var searchQuery by remember { mutableStateOf("") }
    var page by remember { mutableIntStateOf(1) }
    var hasMore by remember { mutableStateOf(false) }
    var isLoading by remember { mutableStateOf(true) }
    var isLoadingMore by remember { mutableStateOf(false) }
    var error by remember { mutableStateOf<String?>(null) }

    fun load(targetPage: Int) {
        scope.launch {
            if (targetPage == 1) {
                isLoading = true
                error = null
            } else {
                if (isLoadingMore || !hasMore) return@launch
                isLoadingMore = true
            }
            repository.getShop(slug = slug, sellerId = sellerId, type = selectedType, query = searchQuery, page = targetPage)
                .onSuccess { res ->
                    seller = res.seller
                    counts = res.counts
                    items = if (targetPage == 1) res.items else (items + res.items).distinctBy { it.id }
                    page = res.page
                    hasMore = res.hasMore
                }
                .onFailure {
                    error = repository.parseError(it)
                }
            isLoading = false
            isLoadingMore = false
        }
    }

    LaunchedEffect(slug, sellerId, selectedType) {
        load(1)
    }

    LaunchedEffect(searchQuery) {
        delay(280)
        load(1)
    }

    Scaffold(
        topBar = {
            TopAppBar(
                title = {
                    Text(
                        text = seller?.name ?: "Izlog prodavca",
                        maxLines = 1,
                        overflow = TextOverflow.Ellipsis,
                        fontWeight = FontWeight.Bold,
                    )
                },
                navigationIcon = {
                    IconButton(onClick = onBack) {
                        Icon(Icons.AutoMirrored.Filled.ArrowBack, contentDescription = "Nazad")
                    }
                },
            )
        },
    ) { padding ->
        when {
            isLoading && seller == null -> Box(
                modifier = Modifier
                    .fillMaxSize()
                    .padding(padding),
                contentAlignment = Alignment.Center,
            ) { CircularProgressIndicator() }

            error != null && seller == null -> Box(
                modifier = Modifier
                    .fillMaxSize()
                    .padding(padding),
                contentAlignment = Alignment.Center,
            ) { ErrorState(message = error ?: "Izlog nije pronađen.", onRetry = { load(1) }) }

            else -> {
                val s = seller
                LazyVerticalGrid(
                    columns = GridCells.Fixed(2),
                    contentPadding = PaddingValues(12.dp),
                    horizontalArrangement = Arrangement.spacedBy(8.dp),
                    verticalArrangement = Arrangement.spacedBy(8.dp),
                    modifier = Modifier
                        .fillMaxSize()
                        .padding(padding)
                        .background(MaterialTheme.colorScheme.background),
                ) {
                    if (s != null) {
                        item(span = { GridItemSpan(2) }) {
                            Card(
                                shape = RoundedCornerShape(16.dp),
                                colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
                                border = BorderStroke(1.dp, MaterialTheme.colorScheme.outline),
                            ) {
                                Column(
                                    modifier = Modifier.padding(14.dp),
                                    verticalArrangement = Arrangement.spacedBy(10.dp),
                                ) {
                                    Row(
                                        verticalAlignment = Alignment.CenterVertically,
                                        horizontalArrangement = Arrangement.spacedBy(12.dp),
                                    ) {
                                        Box(
                                            modifier = Modifier
                                                .size(56.dp)
                                                .clip(CircleShape)
                                                .background(MaterialTheme.colorScheme.primary),
                                            contentAlignment = Alignment.Center,
                                        ) {
                                            Text(
                                                text = s.name.firstOrNull()?.uppercase() ?: "K",
                                                color = MaterialTheme.colorScheme.onPrimary,
                                                fontSize = 24.sp,
                                                fontWeight = FontWeight.ExtraBold,
                                            )
                                        }
                                        Column(modifier = Modifier.weight(1f)) {
                                            Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(5.dp)) {
                                                Text(s.name, fontSize = 18.sp, fontWeight = FontWeight.ExtraBold)
                                                if (s.verifiedSeller) {
                                                    Icon(Icons.Filled.Verified, contentDescription = "Verifikovan", tint = KtBlueVerified, modifier = Modifier.size(18.dp))
                                                }
                                            }
                                            Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                                                if (s.location.isNotBlank()) {
                                                    Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(2.dp)) {
                                                        Icon(Icons.Filled.LocationOn, contentDescription = null, modifier = Modifier.size(14.dp), tint = MaterialTheme.colorScheme.onSurfaceVariant)
                                                        Text(s.location, fontSize = 13.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                                                    }
                                                }
                                                if (s.ratingCount > 0) {
                                                    Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(2.dp)) {
                                                        Icon(Icons.Filled.Star, contentDescription = null, tint = KtYellow, modifier = Modifier.size(15.dp))
                                                        Text(
                                                            text = String.format(Locale.US, "%.1f (%d)", s.ratingAvg, s.ratingCount),
                                                            fontSize = 13.sp,
                                                            fontWeight = FontWeight.Bold,
                                                        )
                                                    }
                                                }
                                            }
                                        }
                                    }

                                    if (s.bio.isNotBlank()) {
                                        Text(
                                            text = s.bio,
                                            fontSize = 13.5.sp,
                                            lineHeight = 19.sp,
                                            color = MaterialTheme.colorScheme.onSurfaceVariant,
                                        )
                                    }

                                    Row(horizontalArrangement = Arrangement.spacedBy(8.dp), modifier = Modifier.fillMaxWidth()) {
                                        if (!s.callUrl.isNullOrBlank()) {
                                            Button(
                                                onClick = { ExternalActions.dial(context, s.callUrl) },
                                                colors = ButtonDefaults.buttonColors(containerColor = KtGreen),
                                                modifier = Modifier.weight(1f),
                                            ) {
                                                Icon(Icons.Filled.Call, contentDescription = null, modifier = Modifier.size(17.dp))
                                                Spacer(Modifier.width(6.dp))
                                                Text("Pozovi", fontWeight = FontWeight.Bold)
                                            }
                                        }
                                        if (!s.whatsappUrl.isNullOrBlank()) {
                                            Button(
                                                onClick = { ExternalActions.openUrl(context, s.whatsappUrl) },
                                                colors = ButtonDefaults.buttonColors(containerColor = Color(0xFF12783C)),
                                            ) { Text("WhatsApp", fontWeight = FontWeight.Bold) }
                                        }
                                        if (!s.viberUrl.isNullOrBlank()) {
                                            Button(
                                                onClick = { ExternalActions.openUrl(context, s.viberUrl) },
                                                colors = ButtonDefaults.buttonColors(containerColor = Color(0xFF7360F2)),
                                            ) { Text("Viber", fontWeight = FontWeight.Bold) }
                                        }
                                    }
                                }
                            }
                        }
                    }

                    // Shop search & tabs
                    item(span = { GridItemSpan(2) }) {
                        Column(verticalArrangement = Arrangement.spacedBy(8.dp)) {
                            OutlinedTextField(
                                value = searchQuery,
                                onValueChange = { searchQuery = it },
                                placeholder = { Text("Pretraži ponudu u izlogu…") },
                                leadingIcon = { Icon(Icons.Filled.Search, contentDescription = null) },
                                singleLine = true,
                                shape = RoundedCornerShape(12.dp),
                                modifier = Modifier.fillMaxWidth(),
                            )
                            Row(
                                horizontalArrangement = Arrangement.spacedBy(7.dp),
                                modifier = Modifier.horizontalScroll(rememberScrollState()),
                            ) {
                                FilterChip(
                                    selected = selectedType == "",
                                    onClick = { selectedType = "" },
                                    label = { Text("Sve (${counts.all})") },
                                )
                                if (counts.telefon > 0) {
                                    FilterChip(
                                        selected = selectedType == "telefon",
                                        onClick = { selectedType = "telefon" },
                                        label = { Text("Telefoni (${counts.telefon})") },
                                    )
                                }
                                if (counts.delovi > 0) {
                                    FilterChip(
                                        selected = selectedType == "delovi",
                                        onClick = { selectedType = "delovi" },
                                        label = { Text("Delovi/Oprema (${counts.delovi})") },
                                    )
                                }
                                if (counts.servis > 0) {
                                    FilterChip(
                                        selected = selectedType == "servis",
                                        onClick = { selectedType = "servis" },
                                        label = { Text("Servis (${counts.servis})") },
                                    )
                                }
                            }
                        }
                    }

                    if (items.isEmpty() && !isLoading) {
                        item(span = { GridItemSpan(2) }) {
                            EmptyState(
                                title = "Nema oglasa u ovom filteru",
                                subtitle = "Probaj drugi tab ili obriši tekst pretrage.",
                            )
                        }
                    } else {
                        itemsIndexed(items, key = { _, ad -> ad.id }) { idx, ad ->
                            if (idx >= items.size - 4 && hasMore && !isLoadingMore) {
                                LaunchedEffect(page) { load(page + 1) }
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
                    }

                    if (isLoadingMore) {
                        item(span = { GridItemSpan(2) }) {
                            Box(
                                modifier = Modifier
                                    .fillMaxWidth()
                                    .padding(16.dp),
                                contentAlignment = Alignment.Center,
                            ) { CircularProgressIndicator(modifier = Modifier.size(26.dp)) }
                        }
                    }
                }
            }
        }
    }
}
