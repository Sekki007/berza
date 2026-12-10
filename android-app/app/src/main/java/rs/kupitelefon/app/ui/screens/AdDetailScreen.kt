package rs.kupitelefon.app.ui.screens

import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.gestures.awaitEachGesture
import androidx.compose.foundation.gestures.awaitFirstDown
import androidx.compose.foundation.gestures.calculatePan
import androidx.compose.foundation.gestures.calculateZoom
import androidx.compose.foundation.gestures.detectTapGestures
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.aspectRatio
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.navigationBarsPadding
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.LazyRow
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.pager.HorizontalPager
import androidx.compose.foundation.pager.rememberPagerState
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.ArrowBack
import androidx.compose.material.icons.automirrored.filled.Chat
import androidx.compose.material.icons.automirrored.filled.KeyboardArrowLeft
import androidx.compose.material.icons.automirrored.filled.KeyboardArrowRight
import androidx.compose.material.icons.filled.Call
import androidx.compose.material.icons.filled.Close
import androidx.compose.material.icons.filled.Favorite
import androidx.compose.material.icons.filled.LocationOn
import androidx.compose.material.icons.filled.Share
import androidx.compose.material.icons.filled.Smartphone
import androidx.compose.material.icons.filled.Star
import androidx.compose.material.icons.filled.Storefront
import androidx.compose.material.icons.filled.Verified
import androidx.compose.material.icons.filled.Visibility
import androidx.compose.material.icons.outlined.FavoriteBorder
import androidx.compose.material3.Button
import androidx.compose.material3.ButtonDefaults
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.HorizontalDivider
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.material3.TopAppBar
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableFloatStateOf
import androidx.compose.runtime.mutableIntStateOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.geometry.Offset
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.graphicsLayer
import androidx.compose.ui.input.pointer.pointerInput
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.compose.ui.window.Dialog
import androidx.compose.ui.window.DialogProperties
import coil.compose.AsyncImage
import kotlinx.coroutines.launch
import rs.kupitelefon.app.data.model.AdDetail
import rs.kupitelefon.app.data.repository.KupiTelefonRepository
import rs.kupitelefon.app.ui.components.AdGridCard
import rs.kupitelefon.app.ui.components.ErrorState
import rs.kupitelefon.app.ui.components.ExternalActions
import rs.kupitelefon.app.ui.components.StoryShareHelper
import rs.kupitelefon.app.ui.theme.KtBlueVerified
import rs.kupitelefon.app.ui.theme.KtGreen
import rs.kupitelefon.app.ui.theme.KtRed
import rs.kupitelefon.app.ui.theme.KtYellow
import java.util.Locale

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun AdDetailScreen(
    adId: Int,
    repository: KupiTelefonRepository,
    onBack: () -> Unit,
    onOpenAd: (Int) -> Unit,
    onOpenShop: (slug: String, sellerId: Int) -> Unit,
    onOpenChat: (adId: Int, partnerId: Int, partnerName: String, adTitle: String) -> Unit,
    onRequireLogin: () -> Unit,
    onShowMessage: (String) -> Unit,
) {
    val context = LocalContext.current
    val scope = rememberCoroutineScope()
    val currentUser by repository.currentUser.collectAsState()
    val favoriteIds by repository.favoriteIds.collectAsState()

    var ad by remember { mutableStateOf<AdDetail?>(null) }
    var isLoading by remember { mutableStateOf(true) }
    var isSharingStory by remember { mutableStateOf(false) }
    var error by remember { mutableStateOf<String?>(null) }
    var lightboxIndex by remember { mutableIntStateOf(-1) }

    fun load() {
        scope.launch {
            isLoading = true
            error = null
            repository.getAdDetail(adId)
                .onSuccess { ad = it }
                .onFailure { error = repository.parseError(it) }
            isLoading = false
        }
    }

    LaunchedEffect(adId) { load() }

    val detail = ad
    val isFav = detail != null && (favoriteIds.contains(detail.id) || detail.favorite)

    Scaffold(
        topBar = {
            TopAppBar(
                title = {
                    Text(
                        text = detail?.title ?: "Detalji oglasa",
                        maxLines = 1,
                        overflow = TextOverflow.Ellipsis,
                        fontSize = 16.sp,
                        fontWeight = FontWeight.Bold,
                    )
                },
                navigationIcon = {
                    IconButton(onClick = onBack) {
                        Icon(Icons.AutoMirrored.Filled.ArrowBack, contentDescription = "Nazad")
                    }
                },
                actions = {
                    if (detail != null) {
                        IconButton(onClick = {
                            scope.launch {
                                repository.toggleFavorite(detail.id).onFailure {
                                    onShowMessage(repository.parseError(it))
                                }
                            }
                        }) {
                            Icon(
                                imageVector = if (isFav) Icons.Filled.Favorite else Icons.Outlined.FavoriteBorder,
                                contentDescription = "Omiljeni",
                                tint = if (isFav) KtRed else MaterialTheme.colorScheme.onSurface,
                            )
                        }
                        IconButton(onClick = {
                            ExternalActions.shareText(context, detail.title, detail.url)
                        }) {
                            Icon(Icons.Filled.Share, contentDescription = "Podeli")
                        }
                    }
                },
            )
        },
        bottomBar = {
            if (detail != null && !detail.isSold) {
                Surface(
                    color = MaterialTheme.colorScheme.surface,
                    shadowElevation = 8.dp,
                ) {
                    Row(
                        modifier = Modifier
                            .fillMaxWidth()
                            .navigationBarsPadding()
                            .padding(horizontal = 12.dp, vertical = 10.dp),
                        horizontalArrangement = Arrangement.spacedBy(8.dp),
                    ) {
                        if (!detail.callUrl.isNullOrBlank()) {
                            Button(
                                onClick = { ExternalActions.dial(context, detail.callUrl) },
                                colors = ButtonDefaults.buttonColors(containerColor = KtGreen),
                                modifier = Modifier.weight(1f),
                                contentPadding = PaddingValues(vertical = 12.dp),
                            ) {
                                Icon(Icons.Filled.Call, contentDescription = null, modifier = Modifier.size(18.dp))
                                Spacer(Modifier.width(6.dp))
                                Text("Pozovi", fontWeight = FontWeight.Bold)
                            }
                        }

                        if (!detail.whatsappUrl.isNullOrBlank()) {
                            Button(
                                onClick = { ExternalActions.openUrl(context, detail.whatsappUrl) },
                                colors = ButtonDefaults.buttonColors(containerColor = Color(0xFF12783C)),
                                contentPadding = PaddingValues(horizontal = 12.dp, vertical = 12.dp),
                            ) {
                                Text("WA", fontWeight = FontWeight.ExtraBold)
                            }
                        }

                        if (!detail.viberUrl.isNullOrBlank()) {
                            Button(
                                onClick = { ExternalActions.openUrl(context, detail.viberUrl) },
                                colors = ButtonDefaults.buttonColors(containerColor = Color(0xFF7360F2)),
                                contentPadding = PaddingValues(horizontal = 12.dp, vertical = 12.dp),
                            ) {
                                Text("Viber", fontWeight = FontWeight.Bold)
                            }
                        }

                        if (detail.partnerId > 0 && currentUser?.id != detail.partnerId) {
                            OutlinedButton(
                                onClick = {
                                    if (currentUser == null) {
                                        onShowMessage("Prijavi se da bi poslao poruku prodavcu.")
                                        onRequireLogin()
                                    } else {
                                        onOpenChat(
                                            detail.id,
                                            detail.partnerId,
                                            detail.seller?.name ?: "Prodavac",
                                            detail.title,
                                        )
                                    }
                                },
                                modifier = Modifier.weight(1f),
                                contentPadding = PaddingValues(vertical = 12.dp),
                            ) {
                                Icon(Icons.AutoMirrored.Filled.Chat, contentDescription = null, modifier = Modifier.size(18.dp))
                                Spacer(Modifier.width(6.dp))
                                Text("Poruka", fontWeight = FontWeight.Bold)
                            }
                        }
                    }
                }
            }
        },
    ) { padding ->
        when {
            isLoading -> Box(
                modifier = Modifier
                    .fillMaxSize()
                    .padding(padding),
                contentAlignment = Alignment.Center,
            ) {
                CircularProgressIndicator()
            }
            error != null || detail == null -> Box(
                modifier = Modifier
                    .fillMaxSize()
                    .padding(padding),
                contentAlignment = Alignment.Center,
            ) {
                ErrorState(message = error ?: "Oglas nije pronađen.", onRetry = ::load)
            }
            else -> {
                val gallery = detail.images
                val pagerState = rememberPagerState(pageCount = { gallery.size.coerceAtLeast(1) })

                LazyColumn(
                    modifier = Modifier
                        .fillMaxSize()
                        .padding(padding)
                        .background(MaterialTheme.colorScheme.background),
                    contentPadding = PaddingValues(bottom = 24.dp),
                    verticalArrangement = Arrangement.spacedBy(10.dp),
                ) {
                    // Photo gallery
                    item {
                        Box(
                            modifier = Modifier
                                .fillMaxWidth()
                                .aspectRatio(4f / 3f)
                                .background(Color(0xFF111827)),
                        ) {
                            if (gallery.isNotEmpty()) {
                                HorizontalPager(
                                    state = pagerState,
                                    modifier = Modifier.fillMaxSize(),
                                ) { page ->
                                    AsyncImage(
                                        model = gallery[page],
                                        contentDescription = detail.title,
                                        contentScale = ContentScale.Fit,
                                        modifier = Modifier
                                            .fillMaxSize()
                                            .clickable { lightboxIndex = page },
                                    )
                                }
                                Surface(
                                    color = Color(0xBB000000),
                                    shape = RoundedCornerShape(99.dp),
                                    modifier = Modifier
                                        .align(Alignment.BottomEnd)
                                        .padding(12.dp),
                                ) {
                                    Text(
                                        text = "${pagerState.currentPage + 1} / ${gallery.size}",
                                        color = Color.White,
                                        fontSize = 12.sp,
                                        fontWeight = FontWeight.Bold,
                                        modifier = Modifier.padding(horizontal = 10.dp, vertical = 4.dp),
                                    )
                                }
                            } else {
                                Box(Modifier.fillMaxSize(), contentAlignment = Alignment.Center) {
                                    Icon(
                                        imageVector = Icons.Filled.Smartphone,
                                        contentDescription = null,
                                        tint = Color.White.copy(alpha = 0.35f),
                                        modifier = Modifier.size(64.dp),
                                    )
                                }
                            }

                            if (detail.isTop) {
                                Surface(
                                    color = KtYellow,
                                    shape = RoundedCornerShape(6.dp),
                                    modifier = Modifier
                                        .align(Alignment.TopStart)
                                        .padding(12.dp),
                                ) {
                                    Text(
                                        text = "TOP OGLAS",
                                        color = Color(0xFF1C242B),
                                        fontSize = 11.sp,
                                        fontWeight = FontWeight.ExtraBold,
                                        modifier = Modifier.padding(horizontal = 8.dp, vertical = 3.dp),
                                    )
                                }
                            }
                        }
                    }

                    // Price, title & meta
                    item {
                        Card(
                            shape = RoundedCornerShape(14.dp),
                            colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
                            border = BorderStroke(1.dp, MaterialTheme.colorScheme.outline),
                            modifier = Modifier
                                .fillMaxWidth()
                                .padding(horizontal = 12.dp),
                        ) {
                            Column(
                                modifier = Modifier.padding(14.dp),
                                verticalArrangement = Arrangement.spacedBy(8.dp),
                            ) {
                                Row(
                                    verticalAlignment = Alignment.Bottom,
                                    horizontalArrangement = Arrangement.spacedBy(8.dp),
                                ) {
                                    Text(
                                        text = detail.price.ifBlank { "Po dogovoru" },
                                        fontSize = 26.sp,
                                        fontWeight = FontWeight.ExtraBold,
                                        color = MaterialTheme.colorScheme.primary,
                                    )
                                    if (detail.priceNote.isNotBlank()) {
                                        Text(
                                            text = detail.priceNote,
                                            fontSize = 13.sp,
                                            color = MaterialTheme.colorScheme.onSurfaceVariant,
                                            modifier = Modifier.padding(bottom = 3.dp),
                                        )
                                    }
                                }

                                Text(
                                    text = detail.title,
                                    style = MaterialTheme.typography.titleLarge,
                                    fontWeight = FontWeight.Bold,
                                    lineHeight = 25.sp,
                                )

                                if (detail.dealPct > 0 && detail.dealLabel.isNotBlank()) {
                                    val isTopDeal = detail.dealTier == "top"
                                    Surface(
                                        shape = RoundedCornerShape(10.dp),
                                        color = if (isTopDeal) Color(0xFFFFF7ED) else Color(0xFFF0FDF4),
                                        border = BorderStroke(1.dp, if (isTopDeal) Color(0xFFFDBA74) else Color(0xFF86EFAC)),
                                        modifier = Modifier.fillMaxWidth(),
                                    ) {
                                        Row(
                                            modifier = Modifier.padding(horizontal = 10.dp, vertical = 7.dp),
                                            verticalAlignment = Alignment.CenterVertically,
                                            horizontalArrangement = Arrangement.spacedBy(8.dp),
                                        ) {
                                            Surface(
                                                shape = RoundedCornerShape(999.dp),
                                                color = if (isTopDeal) Color(0xFFEA580C) else Color(0xFF16A34A),
                                            ) {
                                                Text(
                                                    text = if (isTopDeal) "🔥 Top prilika" else "✓ Dobra cena",
                                                    color = Color.White,
                                                    fontSize = 11.sp,
                                                    fontWeight = FontWeight.ExtraBold,
                                                    modifier = Modifier.padding(horizontal = 8.dp, vertical = 2.dp),
                                                )
                                            }
                                            Text(
                                                text = buildString {
                                                    append("${detail.dealPct}% ispod proseka")
                                                    if (detail.dealMarketEur > 0) append(" (prosek ~${detail.dealMarketEur} €)")
                                                },
                                                fontSize = 12.sp,
                                                fontWeight = FontWeight.SemiBold,
                                                color = if (isTopDeal) Color(0xFF9A3412) else Color(0xFF166534),
                                            )
                                        }
                                    }
                                }

                                Row(
                                    horizontalArrangement = Arrangement.spacedBy(14.dp),
                                    verticalAlignment = Alignment.CenterVertically,
                                ) {
                                    if (detail.location.isNotBlank()) {
                                        Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(3.dp)) {
                                            Icon(Icons.Filled.LocationOn, contentDescription = null, modifier = Modifier.size(15.dp), tint = MaterialTheme.colorScheme.onSurfaceVariant)
                                            Text(detail.location, fontSize = 13.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                                        }
                                    }
                                    Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(3.dp)) {
                                        Icon(Icons.Filled.Visibility, contentDescription = null, modifier = Modifier.size(15.dp), tint = MaterialTheme.colorScheme.onSurfaceVariant)
                                        Text("${detail.views} pregleda", fontSize = 13.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                                    }
                                    if (detail.relative.isNotBlank()) {
                                        Text(detail.relative, fontSize = 13.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                                    }
                                }

                                OutlinedButton(
                                    onClick = {
                                        if (isSharingStory) return@OutlinedButton
                                        scope.launch {
                                            isSharingStory = true
                                            StoryShareHelper.shareAdStory(
                                                context = context,
                                                adId = detail.id,
                                                title = detail.title,
                                                adUrl = detail.url,
                                                explicitStoryUrl = detail.storyImageUrl,
                                            ).onFailure {
                                                onShowMessage("Nije uspelo preuzimanje Story slike. Pokušaj ponovo.")
                                            }
                                            isSharingStory = false
                                        }
                                    },
                                    enabled = !isSharingStory,
                                    shape = RoundedCornerShape(10.dp),
                                    border = BorderStroke(1.dp, MaterialTheme.colorScheme.primary.copy(alpha = 0.45f)),
                                    contentPadding = PaddingValues(horizontal = 12.dp, vertical = 8.dp),
                                ) {
                                    if (isSharingStory) {
                                        CircularProgressIndicator(modifier = Modifier.size(15.dp), strokeWidth = 2.dp)
                                        Spacer(Modifier.width(8.dp))
                                        Text("Pripremam Story sliku…", fontSize = 12.5.sp, fontWeight = FontWeight.SemiBold)
                                    } else {
                                        Icon(Icons.Filled.Share, contentDescription = null, modifier = Modifier.size(15.dp))
                                        Spacer(Modifier.width(6.dp))
                                        Text("Podeli 9:16 sliku za Story / Viber", fontSize = 12.5.sp, fontWeight = FontWeight.Bold)
                                    }
                                }
                            }
                        }
                    }

                    // Seller & Visible Contact Phone Card
                    val visiblePhone = formatPhoneNicely(
                        detail.contactPhone?.trim().orEmpty()
                            .ifBlank { detail.seller?.phoneDisplay?.trim().orEmpty() }
                            .ifBlank { detail.callUrl?.removePrefix("tel:")?.trim().orEmpty() }
                    )

                    if (detail.seller != null || visiblePhone.isNotBlank()) {
                        item {
                            val seller = detail.seller
                            val clipboard = androidx.compose.ui.platform.LocalClipboardManager.current
                            Card(
                                shape = RoundedCornerShape(16.dp),
                                colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
                                border = BorderStroke(1.dp, MaterialTheme.colorScheme.outline),
                                modifier = Modifier
                                    .fillMaxWidth()
                                    .padding(horizontal = 12.dp),
                            ) {
                                Column {
                                    if (seller != null) {
                                        Row(
                                            modifier = Modifier
                                                .fillMaxWidth()
                                                .clickable { onOpenShop(seller.shopSlug, seller.id) }
                                                .padding(14.dp),
                                            verticalAlignment = Alignment.CenterVertically,
                                            horizontalArrangement = Arrangement.spacedBy(12.dp),
                                        ) {
                                            Box(
                                                modifier = Modifier
                                                    .size(48.dp)
                                                    .clip(CircleShape)
                                                    .background(MaterialTheme.colorScheme.primary),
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
                                                    Text(
                                                        text = seller.name.firstOrNull()?.uppercase() ?: "P",
                                                        color = MaterialTheme.colorScheme.onPrimary,
                                                        fontWeight = FontWeight.ExtraBold,
                                                        fontSize = 18.sp,
                                                    )
                                                }
                                            }
                                            Column(modifier = Modifier.weight(1f)) {
                                                Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(5.dp)) {
                                                    Text(
                                                        text = seller.name,
                                                        fontWeight = FontWeight.Bold,
                                                        fontSize = 15.5.sp,
                                                        maxLines = 1,
                                                        overflow = TextOverflow.Ellipsis,
                                                    )
                                                    if (seller.verifiedSeller) {
                                                        Icon(Icons.Filled.Verified, contentDescription = "Verifikovan", tint = KtBlueVerified, modifier = Modifier.size(16.dp))
                                                    }
                                                }
                                                Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                                                    if (seller.location.isNotBlank()) {
                                                        Text(seller.location, fontSize = 12.5.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                                                    }
                                                    if (seller.ratingCount > 0) {
                                                        Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(2.dp)) {
                                                            Icon(Icons.Filled.Star, contentDescription = null, tint = KtYellow, modifier = Modifier.size(14.dp))
                                                            Text(
                                                                text = String.format(Locale.US, "%.1f (%d)", seller.ratingAvg, seller.ratingCount),
                                                                fontSize = 12.5.sp,
                                                                fontWeight = FontWeight.SemiBold,
                                                            )
                                                        }
                                                    }
                                                }
                                            }
                                            Surface(
                                                color = MaterialTheme.colorScheme.primaryContainer,
                                                shape = RoundedCornerShape(9.dp),
                                            ) {
                                                Row(
                                                    modifier = Modifier.padding(horizontal = 10.dp, vertical = 6.dp),
                                                    verticalAlignment = Alignment.CenterVertically,
                                                    horizontalArrangement = Arrangement.spacedBy(4.dp),
                                                ) {
                                                    Icon(Icons.Filled.Storefront, contentDescription = null, tint = MaterialTheme.colorScheme.onPrimaryContainer, modifier = Modifier.size(15.dp))
                                                    Text("Izlog", fontSize = 12.sp, fontWeight = FontWeight.Bold, color = MaterialTheme.colorScheme.onPrimaryContainer)
                                                }
                                            }
                                        }
                                    }

                                    // Vidljiv broj telefona prodavca sa Kopiraj & Pozovi dugmadima
                                    if (visiblePhone.isNotBlank()) {
                                        if (seller != null) {
                                            HorizontalDivider(color = MaterialTheme.colorScheme.outline.copy(alpha = 0.6f))
                                        }
                                        Row(
                                            modifier = Modifier
                                                .fillMaxWidth()
                                                .background(MaterialTheme.colorScheme.primaryContainer.copy(alpha = 0.35f))
                                                .padding(horizontal = 14.dp, vertical = 11.dp),
                                            verticalAlignment = Alignment.CenterVertically,
                                            horizontalArrangement = Arrangement.SpaceBetween,
                                        ) {
                                            Row(
                                                verticalAlignment = Alignment.CenterVertically,
                                                horizontalArrangement = Arrangement.spacedBy(10.dp),
                                                modifier = Modifier
                                                    .weight(1f)
                                                    .clickable {
                                                        val dialTarget = detail.callUrl ?: "tel:${visiblePhone.replace(" ", "")}"
                                                        ExternalActions.dial(context, dialTarget)
                                                    },
                                            ) {
                                                Box(
                                                    modifier = Modifier
                                                        .size(36.dp)
                                                        .clip(CircleShape)
                                                        .background(KtGreen),
                                                    contentAlignment = Alignment.Center,
                                                ) {
                                                    Icon(Icons.Filled.Call, contentDescription = null, tint = Color.White, modifier = Modifier.size(18.dp))
                                                }
                                                Column {
                                                    Text(
                                                        text = "Kontakt telefon",
                                                        fontSize = 11.sp,
                                                        fontWeight = FontWeight.Medium,
                                                        color = MaterialTheme.colorScheme.onSurfaceVariant,
                                                    )
                                                    Text(
                                                        text = visiblePhone,
                                                        fontSize = 17.sp,
                                                        fontWeight = FontWeight.ExtraBold,
                                                        color = MaterialTheme.colorScheme.primary,
                                                        letterSpacing = 0.3.sp,
                                                    )
                                                }
                                            }

                                            Row(horizontalArrangement = Arrangement.spacedBy(6.dp)) {
                                                Surface(
                                                    onClick = {
                                                        clipboard.setText(androidx.compose.ui.text.AnnotatedString(visiblePhone))
                                                        onShowMessage("Broj $visiblePhone je kopiran.")
                                                    },
                                                    shape = RoundedCornerShape(9.dp),
                                                    color = MaterialTheme.colorScheme.surface,
                                                    border = BorderStroke(1.dp, MaterialTheme.colorScheme.outline),
                                                ) {
                                                    Text(
                                                        text = "Kopiraj",
                                                        fontSize = 12.sp,
                                                        fontWeight = FontWeight.Bold,
                                                        color = MaterialTheme.colorScheme.onSurface,
                                                        modifier = Modifier.padding(horizontal = 10.dp, vertical = 7.dp),
                                                    )
                                                }
                                                Surface(
                                                    onClick = {
                                                        val dialTarget = detail.callUrl ?: "tel:${visiblePhone.replace(" ", "")}"
                                                        ExternalActions.dial(context, dialTarget)
                                                    },
                                                    shape = RoundedCornerShape(9.dp),
                                                    color = KtGreen,
                                                ) {
                                                    Text(
                                                        text = "Pozovi",
                                                        fontSize = 12.sp,
                                                        fontWeight = FontWeight.Bold,
                                                        color = Color.White,
                                                        modifier = Modifier.padding(horizontal = 12.dp, vertical = 7.dp),
                                                    )
                                                }
                                            }
                                        }
                                    }
                                }
                            }
                        }
                    }

                    // Specs
                    if (detail.facts.isNotEmpty()) {
                        item {
                            Card(
                                shape = RoundedCornerShape(14.dp),
                                colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
                                border = BorderStroke(1.dp, MaterialTheme.colorScheme.outline),
                                modifier = Modifier
                                    .fillMaxWidth()
                                    .padding(horizontal = 12.dp),
                            ) {
                                Column(modifier = Modifier.padding(14.dp)) {
                                    Text("Specifikacije", fontWeight = FontWeight.Bold, fontSize = 15.sp)
                                    Spacer(Modifier.height(8.dp))
                                    detail.facts.forEachIndexed { idx, fact ->
                                        Row(
                                            modifier = Modifier
                                                .fillMaxWidth()
                                                .padding(vertical = 7.dp),
                                            horizontalArrangement = Arrangement.SpaceBetween,
                                        ) {
                                            Text(fact.label, fontSize = 13.5.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                                            Text(fact.value, fontSize = 13.5.sp, fontWeight = FontWeight.SemiBold)
                                        }
                                        if (idx < detail.facts.lastIndex) {
                                            HorizontalDivider(color = MaterialTheme.colorScheme.outline.copy(alpha = 0.5f))
                                        }
                                    }
                                }
                            }
                        }
                    }

                    // Description
                    if (detail.description.isNotBlank()) {
                        item {
                            Card(
                                shape = RoundedCornerShape(14.dp),
                                colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
                                border = BorderStroke(1.dp, MaterialTheme.colorScheme.outline),
                                modifier = Modifier
                                    .fillMaxWidth()
                                    .padding(horizontal = 12.dp),
                            ) {
                                Column(modifier = Modifier.padding(14.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                                    Text("Opis oglasa", fontWeight = FontWeight.Bold, fontSize = 15.sp)
                                    Text(
                                        text = detail.description,
                                        fontSize = 14.5.sp,
                                        lineHeight = 22.sp,
                                        color = MaterialTheme.colorScheme.onSurface,
                                    )
                                }
                            }
                        }
                    }

                    // Similar ads
                    if (detail.similar.isNotEmpty()) {
                        item {
                            Column(verticalArrangement = Arrangement.spacedBy(8.dp)) {
                                Text(
                                    text = "Slični oglasi",
                                    fontWeight = FontWeight.Bold,
                                    fontSize = 16.sp,
                                    modifier = Modifier.padding(horizontal = 14.dp),
                                )
                                LazyRow(
                                    contentPadding = PaddingValues(horizontal = 12.dp),
                                    horizontalArrangement = Arrangement.spacedBy(10.dp),
                                ) {
                                    items(detail.similar, key = { it.id }) { sim ->
                                        AdGridCard(
                                            ad = sim,
                                            isFavorite = favoriteIds.contains(sim.id) || sim.favorite,
                                            onClick = { onOpenAd(sim.id) },
                                            onToggleFavorite = {
                                                scope.launch { repository.toggleFavorite(sim.id) }
                                            },
                                            modifier = Modifier.width(168.dp),
                                        )
                                    }
                                }
                            }
                        }
                    }
                }

                // Fullscreen pinch-to-zoom gallery dialog
                if (lightboxIndex >= 0 && gallery.isNotEmpty()) {
                    FullscreenGalleryDialog(
                        images = gallery,
                        initialPage = lightboxIndex,
                        onDismiss = { lightboxIndex = -1 },
                    )
                }
            }
        }
    }
}

