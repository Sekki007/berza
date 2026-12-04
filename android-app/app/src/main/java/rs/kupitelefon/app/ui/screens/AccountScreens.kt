package rs.kupitelefon.app.ui.screens

import android.net.Uri
import androidx.activity.compose.rememberLauncherForActivityResult
import androidx.activity.result.PickVisualMediaRequest
import androidx.activity.result.contract.ActivityResultContracts
import androidx.compose.animation.AnimatedVisibility
import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.clickable
import androidx.compose.foundation.gestures.detectDragGesturesAfterLongPress
import androidx.compose.foundation.horizontalScroll
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.ExperimentalLayoutApi
import androidx.compose.foundation.layout.FlowRow
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.ArrowBack
import androidx.compose.material.icons.automirrored.filled.Chat
import androidx.compose.material.icons.automirrored.filled.ExitToApp
import androidx.compose.material.icons.automirrored.filled.HelpOutline
import androidx.compose.material.icons.automirrored.filled.KeyboardArrowRight
import androidx.compose.material.icons.automirrored.filled.OpenInNew
import androidx.compose.material.icons.filled.AccountBalanceWallet
import androidx.compose.material.icons.filled.AddAPhoto
import androidx.compose.material.icons.filled.Bookmarks
import androidx.compose.material.icons.filled.Calculate
import androidx.compose.material.icons.filled.Call
import androidx.compose.material.icons.filled.CheckCircle
import androidx.compose.material.icons.filled.Close
import androidx.compose.material.icons.filled.DarkMode
import androidx.compose.material.icons.filled.Delete
import androidx.compose.material.icons.filled.Edit
import androidx.compose.material.icons.filled.Email
import androidx.compose.material.icons.filled.Favorite
import androidx.compose.material.icons.filled.Inventory2
import androidx.compose.material.icons.filled.LocationOn
import androidx.compose.material.icons.filled.Notifications
import androidx.compose.material.icons.filled.PauseCircleOutline
import androidx.compose.material.icons.filled.Person
import androidx.compose.material.icons.filled.PhotoLibrary
import androidx.compose.material.icons.filled.PlayCircleOutline
import androidx.compose.material.icons.filled.QrCodeScanner
import androidx.compose.material.icons.filled.Refresh
import androidx.compose.material.icons.filled.RotateLeft
import androidx.compose.material.icons.filled.RotateRight
import androidx.compose.material.icons.filled.Search
import androidx.compose.material.icons.filled.Share
import androidx.compose.material.icons.filled.Star
import androidx.compose.material.icons.filled.Storefront
import androidx.compose.material.icons.filled.Verified
import androidx.compose.material.icons.filled.Visibility
import androidx.compose.material.icons.outlined.DeleteOutline
import androidx.compose.material.icons.outlined.NotificationsNone
import androidx.compose.material3.AlertDialog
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
import androidx.compose.material3.ModalBottomSheet
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.OutlinedTextFieldDefaults
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Surface
import androidx.compose.material3.Switch
import androidx.compose.material3.SwitchDefaults
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.material3.TopAppBar
import androidx.compose.material3.TopAppBarDefaults
import androidx.compose.material3.pulltorefresh.PullToRefreshBox
import androidx.compose.material3.rememberModalBottomSheetState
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
import androidx.compose.ui.graphics.Brush
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.graphicsLayer
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.input.pointer.pointerInput
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.platform.LocalDensity
import androidx.compose.ui.zIndex
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.compose.ui.window.Dialog
import androidx.compose.ui.window.DialogProperties
import androidx.core.content.FileProvider
import coil.compose.AsyncImage
import kotlinx.coroutines.launch
import rs.kupitelefon.app.BuildConfig
import rs.kupitelefon.app.data.network.ImageCompressor
import java.io.File
import rs.kupitelefon.app.data.CatalogDefaults
import rs.kupitelefon.app.data.model.AdCard
import rs.kupitelefon.app.data.model.AppNotification
import rs.kupitelefon.app.data.model.AuthUser
import rs.kupitelefon.app.data.model.MyAdsCounts
import rs.kupitelefon.app.data.repository.KupiTelefonRepository
import rs.kupitelefon.app.ui.components.AdListCard
import rs.kupitelefon.app.ui.components.EmptyState
import rs.kupitelefon.app.ui.components.ErrorState
import rs.kupitelefon.app.ui.components.ExternalActions
import rs.kupitelefon.app.ui.theme.KtBlueVerified
import rs.kupitelefon.app.ui.theme.KtGreen
import rs.kupitelefon.app.ui.theme.KtGreenDark
import rs.kupitelefon.app.ui.theme.KtGreenSoft
import rs.kupitelefon.app.ui.theme.KtRed
import rs.kupitelefon.app.ui.theme.KtYellow
import rs.kupitelefon.app.ui.theme.KtYellowSoft
import rs.kupitelefon.app.ui.theme.KtYellowText
import rs.kupitelefon.app.ui.theme.ThemeMode
import rs.kupitelefon.app.ui.theme.ThemePreference
import java.text.NumberFormat
import java.util.Locale

@OptIn(ExperimentalMaterial3Api::class, ExperimentalLayoutApi::class)
@Composable
fun AccountScreen(
    repository: KupiTelefonRepository,
    onOpenLogin: () -> Unit,
    onOpenRegister: () -> Unit,
    onOpenMyAds: () -> Unit,
    onOpenFavorites: () -> Unit,
    onOpenNotifications: () -> Unit,
    onOpenMessages: () -> Unit = {},
    onOpenSavedSearches: () -> Unit = {},
    onOpenPriceEstimate: () -> Unit = {},
    onOpenMyShop: (String, Int) -> Unit,
    onShowMessage: (String) -> Unit,
    onCheckForUpdate: () -> Unit = {},
    onOpenImeiCheck: () -> Unit = {},
    onOpenWallet: () -> Unit = {},
    onOpenProfileSettings: () -> Unit = {},
    onOpenSupportChat: () -> Unit = {},
) {
    val context = LocalContext.current
    val scope = rememberCoroutineScope()
    val user by repository.currentUser.collectAsState()
    val unreadNotifs by repository.unreadNotifications.collectAsState()
    val unreadMessages by repository.unreadMessages.collectAsState()
    val favoriteIds by repository.favoriteIds.collectAsState()
    val themeMode by ThemePreference.mode.collectAsState()

    var myAdsCounts by remember { mutableStateOf(MyAdsCounts()) }
    var fallbackViews by remember { mutableIntStateOf(0) }
    var fallbackLogoUrl by remember { mutableStateOf<String?>(null) }
    var fallbackPhone by remember { mutableStateOf("") }
    var fallbackBio by remember { mutableStateOf("") }
    var fallbackShopSlug by remember { mutableStateOf("") }
    var isRefreshing by remember { mutableStateOf(false) }
    var showEditProfileSheet by remember { mutableStateOf(false) }

    fun refreshAccountData(showSpinner: Boolean = false) {
        if (user == null) return
        scope.launch {
            if (showSpinner) isRefreshing = true
            repository.bootstrapSession()
            repository.getMyAds("all").onSuccess { res ->
                myAdsCounts = res.counts
                fallbackViews = res.items.sumOf { it.views }
            }
            val u = repository.currentUser.value
            if (u != null && (u.logoUrl.isNullOrBlank() || u.phoneDisplay.isBlank())) {
                repository.getShop(slug = u.shopSlug.ifBlank { u.username }, sellerId = u.id, page = 1).onSuccess { shop ->
                    shop.seller?.let { s ->
                        if (!s.logoUrl.isNullOrBlank()) fallbackLogoUrl = s.logoUrl
                        if (s.phoneDisplay.isNotBlank()) fallbackPhone = s.phoneDisplay
                        else if (!s.callUrl.isNullOrBlank()) fallbackPhone = s.callUrl.removePrefix("tel:")
                        if (s.bio.isNotBlank()) fallbackBio = s.bio
                        if (s.shopSlug.isNotBlank()) fallbackShopSlug = s.shopSlug
                    }
                }
            }
            isRefreshing = false
        }
    }

    LaunchedEffect(user?.id) {
        if (user != null) {
            refreshAccountData(showSpinner = false)
        }
    }

    Scaffold(
        topBar = {
            Column {
                TopAppBar(
                    title = {
                        Text("Moj nalog", fontWeight = FontWeight.ExtraBold, fontSize = 19.sp)
                    },
                    actions = {
                        if (user != null) {
                            IconButton(onClick = { showEditProfileSheet = true }) {
                                Icon(Icons.Filled.Edit, contentDescription = "Izmeni profil", tint = KtGreen)
                            }
                        }
                    },
                    colors = TopAppBarDefaults.topAppBarColors(containerColor = MaterialTheme.colorScheme.surface),
                )
                HorizontalDivider(color = MaterialTheme.colorScheme.outline)
            }
        },
    ) { padding ->
        if (user == null) {
            Column(
                modifier = Modifier
                    .fillMaxSize()
                    .padding(padding)
                    .background(MaterialTheme.colorScheme.background)
                    .verticalScroll(rememberScrollState())
                    .padding(14.dp),
                verticalArrangement = Arrangement.spacedBy(12.dp),
            ) {
                Card(
                    shape = RoundedCornerShape(18.dp),
                    colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
                    border = BorderStroke(1.dp, MaterialTheme.colorScheme.outline),
                    modifier = Modifier.fillMaxWidth(),
                ) {
                    Column(
                        modifier = Modifier.padding(20.dp),
                        horizontalAlignment = Alignment.CenterHorizontally,
                        verticalArrangement = Arrangement.spacedBy(10.dp),
                    ) {
                        Box(
                            modifier = Modifier
                                .size(64.dp)
                                .clip(CircleShape)
                                .background(KtGreenSoft),
                            contentAlignment = Alignment.Center,
                        ) {
                            Icon(Icons.Filled.Person, contentDescription = null, tint = KtGreen, modifier = Modifier.size(34.dp))
                        }
                        Text("Prijavi se na KupiTelefon", fontSize = 19.sp, fontWeight = FontWeight.ExtraBold)
                        Text(
                            text = "Objavljuj oglase besplatno, šalji poruke, upravljaj svojim izlogom i prati statistiku na svim uređajima.",
                            fontSize = 13.5.sp,
                            color = MaterialTheme.colorScheme.onSurfaceVariant,
                        )
                        Button(
                            onClick = onOpenLogin,
                            colors = ButtonDefaults.buttonColors(containerColor = KtGreen, contentColor = Color.White),
                            modifier = Modifier.fillMaxWidth().height(48.dp),
                            shape = RoundedCornerShape(12.dp),
                        ) {
                            Text("Prijavi se", fontWeight = FontWeight.Bold, fontSize = 15.sp)
                        }
                        OutlinedButton(
                            onClick = onOpenRegister,
                            modifier = Modifier.fillMaxWidth().height(48.dp),
                            shape = RoundedCornerShape(12.dp),
                        ) {
                            Text("Napravi nalog besplatno", fontWeight = FontWeight.Bold, fontSize = 15.sp, color = KtGreenDark)
                        }
                    }
                }

                ThemeSelectorCard(
                    selected = themeMode,
                    onSelect = { ThemePreference.setMode(context, it) },
                )

                AccountSectionLabel("ALATI NA KUPITELEFON.RS")
                Card(
                    shape = RoundedCornerShape(16.dp),
                    colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
                    border = BorderStroke(1.dp, MaterialTheme.colorScheme.outline),
                ) {
                    Column {
                        AccountMenuRow(
                            icon = Icons.Filled.Calculate,
                            title = "Procena cene telefona",
                            subtitle = "Proveri realnu tržišnu cenu uređaja",
                            onClick = onOpenPriceEstimate,
                        )
                        HorizontalDivider(color = MaterialTheme.colorScheme.outline.copy(alpha = 0.5f))
                        AccountMenuRow(
                            icon = Icons.Filled.QrCodeScanner,
                            title = "Provera IMEI broja",
                            subtitle = "Besplatna IMEI provera telefona",
                            onClick = onOpenImeiCheck,
                        )
                    }
                }
            }
            return@Scaffold
        }

        val u = user!!
        val activeAdsCount = if (u.adsActive > 0) u.adsActive else myAdsCounts.active
        val soldAdsCount = if (u.adsSold > 0) u.adsSold else myAdsCounts.sold
        val totalViewsCount = if (u.totalViews > 0) u.totalViews else fallbackViews
        val effectiveLogo = u.logoUrl?.ifBlank { null } ?: fallbackLogoUrl
        val effectivePhone = u.phoneDisplay.ifBlank { u.phone }.ifBlank { fallbackPhone }
        val effectiveSlug = u.shopSlug.ifBlank { fallbackShopSlug }.ifBlank { u.username }
        val effectiveShopUrl = u.shopUrl.ifBlank { "https://kupitelefon.rs/izlog/$effectiveSlug" }
        val creditsText = u.creditsLabel.ifBlank { "${u.credits} din" }

        PullToRefreshBox(
            isRefreshing = isRefreshing,
            onRefresh = { refreshAccountData(showSpinner = true) },
            modifier = Modifier
                .fillMaxSize()
                .padding(padding)
                .background(MaterialTheme.colorScheme.background),
        ) {
            Column(
                modifier = Modifier
                    .fillMaxSize()
                    .verticalScroll(rememberScrollState())
                    .padding(14.dp),
                verticalArrangement = Arrangement.spacedBy(14.dp),
            ) {
                // 1. HERO PROFIL KARTICA SA PODACIMA I STATISTIKOM
                Card(
                    shape = RoundedCornerShape(18.dp),
                    colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
                    border = BorderStroke(1.dp, MaterialTheme.colorScheme.outline),
                    elevation = CardDefaults.cardElevation(defaultElevation = 1.5.dp),
                    modifier = Modifier.fillMaxWidth(),
                ) {
                    Column {
                        Box(
                            modifier = Modifier
                                .fillMaxWidth()
                                .height(46.dp)
                                .background(
                                    Brush.horizontalGradient(
                                        listOf(Color(0xFF144D27), KtGreen, Color(0xFF2F8546))
                                    )
                                )
                                .padding(horizontal = 14.dp),
                            contentAlignment = Alignment.CenterEnd,
                        ) {
                            if (u.memberSince.isNotBlank()) {
                                Text(
                                    text = "Član od ${u.memberSince}",
                                    color = Color.White.copy(alpha = 0.9f),
                                    fontSize = 11.sp,
                                    fontWeight = FontWeight.SemiBold,
                                )
                            }
                        }

                        Column(
                            modifier = Modifier.padding(14.dp),
                            verticalArrangement = Arrangement.spacedBy(12.dp),
                        ) {
                            Row(
                                verticalAlignment = Alignment.CenterVertically,
                                horizontalArrangement = Arrangement.spacedBy(12.dp),
                            ) {
                                Box(
                                    modifier = Modifier
                                        .size(60.dp)
                                        .clip(CircleShape)
                                        .border(2.dp, KtGreenSoft, CircleShape)
                                        .background(KtGreen),
                                    contentAlignment = Alignment.Center,
                                ) {
                                    if (!effectiveLogo.isNullOrBlank()) {
                                        AsyncImage(
                                            model = effectiveLogo,
                                            contentDescription = u.name,
                                            contentScale = ContentScale.Crop,
                                            modifier = Modifier.fillMaxSize(),
                                        )
                                    } else {
                                        Text(
                                            text = u.name.firstOrNull()?.uppercase() ?: "K",
                                            color = Color.White,
                                            fontSize = 23.sp,
                                            fontWeight = FontWeight.ExtraBold,
                                        )
                                    }
                                }

                                Column(modifier = Modifier.weight(1f), verticalArrangement = Arrangement.spacedBy(3.dp)) {
                                    Row(
                                        verticalAlignment = Alignment.CenterVertically,
                                        horizontalArrangement = Arrangement.spacedBy(5.dp),
                                    ) {
                                        Text(
                                            text = u.name.ifBlank { u.username },
                                            fontSize = 18.sp,
                                            fontWeight = FontWeight.ExtraBold,
                                            maxLines = 1,
                                            overflow = TextOverflow.Ellipsis,
                                        )
                                        if (u.verifiedSeller || u.isBusiness) {
                                            Icon(Icons.Filled.Verified, contentDescription = null, tint = KtBlueVerified, modifier = Modifier.size(17.dp))
                                        }
                                    }
                                    Text(
                                        text = "@${u.username}",
                                        fontSize = 12.5.sp,
                                        color = MaterialTheme.colorScheme.onSurfaceVariant,
                                    )
                                    FlowRow(
                                        horizontalArrangement = Arrangement.spacedBy(5.dp),
                                        verticalArrangement = Arrangement.spacedBy(4.dp),
                                    ) {
                                        if (u.verifiedPhone) {
                                            ProfileBadge("✓ Telefon", KtGreenSoft, KtGreenDark)
                                        }
                                        if (u.isBusiness) {
                                            ProfileBadge("✓ PIB Firma", Color(0xFFE0F2FE), Color(0xFF0369A1))
                                        } else if (u.businessStatus == "pending") {
                                            ProfileBadge("PIB na proveri", KtYellowSoft, KtYellowText)
                                        }
                                        if (u.isAdmin) {
                                            ProfileBadge("Admin", Color(0xFFF3E8FF), Color(0xFF6B21A8))
                                        }
                                        if (u.ratingCount > 0) {
                                            ProfileBadge(
                                                "★ ${String.format(Locale.US, "%.1f", u.ratingAvg)} (${u.ratingCount})",
                                                KtYellowSoft,
                                                KtYellowText,
                                            )
                                        }
                                    }
                                }
                            }

                            if (effectivePhone.isNotBlank() || u.email.isNotBlank() || u.location.isNotBlank()) {
                                Surface(
                                    shape = RoundedCornerShape(12.dp),
                                    color = MaterialTheme.colorScheme.surfaceVariant.copy(alpha = 0.55f),
                                    modifier = Modifier.fillMaxWidth(),
                                ) {
                                    Column(
                                        modifier = Modifier.padding(horizontal = 12.dp, vertical = 9.dp),
                                        verticalArrangement = Arrangement.spacedBy(5.dp),
                                    ) {
                                        if (effectivePhone.isNotBlank()) ProfileInfoLine(icon = Icons.Filled.Call, text = effectivePhone)
                                        if (u.email.isNotBlank()) ProfileInfoLine(icon = Icons.Filled.Email, text = u.email)
                                        if (u.location.isNotBlank()) ProfileInfoLine(icon = Icons.Filled.LocationOn, text = u.location)
                                    }
                                }
                            }

                            val nf = remember { NumberFormat.getNumberInstance(Locale("sr", "RS")) }
                            Row(
                                modifier = Modifier.fillMaxWidth(),
                                horizontalArrangement = Arrangement.spacedBy(6.dp),
                            ) {
                                AccountKpiBox(
                                    value = activeAdsCount.toString(),
                                    label = "Aktivnih",
                                    accent = KtGreenDark,
                                    onClick = onOpenMyAds,
                                    modifier = Modifier.weight(1f),
                                )
                                AccountKpiBox(
                                    value = nf.format(totalViewsCount),
                                    label = "Pregleda",
                                    accent = MaterialTheme.colorScheme.onSurface,
                                    onClick = onOpenMyAds,
                                    modifier = Modifier.weight(1f),
                                )
                                AccountKpiBox(
                                    value = favoriteIds.size.toString(),
                                    label = "Omiljenih",
                                    accent = KtRed,
                                    onClick = onOpenFavorites,
                                    modifier = Modifier.weight(1f),
                                )
                                AccountKpiBox(
                                    value = creditsText,
                                    label = "Krediti",
                                    accent = Color(0xFFB45309),
                                    onClick = onOpenWallet,
                                    modifier = Modifier.weight(1f),
                                )
                            }
                        }
                    }
                }

                // 2. KREDITI & TOP ISTICANJE BANER
                Surface(
                    shape = RoundedCornerShape(16.dp),
                    color = rs.kupitelefon.app.ui.theme.KtSemanticColors.amberContainer(),
                    border = BorderStroke(1.dp, KtYellow.copy(alpha = 0.55f)),
                    modifier = Modifier
                        .fillMaxWidth()
                        .clickable(onClick = onOpenWallet),
                ) {
                    Row(
                        modifier = Modifier.padding(14.dp),
                        verticalAlignment = Alignment.CenterVertically,
                        horizontalArrangement = Arrangement.spacedBy(12.dp),
                    ) {
                        Box(
                            modifier = Modifier
                                .size(40.dp)
                                .clip(CircleShape)
                                .background(KtYellow),
                            contentAlignment = Alignment.Center,
                        ) {
                            Icon(Icons.Filled.AccountBalanceWallet, contentDescription = null, tint = Color(0xFF1C242B), modifier = Modifier.size(20.dp))
                        }
                        Column(modifier = Modifier.weight(1f)) {
                            Text(
                                "Krediti i TOP isticanje",
                                fontWeight = FontWeight.ExtraBold,
                                fontSize = 14.5.sp,
                                color = rs.kupitelefon.app.ui.theme.KtSemanticColors.amberContent(),
                            )
                            Text(
                                text = "Stanje: $creditsText · Dopuni kredit ili istakni oglase",
                                fontSize = 12.sp,
                                color = rs.kupitelefon.app.ui.theme.KtSemanticColors.amberContent().copy(alpha = 0.85f),
                            )
                        }
                        Icon(
                            Icons.AutoMirrored.Filled.OpenInNew,
                            contentDescription = null,
                            tint = rs.kupitelefon.app.ui.theme.KtSemanticColors.amberContent(),
                            modifier = Modifier.size(18.dp),
                        )
                    }
                }

                // 3. MOJA PRODAJA I IZLOG
                AccountSectionLabel("MOJA PRODAJA I IZLOG")
                Card(
                    shape = RoundedCornerShape(16.dp),
                    colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
                    border = BorderStroke(1.dp, MaterialTheme.colorScheme.outline),
                ) {
                    Column {
                        AccountMenuRow(
                            icon = Icons.Filled.Inventory2,
                            title = "Moji oglasi",
                            subtitle = "$activeAdsCount aktivnih · $soldAdsCount prodatih · pretraga i brza izmena",
                            onClick = onOpenMyAds,
                        )
                        HorizontalDivider(color = MaterialTheme.colorScheme.outline.copy(alpha = 0.5f))
                        AccountMenuRow(
                            icon = Icons.Filled.Storefront,
                            title = "Moj izlog",
                            subtitle = "Otvori svoju radnju na KupiTelefon",
                            onClick = { onOpenMyShop(effectiveSlug, u.id) },
                        )
                        HorizontalDivider(color = MaterialTheme.colorScheme.outline.copy(alpha = 0.5f))
                        AccountMenuRow(
                            icon = Icons.Filled.Share,
                            title = "Podeli link mog izloga",
                            subtitle = effectiveShopUrl.removePrefix("https://"),
                            onClick = {
                                ExternalActions.shareText(
                                    context,
                                    "${u.name.ifBlank { u.username }} — Izlog na KupiTelefon.rs",
                                    effectiveShopUrl,
                                )
                            },
                        )
                        HorizontalDivider(color = MaterialTheme.colorScheme.outline.copy(alpha = 0.5f))
                        AccountMenuRow(
                            icon = Icons.Filled.Edit,
                            title = "Izmeni profil i opis izloga",
                            subtitle = "Ime, naziv radnje, grad, telefon i opis",
                            onClick = { showEditProfileSheet = true },
                        )
                    }
                }

                // 4. AKTIVNOST I KOMUNIKACIJA
                AccountSectionLabel("AKTIVNOST I KOMUNIKACIJA")
                Card(
                    shape = RoundedCornerShape(16.dp),
                    colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
                    border = BorderStroke(1.dp, MaterialTheme.colorScheme.outline),
                ) {
                    Column {
                        AccountMenuRow(
                            icon = Icons.AutoMirrored.Filled.Chat,
                            title = "Poruke",
                            subtitle = if (unreadMessages > 0) "$unreadMessages nepročitanih poruka" else "Razgovori sa kupcima i prodavcima",
                            badgeCount = unreadMessages,
                            onClick = onOpenMessages,
                        )
                        HorizontalDivider(color = MaterialTheme.colorScheme.outline.copy(alpha = 0.5f))
                        AccountMenuRow(
                            icon = Icons.Filled.Bookmarks,
                            title = "Sačuvane pretrage",
                            subtitle = if (u.savedSearchesCount > 0) "${u.savedSearchesCount} aktivnih alarma za oglase" else "Dobijaj alarm za nove oglase",
                            onClick = onOpenSavedSearches,
                        )
                        HorizontalDivider(color = MaterialTheme.colorScheme.outline.copy(alpha = 0.5f))
                        AccountMenuRow(
                            icon = Icons.Filled.Favorite,
                            title = "Omiljeni oglasi",
                            subtitle = "${favoriteIds.size} sačuvanih oglasa",
                            onClick = onOpenFavorites,
                        )
                        HorizontalDivider(color = MaterialTheme.colorScheme.outline.copy(alpha = 0.5f))
                        AccountMenuRow(
                            icon = Icons.Filled.Notifications,
                            title = "Obaveštenja",
                            subtitle = if (unreadNotifs > 0) "$unreadNotifs nepročitanih" else "Pregled obaveštenja",
                            badgeCount = unreadNotifs,
                            onClick = onOpenNotifications,
                        )
                    }
                }

                // 5. IZGLED APLIKACIJE (TAMNI / SVETLI REŽIM)
                ThemeSelectorCard(
                    selected = themeMode,
                    onSelect = { ThemePreference.setMode(context, it) },
                )

                // 6. ALATI I PODEŠAVANJA
                AccountSectionLabel("ALATI I PODEŠAVANJA")
                Card(
                    shape = RoundedCornerShape(16.dp),
                    colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
                    border = BorderStroke(1.dp, MaterialTheme.colorScheme.outline),
                ) {
                    Column {
                        AccountMenuRow(
                            icon = Icons.Filled.Calculate,
                            title = "Procena cene telefona",
                            subtitle = "Nativni kalkulator po realnim oglasima",
                            onClick = onOpenPriceEstimate,
                        )
                        HorizontalDivider(color = MaterialTheme.colorScheme.outline.copy(alpha = 0.5f))
                        AccountMenuRow(
                            icon = Icons.Filled.QrCodeScanner,
                            title = "Provera IMEI broja",
                            subtitle = "Proveri model, status i garanciju uređaja",
                            onClick = onOpenImeiCheck,
                        )
                        HorizontalDivider(color = MaterialTheme.colorScheme.outline.copy(alpha = 0.5f))
                        AccountMenuRow(
                            icon = Icons.Filled.Star,
                            title = "Podešavanja profila i lozinka",
                            subtitle = "Izmeni ime, telefon, grad, izlog i lozinku",
                            onClick = onOpenProfileSettings,
                        )
                        HorizontalDivider(color = MaterialTheme.colorScheme.outline.copy(alpha = 0.5f))
                        AccountMenuRow(
                            icon = Icons.AutoMirrored.Filled.HelpOutline,
                            title = "Pomoć i podrška (Live Chat)",
                            subtitle = "Piši KupiTelefon administratoru uživo",
                            onClick = onOpenSupportChat,
                        )
                    }
                }

                OutlinedButton(
                    onClick = {
                        scope.launch {
                            repository.logout()
                                .onSuccess { onShowMessage("Uspešno si odjavljen.") }
                                .onFailure { onShowMessage(repository.parseError(it)) }
                        }
                    },
                    border = BorderStroke(1.dp, KtRed.copy(alpha = 0.45f)),
                    colors = ButtonDefaults.outlinedButtonColors(contentColor = KtRed),
                    modifier = Modifier.fillMaxWidth().height(48.dp),
                    shape = RoundedCornerShape(12.dp),
                ) {
                    Icon(Icons.AutoMirrored.Filled.ExitToApp, contentDescription = null, modifier = Modifier.size(18.dp))
                    Spacer(Modifier.width(8.dp))
                    Text("Odjavi se", fontWeight = FontWeight.Bold)
                }

                Row(
                    modifier = Modifier.align(Alignment.CenterHorizontally),
                    verticalAlignment = Alignment.CenterVertically,
                    horizontalArrangement = Arrangement.spacedBy(8.dp),
                ) {
                    Text(
                        text = "KupiTelefon Android v${BuildConfig.VERSION_NAME}",
                        fontSize = 12.sp,
                        color = MaterialTheme.colorScheme.onSurfaceVariant,
                    )
                    Surface(
                        shape = RoundedCornerShape(99.dp),
                        color = MaterialTheme.colorScheme.primaryContainer.copy(alpha = 0.7f),
                        modifier = Modifier.clickable(onClick = onCheckForUpdate),
                    ) {
                        Row(
                            modifier = Modifier.padding(horizontal = 10.dp, vertical = 4.dp),
                            verticalAlignment = Alignment.CenterVertically,
                            horizontalArrangement = Arrangement.spacedBy(4.dp),
                        ) {
                            Icon(Icons.Filled.Refresh, contentDescription = null, tint = KtGreen, modifier = Modifier.size(13.dp))
                            Text("Proveri ažuriranje", fontSize = 11.5.sp, fontWeight = FontWeight.Bold, color = KtGreen)
                        }
                    }
                }
                Spacer(Modifier.height(8.dp))
            }
        }

        if (showEditProfileSheet) {
            EditProfileBottomSheet(
                user = u,
                fallbackPhone = effectivePhone,
                fallbackBio = u.bio.ifBlank { fallbackBio },
                onDismiss = { showEditProfileSheet = false },
                onSave = { fullName, shopName, location, phone, bio ->
                    scope.launch {
                        repository.updateProfile(
                            fullName = fullName,
                            shopName = shopName,
                            location = location,
                            phone = phone,
                            shopBio = bio,
                        ).onSuccess {
                            showEditProfileSheet = false
                            onShowMessage("Profil je uspešno sačuvan!")
                        }.onFailure { err ->
                            onShowMessage(repository.parseError(err))
                        }
                    }
                },
            )
        }
    }
}