@Composable
private fun FullscreenGalleryDialog(
    images: List<String>,
    initialPage: Int,
    onDismiss: () -> Unit,
) {
    Dialog(
        onDismissRequest = onDismiss,
        properties = DialogProperties(usePlatformDefaultWidth = false),
    ) {
        val pagerState = rememberPagerState(initialPage = initialPage, pageCount = { images.size })
        val scope = rememberCoroutineScope()
        var currentPageScale by remember { mutableFloatStateOf(1f) }

        LaunchedEffect(pagerState.currentPage) {
            currentPageScale = 1f
        }

        Box(
            modifier = Modifier
                .fillMaxSize()
                .background(Color.Black),
        ) {
            HorizontalPager(
                state = pagerState,
                userScrollEnabled = currentPageScale <= 1.05f,
                modifier = Modifier.fillMaxSize(),
            ) { page ->
                var scale by remember { mutableFloatStateOf(1f) }
                var offset by remember { mutableStateOf(Offset.Zero) }

                LaunchedEffect(pagerState.currentPage) {
                    if (pagerState.currentPage != page) {
                        scale = 1f
                        offset = Offset.Zero
                    }
                }

                AsyncImage(
                    model = images[page],
                    contentDescription = null,
                    contentScale = ContentScale.Fit,
                    modifier = Modifier
                        .fillMaxSize()
                        .pointerInput(page) {
                            detectTapGestures(
                                onDoubleTap = {
                                    if (scale > 1.05f) {
                                        scale = 1f
                                        offset = Offset.Zero
                                    } else {
                                        scale = 2.5f
                                    }
                                    if (pagerState.currentPage == page) {
                                        currentPageScale = scale
                                    }
                                },
                            )
                        }
                        .pointerInput(page) {
                            awaitEachGesture {
                                awaitFirstDown(requireUnconsumed = false)
                                do {
                                    val event = awaitPointerEvent()
                                    val pointerCount = event.changes.count { it.pressed }
                                    val zoomChange = event.calculateZoom()
                                    val panChange = event.calculatePan()

                                    // Propusti jednoprstno prevlačenje HorizontalPager-u dok slika nije zumirana!
                                    if (pointerCount >= 2 || scale > 1.05f) {
                                        val nextScale = (scale * zoomChange).coerceIn(1f, 4f)
                                        scale = nextScale
                                        offset = if (nextScale > 1.05f) offset + panChange else Offset.Zero
                                        if (pagerState.currentPage == page) {
                                            currentPageScale = nextScale
                                        }
                                        event.changes.forEach { it.consume() }
                                    }
                                } while (event.changes.any { it.pressed })
                            }
                        }
                        .graphicsLayer(
                            scaleX = scale,
                            scaleY = scale,
                            translationX = offset.x,
                            translationY = offset.y,
                        ),
                )
            }

            IconButton(
                onClick = onDismiss,
                modifier = Modifier
                    .align(Alignment.TopEnd)
                    .padding(16.dp)
                    .clip(CircleShape)
                    .background(Color(0x99000000)),
            ) {
                Icon(Icons.Filled.Close, contentDescription = "Zatvori", tint = Color.White)
            }

            if (images.size > 1 && pagerState.currentPage > 0) {
                IconButton(
                    onClick = {
                        scope.launch { pagerState.animateScrollToPage(pagerState.currentPage - 1) }
                    },
                    modifier = Modifier
                        .align(Alignment.CenterStart)
                        .padding(start = 10.dp)
                        .clip(CircleShape)
                        .background(Color(0x88000000)),
                ) {
                    Icon(Icons.AutoMirrored.Filled.KeyboardArrowLeft, contentDescription = "Prethodna", tint = Color.White)
                }
            }

            if (images.size > 1 && pagerState.currentPage < images.lastIndex) {
                IconButton(
                    onClick = {
                        scope.launch { pagerState.animateScrollToPage(pagerState.currentPage + 1) }
                    },
                    modifier = Modifier
                        .align(Alignment.CenterEnd)
                        .padding(end = 10.dp)
                        .clip(CircleShape)
                        .background(Color(0x88000000)),
                ) {
                    Icon(Icons.AutoMirrored.Filled.KeyboardArrowRight, contentDescription = "Sledeća", tint = Color.White)
                }
            }

            Surface(
                color = Color(0x99000000),
                shape = RoundedCornerShape(99.dp),
                modifier = Modifier
                    .align(Alignment.BottomCenter)
                    .padding(bottom = 28.dp),
            ) {
                Text(
                    text = "${pagerState.currentPage + 1} / ${images.size}",
                    color = Color.White,
                    fontWeight = FontWeight.Bold,
                    modifier = Modifier.padding(horizontal = 14.dp, vertical = 6.dp),
                )
            }
        }
    }
}

private fun formatPhoneNicely(raw: String): String {
    val clean = raw.trim()
    if (clean.isBlank()) return ""
    val digits = clean.filter(Char::isDigit)
    val local = when {
        digits.startsWith("381") && digits.length >= 11 -> "0" + digits.drop(3)
        digits.startsWith("00381") && digits.length >= 13 -> "0" + digits.drop(5)
        else -> digits
    }
    return when {
        local.startsWith("06") && local.length == 10 -> "${local.substring(0, 3)} ${local.substring(3, 6)} ${local.substring(6)}"
        local.startsWith("06") && local.length == 9 -> "${local.substring(0, 3)} ${local.substring(3, 6)} ${local.substring(6)}"
        else -> clean
    }
}