@Composable
private fun ThemeSelectorCard(
    selected: ThemeMode,
    onSelect: (ThemeMode) -> Unit,
) {
    Card(
        shape = RoundedCornerShape(16.dp),
        colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
        border = BorderStroke(1.dp, MaterialTheme.colorScheme.outline),
        modifier = Modifier.fillMaxWidth(),
    ) {
        Column(
            modifier = Modifier.padding(14.dp),
            verticalArrangement = Arrangement.spacedBy(10.dp),
        ) {
            Row(
                verticalAlignment = Alignment.CenterVertically,
                horizontalArrangement = Arrangement.spacedBy(8.dp),
            ) {
                Icon(Icons.Filled.DarkMode, contentDescription = null, tint = KtGreen, modifier = Modifier.size(18.dp))
                Text("Izgled aplikacije", fontWeight = FontWeight.Bold, fontSize = 14.sp)
            }
            Row(
                modifier = Modifier
                    .fillMaxWidth()
                    .clip(RoundedCornerShape(11.dp))
                    .background(MaterialTheme.colorScheme.surfaceVariant)
                    .padding(3.dp),
                horizontalArrangement = Arrangement.spacedBy(3.dp),
            ) {
                ThemeMode.entries.forEach { mode ->
                    val on = selected == mode
                    Box(
                        modifier = Modifier
                            .weight(1f)
                            .clip(RoundedCornerShape(9.dp))
                            .background(if (on) KtGreen else Color.Transparent)
                            .clickable { onSelect(mode) }
                            .padding(vertical = 8.dp),
                        contentAlignment = Alignment.Center,
                    ) {
                        Text(
                            text = mode.label,
                            fontSize = 12.5.sp,
                            fontWeight = if (on) FontWeight.Bold else FontWeight.Medium,
                            color = if (on) Color.White else MaterialTheme.colorScheme.onSurfaceVariant,
                        )
                    }
                }
            }
        }
    }
}

@OptIn(ExperimentalMaterial3Api::class)
@Composable
private fun EditProfileBottomSheet(
    user: AuthUser,
    fallbackPhone: String,
    fallbackBio: String,
    onDismiss: () -> Unit,
    onSave: (fullName: String, shopName: String, location: String, phone: String, bio: String) -> Unit,
) {
    val sheetState = rememberModalBottomSheetState(skipPartiallyExpanded = true)
    var fullName by remember { mutableStateOf(user.fullName.ifBlank { user.name }) }
    var shopName by remember { mutableStateOf(user.shopName.ifBlank { user.name }) }
    var location by remember { mutableStateOf(user.location) }
    var phone by remember { mutableStateOf(fallbackPhone) }
    var bio by remember { mutableStateOf(fallbackBio) }

    ModalBottomSheet(
        onDismissRequest = onDismiss,
        sheetState = sheetState,
    ) {
        Column(
            modifier = Modifier
                .fillMaxWidth()
                .verticalScroll(rememberScrollState())
                .padding(horizontal = 16.dp, vertical = 6.dp),
            verticalArrangement = Arrangement.spacedBy(11.dp),
        ) {
            Text("Izmeni profil i izlog", fontSize = 19.sp, fontWeight = FontWeight.ExtraBold)
            Text(
                text = "Promene se odmah vide na tvom nalogu i javnom izlogu.",
                fontSize = 12.5.sp,
                color = MaterialTheme.colorScheme.onSurfaceVariant,
            )

            OutlinedTextField(
                value = fullName,
                onValueChange = { fullName = it },
                label = { Text("Ime i prezime") },
                singleLine = true,
                shape = RoundedCornerShape(12.dp),
                colors = OutlinedTextFieldDefaults.colors(focusedBorderColor = KtGreen, focusedLabelColor = KtGreen),
                modifier = Modifier.fillMaxWidth(),
            )
            OutlinedTextField(
                value = shopName,
                onValueChange = { shopName = it },
                label = { Text("Naziv radnje / izloga") },
                singleLine = true,
                shape = RoundedCornerShape(12.dp),
                colors = OutlinedTextFieldDefaults.colors(focusedBorderColor = KtGreen, focusedLabelColor = KtGreen),
                modifier = Modifier.fillMaxWidth(),
            )
            OutlinedTextField(
                value = location,
                onValueChange = { location = it },
                label = { Text("Grad") },
                singleLine = true,
                shape = RoundedCornerShape(12.dp),
                colors = OutlinedTextFieldDefaults.colors(focusedBorderColor = KtGreen, focusedLabelColor = KtGreen),
                modifier = Modifier.fillMaxWidth(),
            )
            OutlinedTextField(
                value = phone,
                onValueChange = { phone = it },
                label = { Text("Kontakt telefon") },
                singleLine = true,
                keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Phone),
                shape = RoundedCornerShape(12.dp),
                colors = OutlinedTextFieldDefaults.colors(focusedBorderColor = KtGreen, focusedLabelColor = KtGreen),
                modifier = Modifier.fillMaxWidth(),
            )
            OutlinedTextField(
                value = bio,
                onValueChange = { bio = it },
                label = { Text("Opis radnje / izloga") },
                minLines = 3,
                maxLines = 6,
                shape = RoundedCornerShape(12.dp),
                colors = OutlinedTextFieldDefaults.colors(focusedBorderColor = KtGreen, focusedLabelColor = KtGreen),
                modifier = Modifier.fillMaxWidth(),
            )

            Row(
                modifier = Modifier
                    .fillMaxWidth()
                    .padding(vertical = 8.dp),
                horizontalArrangement = Arrangement.spacedBy(10.dp),
            ) {
                OutlinedButton(
                    onClick = onDismiss,
                    shape = RoundedCornerShape(12.dp),
                    modifier = Modifier.weight(1f),
                ) { Text("Otkaži") }
                Button(
                    onClick = { onSave(fullName, shopName, location, phone, bio) },
                    colors = ButtonDefaults.buttonColors(containerColor = KtGreen, contentColor = Color.White),
                    shape = RoundedCornerShape(12.dp),
                    modifier = Modifier.weight(1.5f),
                ) { Text("Sačuvaj izmene", fontWeight = FontWeight.Bold) }
            }
            Spacer(Modifier.height(16.dp))
        }
    }
}

@Composable
private fun AccountSectionLabel(text: String) {
    Text(
        text = text,
        fontSize = 11.5.sp,
        fontWeight = FontWeight.ExtraBold,
        letterSpacing = 0.6.sp,
        color = MaterialTheme.colorScheme.onSurfaceVariant,
        modifier = Modifier.padding(start = 4.dp, top = 2.dp),
    )
}

@Composable
private fun ProfileBadge(text: String, bg: Color, fg: Color) {
    Surface(color = bg, shape = RoundedCornerShape(6.dp)) {
        Text(
            text = text,
            color = fg,
            fontSize = 10.5.sp,
            fontWeight = FontWeight.Bold,
            modifier = Modifier.padding(horizontal = 7.dp, vertical = 2.dp),
        )
    }
}

@Composable
private fun ProfileInfoLine(icon: ImageVector, text: String) {
    Row(
        verticalAlignment = Alignment.CenterVertically,
        horizontalArrangement = Arrangement.spacedBy(8.dp),
    ) {
        Icon(icon, contentDescription = null, tint = KtGreen, modifier = Modifier.size(15.dp))
        Text(
            text = text,
            fontSize = 13.sp,
            color = MaterialTheme.colorScheme.onSurface,
            maxLines = 1,
            overflow = TextOverflow.Ellipsis,
        )
    }
}

@Composable
private fun AccountKpiBox(
    value: String,
    label: String,
    accent: Color,
    onClick: () -> Unit,
    modifier: Modifier = Modifier,
) {
    Surface(
        onClick = onClick,
        shape = RoundedCornerShape(11.dp),
        color = MaterialTheme.colorScheme.surfaceVariant.copy(alpha = 0.5f),
        border = BorderStroke(1.dp, MaterialTheme.colorScheme.outline.copy(alpha = 0.7f)),
        modifier = modifier,
    ) {
        Column(
            modifier = Modifier.padding(vertical = 8.dp, horizontal = 4.dp),
            horizontalAlignment = Alignment.CenterHorizontally,
            verticalArrangement = Arrangement.spacedBy(2.dp),
        ) {
            Text(
                text = value,
                fontSize = 13.5.sp,
                fontWeight = FontWeight.ExtraBold,
                color = accent,
                maxLines = 1,
                overflow = TextOverflow.Ellipsis,
            )
            Text(
                text = label,
                fontSize = 10.sp,
                color = MaterialTheme.colorScheme.onSurfaceVariant,
                maxLines = 1,
            )
        }
    }
}

@Composable
private fun AccountMenuRow(
    icon: ImageVector,
    title: String,
    subtitle: String = "",
    badgeCount: Int = 0,
    external: Boolean = false,
    onClick: () -> Unit,
) {
    Row(
        modifier = Modifier
            .fillMaxWidth()
            .clickable(onClick = onClick)
            .padding(horizontal = 14.dp, vertical = 13.dp),
        verticalAlignment = Alignment.CenterVertically,
        horizontalArrangement = Arrangement.spacedBy(12.dp),
    ) {
        Box(
            modifier = Modifier
                .size(36.dp)
                .clip(RoundedCornerShape(10.dp))
                .background(MaterialTheme.colorScheme.primaryContainer),
            contentAlignment = Alignment.Center,
        ) {
            Icon(icon, contentDescription = null, tint = MaterialTheme.colorScheme.primary, modifier = Modifier.size(20.dp))
        }
        Column(modifier = Modifier.weight(1f), verticalArrangement = Arrangement.spacedBy(1.dp)) {
            Text(title, fontSize = 14.5.sp, fontWeight = FontWeight.Bold, color = MaterialTheme.colorScheme.onSurface)
            if (subtitle.isNotBlank()) {
                Text(
                    text = subtitle,
                    fontSize = 12.sp,
                    color = MaterialTheme.colorScheme.onSurfaceVariant,
                    maxLines = 1,
                    overflow = TextOverflow.Ellipsis,
                )
            }
        }
        if (badgeCount > 0) {
            Surface(color = KtRed, shape = CircleShape) {
                Text(
                    text = if (badgeCount > 99) "99+" else badgeCount.toString(),
                    color = Color.White,
                    fontSize = 11.sp,
                    fontWeight = FontWeight.Bold,
                    modifier = Modifier.padding(horizontal = 7.dp, vertical = 2.dp),
                )
            }
        }
        Icon(
            imageVector = if (external) Icons.AutoMirrored.Filled.OpenInNew else Icons.AutoMirrored.Filled.KeyboardArrowRight,
            contentDescription = null,
            tint = MaterialTheme.colorScheme.onSurfaceVariant,
            modifier = Modifier.size(if (external) 17.dp else 20.dp),
        )
    }
}

// =========================================================================
// PRO MOJI OGLASI (ZA PRODAVCE SA 100-200+ OGLASA)
// =========================================================================

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun MyAdsScreen(
    repository: KupiTelefonRepository,
    onBack: () -> Unit,
    onAdClick: (Int) -> Unit,
    onShowMessage: (String) -> Unit,
) {
    val scope = rememberCoroutineScope()
    var allItems by remember { mutableStateOf<List<AdCard>>(emptyList()) }
    var counts by remember { mutableStateOf(MyAdsCounts()) }
    var serverBrands by remember { mutableStateOf<List<String>>(emptyList()) }
    var isLoading by remember { mutableStateOf(true) }
    var isRefreshing by remember { mutableStateOf(false) }
    var error by remember { mutableStateOf<String?>(null) }

    // Brzi filteri za 100-200+ oglasa (trenutni 0ms odziv!)
    var statusFilter by remember { mutableStateOf("all") } // all, active, sold, inactive
    var searchQuery by remember { mutableStateOf("") }
    var brandFilter by remember { mutableStateOf("") }
    var typeFilter by remember { mutableStateOf("") } // "", telefon, delovi, servis
    var sortBy by remember { mutableStateOf("newest") } // newest, views_desc, views_asc, price_asc, price_desc
    var showSortMenu by remember { mutableStateOf(false) }

    var editingAd by remember { mutableStateOf<AdCard?>(null) }
    var deletingAd by remember { mutableStateOf<AdCard?>(null) }
    var isBusy by remember { mutableStateOf(false) }

    fun load(refresh: Boolean = false) {
        scope.launch {
            if (refresh) isRefreshing = true else isLoading = true
            error = null
            repository.getMyAds("all")
                .onSuccess { res ->
                    allItems = res.items
                    counts = res.counts
                    if (res.brands.isNotEmpty()) serverBrands = res.brands
                }
                .onFailure { error = repository.parseError(it) }
            isLoading = false
            isRefreshing = false
        }
    }

    LaunchedEffect(Unit) { load() }

    val availableBrands = remember(serverBrands, allItems) {
        if (serverBrands.isNotEmpty()) serverBrands
        else allItems.map { it.brand.trim() }.filter { it.isNotBlank() }.distinct().sorted()
    }

    val filteredItems = remember(allItems, statusFilter, searchQuery, brandFilter, typeFilter, sortBy) {
        val qFold = CatalogDefaults.foldLatin(searchQuery)
        val tokens = qFold.split(Regex("\\s+")).filter { it.isNotBlank() }

        val base = allItems.filter { ad ->
            val statusOk = when (statusFilter) {
                "active" -> ad.isActive && !ad.isSold
                "sold" -> ad.isSold
                "inactive" -> !ad.isActive && !ad.isSold
                else -> true
            }
            if (!statusOk) return@filter false
            if (brandFilter.isNotBlank() && !ad.brand.equals(brandFilter, ignoreCase = true) && !ad.title.contains(brandFilter, ignoreCase = true)) {
                return@filter false
            }
            if (typeFilter.isNotBlank() && !ad.type.equals(typeFilter, ignoreCase = true)) {
                return@filter false
            }
            if (tokens.isNotEmpty()) {
                val hay = CatalogDefaults.foldLatin("${ad.title} ${ad.brand} ${ad.model} ${ad.storage} ${ad.price} ${ad.location}")
                if (!tokens.all { hay.contains(it) }) return@filter false
            }
            true
        }

        when (sortBy) {
            "views_desc" -> base.sortedByDescending { it.views }
            "views_asc" -> base.sortedBy { it.views }
            "price_asc" -> base.sortedBy { myAdNumericPrice(it) ?: Long.MAX_VALUE }
            "price_desc" -> base.sortedByDescending { myAdNumericPrice(it) ?: -1L }
            else -> base
        }
    }

    // Potvrda brisanja oglasa
    deletingAd?.let { target ->
        AlertDialog(
            onDismissRequest = { if (!isBusy) deletingAd = null },
            icon = { Icon(Icons.Filled.Delete, contentDescription = null, tint = KtRed) },
            title = { Text("Obriši oglas?", fontWeight = FontWeight.Bold) },
            text = { Text("Oglas „${target.title}“ biće trajno obrisan i neće više biti vidljiv kupcima.") },
            confirmButton = {
                TextButton(
                    enabled = !isBusy,
                    colors = ButtonDefaults.textButtonColors(contentColor = KtRed),
                    onClick = {
                        scope.launch {
                            isBusy = true
                            repository.deleteMyAd(target.id)
                                .onSuccess {
                                    deletingAd = null
                                    onShowMessage("Oglas je obrisan.")
                                    load()
                                }
                                .onFailure { err ->
                                    deletingAd = null
                                    onShowMessage(repository.parseError(err))
                                }
                            isBusy = false
                        }
                    },
                ) { Text(if (isBusy) "Brisanje…" else "Obriši", fontWeight = FontWeight.Bold) }
            },
            dismissButton = {
                TextButton(enabled = !isBusy, onClick = { deletingAd = null }) { Text("Otkaži") }
            },
        )
    }

    // Kompletna izmena oglasa (slike + rotacija 360°, naslov, cena, memorija, baterija, grad, telefon, opis)
    editingAd?.let { target ->
        QuickEditAdSheet(
            ad = target,
            isSaving = isBusy,
            onShowMessage = onShowMessage,
            onDismiss = { editingAd = null },
            onSave = { title, price, priceOpen, currency, condition, storage, batteryHealth, location, contactPhone, description, photos ->
                scope.launch {
                    isBusy = true
                    repository.fullEditAd(
                        adId = target.id,
                        title = title,
                        price = price,
                        priceOpen = priceOpen,
                        currency = currency,
                        conditionState = condition,
                        storage = storage,
                        batteryHealth = batteryHealth,
                        location = location,
                        contactPhone = contactPhone,
                        description = description,
                        photos = photos,
                    ).onSuccess { msg ->
                        editingAd = null
                        onShowMessage(msg)
                        load()
                    }.onFailure { err ->
                        onShowMessage(repository.parseError(err))
                    }
                    isBusy = false
                }
            },
        )
    }

    val totalViews = remember(counts, allItems) {
        if (counts.totalViews > 0) counts.totalViews else allItems.sumOf { it.views }
    }
    val nf = remember { NumberFormat.getNumberInstance(Locale("sr", "RS")) }

    Scaffold(
        topBar = {
            Column {
                TopAppBar(
                    title = {
                        Column {
                            Text("Moji oglasi (${counts.all})", fontWeight = FontWeight.ExtraBold, fontSize = 18.sp)
                            Text(
                                text = "${counts.active} aktivnih · ${nf.format(totalViews)} ukupno pregleda",
                                fontSize = 11.sp,
                                color = MaterialTheme.colorScheme.onSurfaceVariant,
                            )
                        }
                    },
                    navigationIcon = {
                        IconButton(onClick = onBack) {
                            Icon(Icons.AutoMirrored.Filled.ArrowBack, contentDescription = "Nazad")
                        }
                    },
                    colors = TopAppBarDefaults.topAppBarColors(containerColor = MaterialTheme.colorScheme.surface),
                )
                HorizontalDivider(color = MaterialTheme.colorScheme.outline)
            }
        },
    ) { padding ->
        PullToRefreshBox(
            isRefreshing = isRefreshing,
            onRefresh = { load(refresh = true) },
            modifier = Modifier
                .fillMaxSize()
                .padding(padding)
                .background(MaterialTheme.colorScheme.background),
        ) {
            Column(modifier = Modifier.fillMaxSize()) {
                // Traka za pretragu + filteri + sortiranje (idealno za 100-200+ oglasa!)
                Surface(
                    color = MaterialTheme.colorScheme.surface,
                    shadowElevation = 1.dp,
                ) {
                    Column(
                        modifier = Modifier
                            .fillMaxWidth()
                            .padding(horizontal = 12.dp, vertical = 10.dp),
                        verticalArrangement = Arrangement.spacedBy(8.dp),
                    ) {
                        OutlinedTextField(
                            value = searchQuery,
                            onValueChange = { searchQuery = it },
                            placeholder = { Text("Pretraži moje oglase (npr. iPhone 15, Xiaomi, 650…)", fontSize = 13.5.sp) },
                            leadingIcon = { Icon(Icons.Filled.Search, contentDescription = null, tint = KtGreen) },
                            trailingIcon = {
                                if (searchQuery.isNotEmpty()) {
                                    IconButton(onClick = { searchQuery = "" }) {
                                        Icon(Icons.Filled.Close, contentDescription = "Obriši", modifier = Modifier.size(18.dp))
                                    }
                                }
                            },
                            singleLine = true,
                            shape = RoundedCornerShape(12.dp),
                            colors = OutlinedTextFieldDefaults.colors(
                                focusedBorderColor = KtGreen,
                                unfocusedBorderColor = MaterialTheme.colorScheme.outline,
                            ),
                            modifier = Modifier.fillMaxWidth(),
                        )

                        // Status tabovi
                        Row(
                            horizontalArrangement = Arrangement.spacedBy(6.dp),
                            modifier = Modifier.horizontalScroll(rememberScrollState()),
                        ) {
                            MyAdsPill("Svi (${counts.all})", statusFilter == "all") { statusFilter = "all" }
                            MyAdsPill("Aktivni (${counts.active})", statusFilter == "active") { statusFilter = "active" }
                            MyAdsPill("Prodati (${counts.sold})", statusFilter == "sold") { statusFilter = "sold" }
                            MyAdsPill("Pauzirani (${counts.inactive})", statusFilter == "inactive") { statusFilter = "inactive" }
                        }

                        // Brend filteri (kad ima bar 2 brenda)
                        AnimatedVisibility(visible = availableBrands.size >= 2) {
                            Row(
                                horizontalArrangement = Arrangement.spacedBy(6.dp),
                                modifier = Modifier.horizontalScroll(rememberScrollState()),
                            ) {
                                MyAdsSoftChip("Svi brendovi", brandFilter.isBlank()) { brandFilter = "" }
                                availableBrands.forEach { b ->
                                    MyAdsSoftChip(b, brandFilter.equals(b, ignoreCase = true)) {
                                        brandFilter = if (brandFilter.equals(b, ignoreCase = true)) "" else b
                                    }
                                }
                            }
                        }

                        // Tip + Sortiranje + brojač pronađenih
                        Row(
                            modifier = Modifier.fillMaxWidth(),
                            horizontalArrangement = Arrangement.spacedBy(8.dp),
                            verticalAlignment = Alignment.CenterVertically,
                        ) {
                            Text(
                                text = "Prikazano: ${filteredItems.size}",
                                fontSize = 12.sp,
                                fontWeight = FontWeight.Bold,
                                color = KtGreenDark,
                            )

                            Row(
                                horizontalArrangement = Arrangement.spacedBy(4.dp),
                                modifier = Modifier.weight(1f).horizontalScroll(rememberScrollState()),
                            ) {
                                listOf("" to "Sve", "telefon" to "Telefoni", "delovi" to "Delovi", "servis" to "Servis").forEach { (k, lbl) ->
                                    MyAdsSoftChip(lbl, typeFilter == k) { typeFilter = k }
                                }
                            }

                            Box {
                                val sortLbl = when (sortBy) {
                                    "views_desc" -> "Najviše pregleda"
                                    "views_asc" -> "Najmanje pregleda"
                                    "price_asc" -> "Cena ↑"
                                    "price_desc" -> "Cena ↓"
                                    else -> "Najnoviji"
                                }
                                Surface(
                                    onClick = { showSortMenu = true },
                                    shape = RoundedCornerShape(9.dp),
                                    color = MaterialTheme.colorScheme.surfaceVariant,
                                    border = BorderStroke(1.dp, MaterialTheme.colorScheme.outline),
                                ) {
                                    Text(
                                        text = "$sortLbl ▾",
                                        fontSize = 11.5.sp,
                                        fontWeight = FontWeight.Bold,
                                        modifier = Modifier.padding(horizontal = 9.dp, vertical = 6.dp),
                                    )
                                }
                                DropdownMenu(expanded = showSortMenu, onDismissRequest = { showSortMenu = false }) {
                                    listOf(
                                        "newest" to "Najnoviji",
                                        "views_desc" to "Najviše pregleda",
                                        "views_asc" to "Najmanje pregleda",
                                        "price_asc" to "Cena: najniža",
                                        "price_desc" to "Cena: najviša",
                                    ).forEach { (k, lbl) ->
                                        DropdownMenuItem(
                                            text = {
                                                Text(
                                                    lbl,
                                                    fontWeight = if (sortBy == k) FontWeight.Bold else FontWeight.Normal,
                                                    color = if (sortBy == k) KtGreen else MaterialTheme.colorScheme.onSurface,
                                                )
                                            },
                                            onClick = { showSortMenu = false; sortBy = k },
                                        )
                                    }
                                }
                            }
                        }
                    }
                }
                HorizontalDivider(color = MaterialTheme.colorScheme.outline)

                when {
                    isLoading && allItems.isEmpty() -> Box(Modifier.fillMaxSize(), contentAlignment = Alignment.Center) {
                        CircularProgressIndicator(color = KtGreen)
                    }
                    error != null && allItems.isEmpty() -> ErrorState(message = error!!, onRetry = { load() })
                    filteredItems.isEmpty() -> EmptyState(
                        title = "Nema oglasa za ovaj filter",
                        subtitle = "Poništi pretragu ili promeni status/brend filter.",
                        actionLabel = if (searchQuery.isNotBlank() || brandFilter.isNotBlank() || typeFilter.isNotBlank() || statusFilter != "all") "Prikaži sve" else null,
                        onAction = {
                            searchQuery = ""
                            brandFilter = ""
                            typeFilter = ""
                            statusFilter = "all"
                        },
                    )
                    else -> LazyColumn(
                        contentPadding = PaddingValues(12.dp),
                        verticalArrangement = Arrangement.spacedBy(12.dp),
                        modifier = Modifier.fillMaxSize(),
                    ) {
                        items(filteredItems, key = { it.id }) { ad ->
                            Card(
                                shape = RoundedCornerShape(16.dp),
                                colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
                                border = BorderStroke(1.dp, MaterialTheme.colorScheme.outline),
                                elevation = CardDefaults.cardElevation(defaultElevation = 1.dp),
                            ) {
                                Column {
                                    AdListCard(
                                        ad = ad,
                                        isFavorite = false,
                                        showSeller = false,
                                        onClick = { onAdClick(ad.id) },
                                        onToggleFavorite = {},
                                    )
                                    HorizontalDivider(color = MaterialTheme.colorScheme.outline.copy(alpha = 0.55f))

                                    // Traka sa pregledima, statusom i brzim akcijama za prodavca
                                    Column(
                                        modifier = Modifier
                                            .fillMaxWidth()
                                            .background(MaterialTheme.colorScheme.surfaceVariant.copy(alpha = 0.35f))
                                            .padding(horizontal = 10.dp, vertical = 8.dp),
                                        verticalArrangement = Arrangement.spacedBy(7.dp),
                                    ) {
                                        Row(
                                            modifier = Modifier.fillMaxWidth(),
                                            horizontalArrangement = Arrangement.SpaceBetween,
                                            verticalAlignment = Alignment.CenterVertically,
                                        ) {
                                            Row(
                                                verticalAlignment = Alignment.CenterVertically,
                                                horizontalArrangement = Arrangement.spacedBy(5.dp),
                                            ) {
                                                Icon(Icons.Filled.Visibility, contentDescription = null, tint = MaterialTheme.colorScheme.onSurfaceVariant, modifier = Modifier.size(14.dp))
                                                Text(
                                                    text = "${ad.views} pregleda",
                                                    fontSize = 12.sp,
                                                    fontWeight = FontWeight.SemiBold,
                                                    color = MaterialTheme.colorScheme.onSurfaceVariant,
                                                )
                                            }
                                            val (stBg, stFg, stTxt) = when {
                                                ad.isSold -> Triple(Color(0xFFFEE2E2), KtRed, "Prodato")
                                                ad.isActive -> Triple(KtGreenSoft, KtGreenDark, "Aktivan")
                                                else -> Triple(KtYellowSoft, KtYellowText, "Pauziran")
                                            }
                                            ProfileBadge(stTxt, stBg, stFg)
                                        }

                                        // Brze akcije (horizontalno skrolabilne da lepo stanu na svaki ekran)
                                        Row(
                                            modifier = Modifier
                                                .fillMaxWidth()
                                                .horizontalScroll(rememberScrollState()),
                                            horizontalArrangement = Arrangement.spacedBy(6.dp),
                                        ) {
                                            MyAdActionChip(
                                                icon = Icons.Filled.Edit,
                                                label = "Izmeni",
                                                tint = KtGreenDark,
                                                bg = KtGreenSoft,
                                                onClick = { editingAd = ad },
                                            )
                                            if (!ad.isSold) {
                                                MyAdActionChip(
                                                    icon = Icons.Filled.Refresh,
                                                    label = "Obnovi",
                                                    tint = KtBlueVerified,
                                                    bg = Color(0xFFE0F2FE),
                                                    onClick = {
                                                        scope.launch {
                                                            repository.renewAd(ad.id)
                                                                .onSuccess { msg -> onShowMessage(msg); load() }
                                                                .onFailure { err -> onShowMessage(repository.parseError(err)) }
                                                        }
                                                    },
                                                )
                                            }
                                            MyAdActionChip(
                                                icon = Icons.Filled.CheckCircle,
                                                label = if (ad.isSold) "Vrati" else "Prodato",
                                                tint = MaterialTheme.colorScheme.onSurface,
                                                bg = MaterialTheme.colorScheme.surface,
                                                onClick = {
                                                    scope.launch {
                                                        repository.toggleAdSold(ad.id)
                                                            .onSuccess { sold ->
                                                                onShowMessage(if (sold) "Oglas je označen kao prodato." else "Oglas je vraćen u aktivne.")
                                                                load()
                                                            }
                                                            .onFailure { onShowMessage(repository.parseError(it)) }
                                                    }
                                                },
                                            )
                                            if (!ad.isSold) {
                                                MyAdActionChip(
                                                    icon = if (ad.isActive) Icons.Filled.PauseCircleOutline else Icons.Filled.PlayCircleOutline,
                                                    label = if (ad.isActive) "Pauziraj" else "Aktiviraj",
                                                    tint = KtYellowText,
                                                    bg = KtYellowSoft,
                                                    onClick = {
                                                        scope.launch {
                                                            repository.toggleAdActive(ad.id)
                                                                .onSuccess { active ->
                                                                    onShowMessage(if (active) "Oglas je aktiviran." else "Oglas je pauziran.")
                                                                    load()
                                                                }
                                                                .onFailure { onShowMessage(repository.parseError(it)) }
                                                        }
                                                    },
                                                )
                                            }
                                            MyAdActionChip(
                                                icon = Icons.Outlined.DeleteOutline,
                                                label = "Obriši",
                                                tint = KtRed,
                                                bg = Color(0xFFFEE2E2),
                                                onClick = { deletingAd = ad },
                                            )
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }
    }
}

@OptIn(ExperimentalMaterial3Api::class)
@Composable
private fun QuickEditAdSheet(
    ad: AdCard,
    isSaving: Boolean,
    onShowMessage: (String) -> Unit,
    onDismiss: () -> Unit,
    onSave: (
        title: String,
        price: String,
        priceOpen: Boolean,
        currency: String,
        condition: String,
        storage: String,
        batteryHealth: String,
        location: String,
        contactPhone: String,
        description: String,
        photos: List<KupiTelefonRepository.EditablePhoto>,
    ) -> Unit,
) {
    val context = LocalContext.current
    val scope = rememberCoroutineScope()
    val sheetState = rememberModalBottomSheetState(skipPartiallyExpanded = true)

    var title by remember { mutableStateOf(ad.title) }
    val initialPrice = if (ad.priceRaw > 0) ad.priceRaw.toString() else ad.price.filter(Char::isDigit)
    var price by remember { mutableStateOf(initialPrice) }
    var priceOpen by remember { mutableStateOf(ad.priceOpen) }
    var currency by remember { mutableStateOf(ad.currency.ifBlank { "eur" }) }
    var condition by remember { mutableStateOf(ad.conditionState.ifBlank { "Polovno" }) }
    var storage by remember { mutableStateOf(ad.storage) }
    var batteryHealth by remember { mutableStateOf(ad.batteryHealth?.toString() ?: "") }
    var location by remember { mutableStateOf(ad.location) }
    var contactPhone by remember { mutableStateOf(ad.contactPhone) }
    var description by remember { mutableStateOf(ad.description) }

    val initialPhotos = remember(ad.id) {
        val paths = ad.images
        val urls = ad.imagesUrls
        if (paths.isNotEmpty() && urls.size == paths.size) {
            paths.mapIndexed { idx, p ->
                KupiTelefonRepository.EditablePhoto(existingPath = p, existingUrl = urls[idx])
            }
        } else if (!ad.image.isNullOrBlank()) {
            listOf(KupiTelefonRepository.EditablePhoto(existingPath = paths.firstOrNull(), existingUrl = ad.image))
        } else {
            emptyList()
        }
    }
    var photos by remember(ad.id) { mutableStateOf(initialPhotos) }
    var pendingCameraUri by remember { mutableStateOf<Uri?>(null) }
    var rotatingIndex by remember { mutableIntStateOf(-1) }
    var inspectingIndex by remember { mutableIntStateOf(-1) }

    val galleryPicker = rememberLauncherForActivityResult(
        contract = ActivityResultContracts.PickMultipleVisualMedia(8)
    ) { uris ->
        if (uris.isNotEmpty()) {
            val added = uris.map { KupiTelefonRepository.EditablePhoto(localUri = it) }
            photos = (photos + added).take(8)
        }
    }

    val cameraLauncher = rememberLauncherForActivityResult(
        contract = ActivityResultContracts.TakePicture()
    ) { success ->
        val uri = pendingCameraUri
        if (success && uri != null) {
            photos = (photos + KupiTelefonRepository.EditablePhoto(localUri = uri)).take(8)
        }
        pendingCameraUri = null
    }

    fun launchCamera() {
        runCatching {
            val dir = File(context.cacheDir, "camera").apply { mkdirs() }
            val file = File(dir, "edit_capture_${System.currentTimeMillis()}.jpg")
            val uri = FileProvider.getUriForFile(context, "${context.packageName}.fileprovider", file)
            pendingCameraUri = uri
            cameraLauncher.launch(uri)
        }.onFailure {
            onShowMessage("Nije moguće pokrenuti kameru.")
        }
    }

    fun rotatePhoto(index: Int, degrees: Float) {
        val target = photos.getOrNull(index) ?: return
        if (rotatingIndex != -1) return
        scope.launch {
            rotatingIndex = index
            val rotatedUri = when {
                target.localUri != null -> ImageCompressor.rotateImageToCache(context, target.localUri, degrees)
                !target.existingUrl.isNullOrBlank() -> ImageCompressor.downloadAndRotateToCache(context, target.existingUrl, degrees)
                else -> null
            }
            if (rotatedUri != null && index in photos.indices) {
                val updated = photos.toMutableList()
                updated[index] = KupiTelefonRepository.EditablePhoto(localUri = rotatedUri)
                photos = updated
            } else {
                onShowMessage("Rotacija slike nije uspela.")
            }
            rotatingIndex = -1
        }
    }

    ModalBottomSheet(onDismissRequest = onDismiss, sheetState = sheetState) {
        Column(
            modifier = Modifier
                .fillMaxWidth()
                .verticalScroll(rememberScrollState())
                .padding(horizontal = 16.dp, vertical = 6.dp),
            verticalArrangement = Arrangement.spacedBy(11.dp),
        ) {
            Text("Izmeni oglas", fontSize = 19.sp, fontWeight = FontWeight.ExtraBold)

            // Fotografije oglasa (dodavanje, brisanje, naslovna, rotacija 360°)
            Row(
                modifier = Modifier.fillMaxWidth(),
                horizontalArrangement = Arrangement.SpaceBetween,
                verticalAlignment = Alignment.CenterVertically,
            ) {
                Text("Fotografije (${photos.size}/8)", fontSize = 13.5.sp, fontWeight = FontWeight.Bold)
                Text("Drži i prevuci za naslovnu", fontSize = 11.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
            }
            if (photos.isNotEmpty()) {
                val density = LocalDensity.current
                val itemStepPx = remember(density) { with(density) { 94.dp.toPx() } }
                var draggingIndex by remember { mutableIntStateOf(-1) }
                var dragOffsetX by remember { mutableFloatStateOf(0f) }

                Row(
                    horizontalArrangement = Arrangement.spacedBy(8.dp),
                    modifier = Modifier.horizontalScroll(rememberScrollState(), enabled = draggingIndex == -1),
                ) {
                    photos.forEachIndexed { idx, photo ->
                        val model: Any? = photo.localUri ?: photo.existingUrl
                        val isDragging = draggingIndex == idx
                        Box(
                            modifier = Modifier
                                .size(86.dp)
                                .zIndex(if (isDragging) 2f else 0f)
                                .graphicsLayer {
                                    translationX = if (isDragging) dragOffsetX else 0f
                                    scaleX = if (isDragging) 1.07f else 1f
                                    scaleY = if (isDragging) 1.07f else 1f
                                }
                                .clip(RoundedCornerShape(12.dp))
                                .border(
                                    width = if (isDragging || idx == 0) 2.dp else 1.dp,
                                    color = if (isDragging || idx == 0) KtGreen else MaterialTheme.colorScheme.outline,
                                    shape = RoundedCornerShape(12.dp),
                                )
                                .pointerInput(photos.size, idx) {
                                    detectDragGesturesAfterLongPress(
                                        onDragStart = {
                                            draggingIndex = idx
                                            dragOffsetX = 0f
                                        },
                                        onDragEnd = {
                                            draggingIndex = -1
                                            dragOffsetX = 0f
                                        },
                                        onDragCancel = {
                                            draggingIndex = -1
                                            dragOffsetX = 0f
                                        },
                                        onDrag = { change, dragAmount ->
                                            change.consume()
                                            if (draggingIndex == -1) return@detectDragGesturesAfterLongPress
                                            dragOffsetX += dragAmount.x
                                            if (dragOffsetX > itemStepPx * 0.55f && draggingIndex < photos.lastIndex) {
                                                val from = draggingIndex
                                                val to = from + 1
                                                val list = photos.toMutableList()
                                                val moved = list.removeAt(from)
                                                list.add(to, moved)
                                                photos = list
                                                draggingIndex = to
                                                dragOffsetX -= itemStepPx
                                            } else if (dragOffsetX < -itemStepPx * 0.55f && draggingIndex > 0) {
                                                val from = draggingIndex
                                                val to = from - 1
                                                val list = photos.toMutableList()
                                                val moved = list.removeAt(from)
                                                list.add(to, moved)
                                                photos = list
                                                draggingIndex = to
                                                dragOffsetX += itemStepPx
                                            }
                                        },
                                    )
                                }
                                .clickable { inspectingIndex = idx },
                        ) {
                            AsyncImage(model = model, contentDescription = null, contentScale = ContentScale.Crop, modifier = Modifier.fillMaxSize())
                            if (rotatingIndex == idx) {
                                Box(modifier = Modifier.fillMaxSize().background(Color(0x88000000)), contentAlignment = Alignment.Center) {
                                    CircularProgressIndicator(modifier = Modifier.size(20.dp), strokeWidth = 2.dp, color = Color.White)
                                }
                            }
                            Box(
                                modifier = Modifier
                                    .align(Alignment.TopStart)
                                    .padding(4.dp)
                                    .size(22.dp)
                                    .clip(CircleShape)
                                    .background(Color(0xCC000000))
                                    .clickable { rotatePhoto(idx, 90f) },
                                contentAlignment = Alignment.Center,
                            ) {
                                Icon(Icons.Filled.RotateRight, contentDescription = "Rotiraj 90°", tint = Color.White, modifier = Modifier.size(13.dp))
                            }
                            Box(
                                modifier = Modifier
                                    .align(Alignment.TopEnd)
                                    .padding(4.dp)
                                    .size(22.dp)
                                    .clip(CircleShape)
                                    .background(Color(0xCC000000))
                                    .clickable {
                                        photos = photos.filterIndexed { i, _ -> i != idx }
                                        if (inspectingIndex == idx) inspectingIndex = -1
                                    },
                                contentAlignment = Alignment.Center,
                            ) {
                                Icon(Icons.Filled.Close, contentDescription = "Ukloni", tint = Color.White, modifier = Modifier.size(12.dp))
                            }
                            if (idx == 0) {
                                Box(
                                    modifier = Modifier.align(Alignment.BottomCenter).fillMaxWidth().background(KtGreen.copy(alpha = 0.92f)).padding(vertical = 2.dp),
                                    contentAlignment = Alignment.Center,
                                ) {
                                    Text("NASLOVNA", color = Color.White, fontSize = 8.5.sp, fontWeight = FontWeight.ExtraBold)
                                }
                            }
                        }
                    }
                }
            }
            Row(horizontalArrangement = Arrangement.spacedBy(8.dp), modifier = Modifier.fillMaxWidth()) {
                OutlinedButton(
                    onClick = { galleryPicker.launch(PickVisualMediaRequest(ActivityResultContracts.PickVisualMedia.ImageOnly)) },
                    shape = RoundedCornerShape(10.dp),
                    modifier = Modifier.weight(1f),
                ) {
                    Icon(Icons.Filled.PhotoLibrary, contentDescription = null, modifier = Modifier.size(17.dp))
                    Spacer(Modifier.width(5.dp))
                    Text("Galerija", fontSize = 12.5.sp, fontWeight = FontWeight.SemiBold)
                }
                OutlinedButton(
                    onClick = ::launchCamera,
                    shape = RoundedCornerShape(10.dp),
                    modifier = Modifier.weight(1f),
                ) {
                    Icon(Icons.Filled.AddAPhoto, contentDescription = null, modifier = Modifier.size(17.dp))
                    Spacer(Modifier.width(5.dp))
                    Text("Kamera", fontSize = 12.5.sp, fontWeight = FontWeight.SemiBold)
                }
            }

            OutlinedTextField(
                value = title,
                onValueChange = { title = it },
                label = { Text("Naslov oglasa") },
                singleLine = true,
                shape = RoundedCornerShape(12.dp),
                colors = OutlinedTextFieldDefaults.colors(focusedBorderColor = KtGreen, focusedLabelColor = KtGreen),
                modifier = Modifier.fillMaxWidth(),
            )
            Row(
                modifier = Modifier.fillMaxWidth(),
                horizontalArrangement = Arrangement.SpaceBetween,
                verticalAlignment = Alignment.CenterVertically,
            ) {
                Text("Cena po dogovoru", fontWeight = FontWeight.SemiBold)
                Switch(
                    checked = priceOpen,
                    onCheckedChange = { priceOpen = it },
                    colors = SwitchDefaults.colors(checkedTrackColor = KtGreen),
                )
            }
            AnimatedVisibility(visible = !priceOpen) {
                Row(horizontalArrangement = Arrangement.spacedBy(8.dp), verticalAlignment = Alignment.CenterVertically) {
                    OutlinedTextField(
                        value = price,
                        onValueChange = { price = it.filter(Char::isDigit).take(7) },
                        label = { Text("Cena (${if (currency == "eur") "€" else "din"})") },
                        singleLine = true,
                        keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
                        shape = RoundedCornerShape(12.dp),
                        colors = OutlinedTextFieldDefaults.colors(focusedBorderColor = KtGreen, focusedLabelColor = KtGreen),
                        modifier = Modifier.weight(1f),
                    )
                    Row(
                        modifier = Modifier
                            .clip(RoundedCornerShape(11.dp))
                            .background(MaterialTheme.colorScheme.surfaceVariant)
                            .padding(3.dp),
                    ) {
                        listOf("eur" to "EUR", "rsd" to "RSD").forEach { (k, lbl) ->
                            val on = currency == k
                            Box(
                                modifier = Modifier
                                    .clip(RoundedCornerShape(8.dp))
                                    .background(if (on) KtGreen else Color.Transparent)
                                    .clickable { currency = k }
                                    .padding(horizontal = 11.dp, vertical = 11.dp),
                            ) {
                                Text(lbl, fontSize = 12.sp, fontWeight = FontWeight.Bold, color = if (on) Color.White else MaterialTheme.colorScheme.onSurfaceVariant)
                            }
                        }
                    }
                }
            }
            Text("Memorija", fontSize = 13.sp, fontWeight = FontWeight.Bold)
            Row(
                horizontalArrangement = Arrangement.spacedBy(6.dp),
                modifier = Modifier.horizontalScroll(rememberScrollState()),
            ) {
                listOf("64GB", "128GB", "256GB", "512GB", "1TB").forEach { st ->
                    MyAdsPill(st, storage.equals(st, ignoreCase = true)) {
                        storage = if (storage.equals(st, ignoreCase = true)) "" else st
                    }
                }
            }
            Text("Stanje", fontSize = 13.sp, fontWeight = FontWeight.Bold)
            Row(
                horizontalArrangement = Arrangement.spacedBy(6.dp),
                modifier = Modifier.horizontalScroll(rememberScrollState()),
            ) {
                listOf("Novo", "Kao novo", "Polovno", "Oštećeno/Za delove").forEach { c ->
                    MyAdsPill(c, condition == c) { condition = c }
                }
            }
            Row(horizontalArrangement = Arrangement.spacedBy(8.dp), modifier = Modifier.fillMaxWidth()) {
                OutlinedTextField(
                    value = batteryHealth,
                    onValueChange = { batteryHealth = it.filter(Char::isDigit).take(3) },
                    label = { Text("Baterija (BH %)") },
                    singleLine = true,
                    keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
                    shape = RoundedCornerShape(12.dp),
                    colors = OutlinedTextFieldDefaults.colors(focusedBorderColor = KtGreen, focusedLabelColor = KtGreen),
                    modifier = Modifier.weight(1f),
                )
                OutlinedTextField(
                    value = location,
                    onValueChange = { location = it },
                    label = { Text("Grad") },
                    singleLine = true,
                    shape = RoundedCornerShape(12.dp),
                    colors = OutlinedTextFieldDefaults.colors(focusedBorderColor = KtGreen, focusedLabelColor = KtGreen),
                    modifier = Modifier.weight(1.4f),
                )
            }
            OutlinedTextField(
                value = contactPhone,
                onValueChange = { contactPhone = it },
                label = { Text("Kontakt telefon") },
                singleLine = true,
                keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Phone),
                shape = RoundedCornerShape(12.dp),
                colors = OutlinedTextFieldDefaults.colors(focusedBorderColor = KtGreen, focusedLabelColor = KtGreen),
                modifier = Modifier.fillMaxWidth(),
            )
            OutlinedTextField(
                value = description,
                onValueChange = { description = it },
                label = { Text("Opis oglasa") },
                minLines = 3,
                maxLines = 6,
                shape = RoundedCornerShape(12.dp),
                colors = OutlinedTextFieldDefaults.colors(focusedBorderColor = KtGreen, focusedLabelColor = KtGreen),
                modifier = Modifier.fillMaxWidth(),
            )
            Row(
                modifier = Modifier.fillMaxWidth().padding(vertical = 8.dp),
                horizontalArrangement = Arrangement.spacedBy(10.dp),
            ) {
                OutlinedButton(onClick = onDismiss, enabled = !isSaving, shape = RoundedCornerShape(12.dp), modifier = Modifier.weight(1f)) {
                    Text("Otkaži")
                }
                Button(
                    onClick = {
                        onSave(title, price, priceOpen, currency, condition, storage, batteryHealth, location, contactPhone, description, photos)
                    },
                    enabled = !isSaving,
                    colors = ButtonDefaults.buttonColors(containerColor = KtGreen, contentColor = Color.White),
                    shape = RoundedCornerShape(12.dp),
                    modifier = Modifier.weight(1.5f),
                ) {
                    if (isSaving) {
                        CircularProgressIndicator(modifier = Modifier.size(18.dp), strokeWidth = 2.dp, color = Color.White)
                        Spacer(Modifier.width(8.dp))
                    }
                    Text("Sačuvaj promene", fontWeight = FontWeight.Bold)
                }
            }
            Spacer(Modifier.height(16.dp))
        }
    }

    val idx = inspectingIndex
    if (idx in photos.indices) {
        val photo = photos[idx]
        Dialog(
            onDismissRequest = { inspectingIndex = -1 },
            properties = DialogProperties(usePlatformDefaultWidth = false),
        ) {
            Surface(color = Color(0xFF0A0D10), modifier = Modifier.fillMaxSize()) {
                Column(
                    modifier = Modifier.fillMaxSize().padding(14.dp),
                    verticalArrangement = Arrangement.SpaceBetween,
                ) {
                    Row(
                        modifier = Modifier.fillMaxWidth(),
                        horizontalArrangement = Arrangement.SpaceBetween,
                        verticalAlignment = Alignment.CenterVertically,
                    ) {
                        Text("Fotografija ${idx + 1} / ${photos.size}", color = Color.White, fontWeight = FontWeight.Bold, fontSize = 15.sp)
                        IconButton(onClick = { inspectingIndex = -1 }) {
                            Icon(Icons.Filled.Close, contentDescription = "Zatvori", tint = Color.White)
                        }
                    }
                    Box(modifier = Modifier.weight(1f).fillMaxWidth().padding(vertical = 8.dp), contentAlignment = Alignment.Center) {
                        AsyncImage(
                            model = photo.localUri ?: photo.existingUrl,
                            contentDescription = null,
                            contentScale = ContentScale.Fit,
                            modifier = Modifier.fillMaxSize(),
                        )
                        if (rotatingIndex == idx) {
                            CircularProgressIndicator(color = KtGreen, strokeWidth = 3.dp)
                        }
                    }
                    Column(verticalArrangement = Arrangement.spacedBy(10.dp)) {
                        Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                            OutlinedButton(
                                onClick = { rotatePhoto(idx, -90f) },
                                enabled = rotatingIndex == -1,
                                border = BorderStroke(1.dp, Color(0x44FFFFFF)),
                                colors = ButtonDefaults.outlinedButtonColors(contentColor = Color.White),
                                modifier = Modifier.weight(1f),
                            ) {
                                Icon(Icons.Filled.RotateLeft, contentDescription = null, modifier = Modifier.size(18.dp))
                                Spacer(Modifier.width(4.dp))
                                Text("-90°", fontWeight = FontWeight.Bold)
                            }
                            OutlinedButton(
                                onClick = { rotatePhoto(idx, 90f) },
                                enabled = rotatingIndex == -1,
                                border = BorderStroke(1.dp, Color(0x44FFFFFF)),
                                colors = ButtonDefaults.outlinedButtonColors(contentColor = Color.White),
                                modifier = Modifier.weight(1f),
                            ) {
                                Icon(Icons.Filled.RotateRight, contentDescription = null, modifier = Modifier.size(18.dp))
                                Spacer(Modifier.width(4.dp))
                                Text("+90°", fontWeight = FontWeight.Bold)
                            }
                            OutlinedButton(
                                onClick = { rotatePhoto(idx, 180f) },
                                enabled = rotatingIndex == -1,
                                border = BorderStroke(1.dp, Color(0x44FFFFFF)),
                                colors = ButtonDefaults.outlinedButtonColors(contentColor = Color.White),
                                modifier = Modifier.weight(1f),
                            ) {
                                Icon(Icons.Filled.Refresh, contentDescription = null, modifier = Modifier.size(18.dp))
                                Spacer(Modifier.width(4.dp))
                                Text("180°", fontWeight = FontWeight.Bold)
                            }
                        }
                        Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                            if (idx > 0) {
                                OutlinedButton(
                                    onClick = {
                                        val list = photos.toMutableList()
                                        val picked = list.removeAt(idx)
                                        list.add(0, picked)
                                        photos = list
                                        inspectingIndex = 0
                                        onShowMessage("Slika je postavljena kao naslovna.")
                                    },
                                    border = BorderStroke(1.dp, KtGreen),
                                    colors = ButtonDefaults.outlinedButtonColors(contentColor = Color(0xFF34D399)),
                                    modifier = Modifier.weight(1f),
                                ) {
                                    Icon(Icons.Filled.Star, contentDescription = null, modifier = Modifier.size(17.dp))
                                    Spacer(Modifier.width(4.dp))
                                    Text("Naslovna", fontWeight = FontWeight.Bold)
                                }
                            }
                            OutlinedButton(
                                onClick = {
                                    photos = photos.filterIndexed { i, _ -> i != idx }
                                    inspectingIndex = -1
                                },
                                border = BorderStroke(1.dp, Color(0xFFEF4444)),
                                colors = ButtonDefaults.outlinedButtonColors(contentColor = Color(0xFFFCA5A5)),
                                modifier = Modifier.weight(1f),
                            ) {
                                Icon(Icons.Filled.Delete, contentDescription = null, modifier = Modifier.size(17.dp))
                                Spacer(Modifier.width(4.dp))
                                Text("Ukloni", fontWeight = FontWeight.Bold)
                            }
                            Button(
                                onClick = { inspectingIndex = -1 },
                                colors = ButtonDefaults.buttonColors(containerColor = KtGreen, contentColor = Color.White),
                                modifier = Modifier.weight(1f),
                            ) {
                                Text("Gotovo", fontWeight = FontWeight.Bold)
                            }
                        }
                    }
                }
            }
        }
    }
}

@Composable
private fun MyAdsPill(label: String, selected: Boolean, onClick: () -> Unit) {
    Surface(
        shape = RoundedCornerShape(99.dp),
        color = if (selected) KtGreen else MaterialTheme.colorScheme.surface,
        border = BorderStroke(1.dp, if (selected) KtGreen else MaterialTheme.colorScheme.outline),
        modifier = Modifier.clickable(onClick = onClick),
    ) {
        Text(
            text = label,
            fontSize = 12.sp,
            fontWeight = if (selected) FontWeight.Bold else FontWeight.Medium,
            color = if (selected) Color.White else MaterialTheme.colorScheme.onSurface,
            modifier = Modifier.padding(horizontal = 12.dp, vertical = 7.dp),
        )
    }
}

@Composable
private fun MyAdsSoftChip(label: String, selected: Boolean, onClick: () -> Unit) {
    Surface(
        shape = RoundedCornerShape(8.dp),
        color = if (selected) KtGreenSoft else MaterialTheme.colorScheme.surface,
        border = BorderStroke(1.dp, if (selected) KtGreen else MaterialTheme.colorScheme.outline),
        modifier = Modifier.clickable(onClick = onClick),
    ) {
        Text(
            text = label,
            fontSize = 11.5.sp,
            fontWeight = if (selected) FontWeight.Bold else FontWeight.Medium,
            color = if (selected) KtGreenDark else MaterialTheme.colorScheme.onSurfaceVariant,
            modifier = Modifier.padding(horizontal = 9.dp, vertical = 5.dp),
        )
    }
}

@Composable
private fun MyAdActionChip(
    icon: ImageVector,
    label: String,
    tint: Color,
    bg: Color,
    onClick: () -> Unit,
) {
    Surface(
        onClick = onClick,
        shape = RoundedCornerShape(9.dp),
        color = bg,
        border = BorderStroke(1.dp, tint.copy(alpha = 0.25f)),
    ) {
        Row(
            modifier = Modifier.padding(horizontal = 10.dp, vertical = 7.dp),
            verticalAlignment = Alignment.CenterVertically,
            horizontalArrangement = Arrangement.spacedBy(4.dp),
        ) {
            Icon(icon, contentDescription = null, tint = tint, modifier = Modifier.size(14.dp))
            Text(label, fontSize = 12.sp, fontWeight = FontWeight.Bold, color = tint)
        }
    }
}

private fun myAdNumericPrice(ad: AdCard): Long? {
    if (ad.priceRaw > 0) return ad.priceRaw.toLong()
    val digits = ad.price.filter(Char::isDigit)
    return digits.toLongOrNull()
}

@OptIn(ExperimentalMaterial3Api::class, ExperimentalLayoutApi::class)
@Composable
fun NotificationsScreen(
    repository: KupiTelefonRepository,
    onBack: () -> Unit,
    onShowMessage: (String) -> Unit,
) {
    val scope = rememberCoroutineScope()
    var items by remember { mutableStateOf<List<AppNotification>>(emptyList()) }
    var availableBrands by remember { mutableStateOf<List<String>>(listOf("Apple", "Samsung", "Xiaomi", "Google", "Honor", "Huawei")) }
    var newAdAlertsEnabled by remember { mutableStateOf(false) }
    var priceDropAlertsEnabled by remember { mutableStateOf(true) }
    var alertBrands by remember { mutableStateOf<Set<String>>(emptySet()) }
    var alertCity by remember { mutableStateOf("") }
    var prefsExpanded by remember { mutableStateOf(true) }
    var isSavingPrefs by remember { mutableStateOf(false) }
    var isLoading by remember { mutableStateOf(true) }
    var error by remember { mutableStateOf<String?>(null) }

    fun load() {
        scope.launch {
            isLoading = true
            error = null
            repository.getNotificationsPage()
                .onSuccess { res ->
                    items = res.items
                    if (res.availableBrands.isNotEmpty()) {
                        availableBrands = res.availableBrands
                    }
                    res.prefs?.let { p ->
                        newAdAlertsEnabled = p.newAdAlertsEnabled
                        priceDropAlertsEnabled = p.priceDropAlertsEnabled
                        alertBrands = p.alertBrands.toSet()
                        alertCity = p.alertCity
                    }
                }
                .onFailure { error = repository.parseError(it) }
            isLoading = false
        }
    }

    LaunchedEffect(Unit) { load() }

    Scaffold(
        topBar = {
            TopAppBar(
                title = { Text("Obaveštenja", fontWeight = FontWeight.Bold) },
                navigationIcon = {
                    IconButton(onClick = onBack) {
                        Icon(Icons.AutoMirrored.Filled.ArrowBack, contentDescription = "Nazad")
                    }
                },
                actions = {
                    if (items.any { !it.isRead }) {
                        TextButton(onClick = {
                            scope.launch {
                                repository.markAllNotificationsRead()
                                    .onSuccess {
                                        items = items.map { it.copy(isRead = true) }
                                        onShowMessage("Sva obaveštenja su označena kao pročitana.")
                                    }
                            }
                        }) {
                            Text("Pročitaj sve")
                        }
                    }
                },
            )
        },
    ) { padding ->
        when {
            isLoading -> Box(Modifier.fillMaxSize().padding(padding), contentAlignment = Alignment.Center) { CircularProgressIndicator(color = KtGreen) }
            error != null -> ErrorState(message = error!!, onRetry = ::load, modifier = Modifier.padding(padding))
            else -> LazyColumn(
                contentPadding = PaddingValues(12.dp),
                verticalArrangement = Arrangement.spacedBy(10.dp),
                modifier = Modifier
                    .fillMaxSize()
                    .padding(padding)
                    .background(MaterialTheme.colorScheme.background),
            ) {
                item(key = "notif_prefs") {
                    Card(
                        shape = RoundedCornerShape(14.dp),
                        colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
                        border = BorderStroke(1.dp, MaterialTheme.colorScheme.outline),
                        modifier = Modifier.fillMaxWidth(),
                    ) {
                        Column(
                            modifier = Modifier.padding(14.dp),
                            verticalArrangement = Arrangement.spacedBy(10.dp),
                        ) {
                            Row(
                                modifier = Modifier
                                    .fillMaxWidth()
                                    .clickable { prefsExpanded = !prefsExpanded },
                                horizontalArrangement = Arrangement.SpaceBetween,
                                verticalAlignment = Alignment.CenterVertically,
                            ) {
                                Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                                    Icon(Icons.Filled.Notifications, contentDescription = null, tint = KtGreen, modifier = Modifier.size(19.dp))
                                    Text("Podešavanja obaveštenja", fontWeight = FontWeight.ExtraBold, fontSize = 14.5.sp)
                                }
                                Text(
                                    text = if (prefsExpanded) "Sakrij" else "Izmeni",
                                    fontSize = 12.sp,
                                    fontWeight = FontWeight.Bold,
                                    color = KtGreen,
                                )
                            }

                            AnimatedVisibility(visible = prefsExpanded) {
                                Column(verticalArrangement = Arrangement.spacedBy(10.dp)) {
                                    Row(
                                        modifier = Modifier.fillMaxWidth(),
                                        horizontalArrangement = Arrangement.SpaceBetween,
                                        verticalAlignment = Alignment.CenterVertically,
                                    ) {
                                        Column(modifier = Modifier.weight(1f).padding(end = 8.dp)) {
                                            Text("Javi mi za nove oglase", fontWeight = FontWeight.Bold, fontSize = 13.5.sp)
                                            Text(
                                                "Dobijaj obaveštenje čim neko postavi novi oglas na sajtu",
                                                fontSize = 11.5.sp,
                                                color = MaterialTheme.colorScheme.onSurfaceVariant,
                                            )
                                        }
                                        Switch(
                                            checked = newAdAlertsEnabled,
                                            onCheckedChange = { newAdAlertsEnabled = it },
                                            colors = SwitchDefaults.colors(checkedTrackColor = KtGreen),
                                        )
                                    }

                                    AnimatedVisibility(visible = newAdAlertsEnabled) {
                                        Column(verticalArrangement = Arrangement.spacedBy(8.dp)) {
                                            Text(
                                                "Filter brendova (prazno = svi brendovi):",
                                                fontSize = 12.sp,
                                                fontWeight = FontWeight.SemiBold,
                                                color = MaterialTheme.colorScheme.onSurfaceVariant,
                                            )
                                            FlowRow(
                                                horizontalArrangement = Arrangement.spacedBy(6.dp),
                                                verticalArrangement = Arrangement.spacedBy(6.dp),
                                            ) {
                                                availableBrands.take(10).forEach { b ->
                                                    val on = b in alertBrands
                                                    MyAdsPill(b, on) {
                                                        alertBrands = if (on) alertBrands - b else alertBrands + b
                                                    }
                                                }
                                            }
                                            OutlinedTextField(
                                                value = alertCity,
                                                onValueChange = { alertCity = it },
                                                label = { Text("Samo grad (opciono, npr. Beograd)") },
                                                singleLine = true,
                                                shape = RoundedCornerShape(10.dp),
                                                colors = OutlinedTextFieldDefaults.colors(focusedBorderColor = KtGreen, focusedLabelColor = KtGreen),
                                                modifier = Modifier.fillMaxWidth(),
                                            )
                                        }
                                    }

                                    HorizontalDivider(color = MaterialTheme.colorScheme.outline.copy(alpha = 0.5f))

                                    Row(
                                        modifier = Modifier.fillMaxWidth(),
                                        horizontalArrangement = Arrangement.SpaceBetween,
                                        verticalAlignment = Alignment.CenterVertically,
                                    ) {
                                        Column(modifier = Modifier.weight(1f).padding(end = 8.dp)) {
                                            Text("Pad cene na Omiljenim (❤️)", fontWeight = FontWeight.Bold, fontSize = 13.5.sp)
                                            Text(
                                                "Obavesti me kad prodavac snizi cenu oglasa koji pratim",
                                                fontSize = 11.5.sp,
                                                color = MaterialTheme.colorScheme.onSurfaceVariant,
                                            )
                                        }
                                        Switch(
                                            checked = priceDropAlertsEnabled,
                                            onCheckedChange = { priceDropAlertsEnabled = it },
                                            colors = SwitchDefaults.colors(checkedTrackColor = KtGreen),
                                        )
                                    }

                                    Button(
                                        onClick = {
                                            scope.launch {
                                                isSavingPrefs = true
                                                repository.saveNotificationPrefs(
                                                    newAdAlertsEnabled = newAdAlertsEnabled,
                                                    priceDropAlertsEnabled = priceDropAlertsEnabled,
                                                    alertBrands = alertBrands.toList(),
                                                    alertCity = alertCity,
                                                ).onSuccess {
                                                    onShowMessage("Podešavanja obaveštenja su sačuvana.")
                                                }.onFailure {
                                                    onShowMessage(repository.parseError(it))
                                                }
                                                isSavingPrefs = false
                                            }
                                        },
                                        enabled = !isSavingPrefs,
                                        colors = ButtonDefaults.buttonColors(containerColor = KtGreen, contentColor = Color.White),
                                        shape = RoundedCornerShape(10.dp),
                                        modifier = Modifier.fillMaxWidth(),
                                    ) {
                                        if (isSavingPrefs) {
                                            CircularProgressIndicator(modifier = Modifier.size(16.dp), strokeWidth = 2.dp, color = Color.White)
                                            Spacer(Modifier.width(8.dp))
                                        }
                                        Text("Sačuvaj podešavanja", fontWeight = FontWeight.Bold)
                                    }
                                }
                            }
                        }
                    }
                }

                if (items.isEmpty()) {
                    item(key = "notif_empty") {
                        EmptyState(
                            title = "Nema obaveštenja",
                            subtitle = "Kada stignu nova obaveštenja za tvoj nalog, nove oglase ili pad cene, pojaviće se ovde.",
                            icon = Icons.Outlined.NotificationsNone,
                            modifier = Modifier.fillMaxWidth().padding(vertical = 24.dp),
                        )
                    }
                } else {
                    items(items, key = { it.id }) { n ->
                        Card(
                            shape = RoundedCornerShape(12.dp),
                            colors = CardDefaults.cardColors(
                                containerColor = if (!n.isRead) KtGreenSoft.copy(alpha = 0.45f) else MaterialTheme.colorScheme.surface
                            ),
                            border = BorderStroke(1.dp, MaterialTheme.colorScheme.outline),
                            modifier = Modifier.fillMaxWidth(),
                        ) {
                            Column(
                                modifier = Modifier.padding(12.dp),
                                verticalArrangement = Arrangement.spacedBy(4.dp),
                            ) {
                                Row(
                                    modifier = Modifier.fillMaxWidth(),
                                    horizontalArrangement = Arrangement.SpaceBetween,
                                ) {
                                    Text(n.title.ifBlank { "Obaveštenje" }, fontWeight = FontWeight.Bold, fontSize = 14.sp, modifier = Modifier.weight(1f))
                                    Text(n.relative, fontSize = 11.5.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                                }
                                if (n.body.isNotBlank()) {
                                    Text(n.body, fontSize = 13.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                                }
                            }
                        }
                    }
                }
            }
        }
    }
}
