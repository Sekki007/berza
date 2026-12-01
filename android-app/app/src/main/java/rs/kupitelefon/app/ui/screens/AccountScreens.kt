package rs.kupitelefon.app.ui.screens

import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.clickable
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
import androidx.compose.material.icons.automirrored.filled.KeyboardArrowRight
import androidx.compose.material.icons.filled.AccountBalanceWallet
import androidx.compose.material.icons.filled.Calculate
import androidx.compose.material.icons.filled.Call
import androidx.compose.material.icons.filled.CheckCircle
import androidx.compose.material.icons.filled.Edit
import androidx.compose.material.icons.filled.Email
import androidx.compose.material.icons.filled.Favorite
import androidx.compose.material.icons.filled.HelpOutline
import androidx.compose.material.icons.filled.Inventory2
import androidx.compose.material.icons.filled.LocationOn
import androidx.compose.material.icons.filled.Notifications
import androidx.compose.material.icons.filled.OpenInNew
import androidx.compose.material.icons.filled.Person
import androidx.compose.material.icons.filled.QrCodeScanner
import androidx.compose.material.icons.filled.Share
import androidx.compose.material.icons.filled.Star
import androidx.compose.material.icons.filled.Storefront
import androidx.compose.material.icons.filled.Verified
import androidx.compose.material.icons.outlined.NotificationsNone
import androidx.compose.material3.Button
import androidx.compose.material3.ButtonDefaults
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.FilterChip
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
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import coil.compose.AsyncImage
import kotlinx.coroutines.launch
import rs.kupitelefon.app.BuildConfig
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
    onOpenMyShop: (String, Int) -> Unit,
    onShowMessage: (String) -> Unit,
) {
    val context = LocalContext.current
    val scope = rememberCoroutineScope()
    val user by repository.currentUser.collectAsState()
    val unreadNotifs by repository.unreadNotifications.collectAsState()
    val unreadMessages by repository.unreadMessages.collectAsState()
    val favoriteIds by repository.favoriteIds.collectAsState()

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
                            external = true,
                            onClick = { ExternalActions.openUrl(context, "https://kupitelefon.rs/procena") },
                        )
                        HorizontalDivider(color = MaterialTheme.colorScheme.outline.copy(alpha = 0.5f))
                        AccountMenuRow(
                            icon = Icons.Filled.QrCodeScanner,
                            title = "Provera IMEI broja",
                            subtitle = "Besplatna IMEI provera telefona",
                            external = true,
                            onClick = { ExternalActions.openUrl(context, "https://kupitelefon.rs/provera-imei") },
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
                // =================================================================
                // 1. HERO PROFIL KARTICA SA PODACIMA I STATISTIKOM
                // =================================================================
                Card(
                    shape = RoundedCornerShape(18.dp),
                    colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
                    border = BorderStroke(1.dp, MaterialTheme.colorScheme.outline),
                    elevation = CardDefaults.cardElevation(defaultElevation = 1.5.dp),
                    modifier = Modifier.fillMaxWidth(),
                ) {
                    Column {
                        // Gornja zelena traka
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

                            // Podaci profila (telefon, email, grad)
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
                                        if (effectivePhone.isNotBlank()) {
                                            ProfileInfoLine(icon = Icons.Filled.Call, text = effectivePhone)
                                        }
                                        if (u.email.isNotBlank()) {
                                            ProfileInfoLine(icon = Icons.Filled.Email, text = u.email)
                                        }
                                        if (u.location.isNotBlank()) {
                                            ProfileInfoLine(icon = Icons.Filled.LocationOn, text = u.location)
                                        }
                                    }
                                }
                            }

                            // 4-kolonska statistika uživo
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
                                    onClick = { ExternalActions.openUrl(context, "https://kupitelefon.rs/nalog.php?tab=krediti") },
                                    modifier = Modifier.weight(1f),
                                )
                            }
                        }
                    }
                }

                // =================================================================
                // 2. KREDITI & BRZA AKCIJA ZA TOP ISTICANJE
                // =================================================================
                Surface(
                    shape = RoundedCornerShape(16.dp),
                    color = KtYellowSoft,
                    border = BorderStroke(1.dp, KtYellow.copy(alpha = 0.6f)),
                    modifier = Modifier
                        .fillMaxWidth()
                        .clickable { ExternalActions.openUrl(context, "https://kupitelefon.rs/nalog.php?tab=krediti") },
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
                            Text("Krediti i TOP isticanje", fontWeight = FontWeight.ExtraBold, fontSize = 14.5.sp, color = KtYellowText)
                            Text(
                                text = "Stanje: $creditsText · Dopuni kredit ili istakni oglase",
                                fontSize = 12.sp,
                                color = KtYellowText.copy(alpha = 0.85f),
                            )
                        }
                        Icon(Icons.Filled.OpenInNew, contentDescription = null, tint = KtYellowText, modifier = Modifier.size(18.dp))
                    }
                }

                // =================================================================
                // 3. SEKCIJA: MOJA PRODAJA I IZLOG
                // =================================================================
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
                            subtitle = "$activeAdsCount aktivnih · $soldAdsCount prodatih",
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

                // =================================================================
                // 4. SEKCIJA: AKTIVNOST I KOMUNIKACIJA
                // =================================================================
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

                // =================================================================
                // 5. SEKCIJA: ALATI I PODEŠAVANJA
                // =================================================================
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
                            subtitle = "Izračunaj realnu tržišnu vrednost modela",
                            external = true,
                            onClick = { ExternalActions.openUrl(context, "https://kupitelefon.rs/procena") },
                        )
                        HorizontalDivider(color = MaterialTheme.colorScheme.outline.copy(alpha = 0.5f))
                        AccountMenuRow(
                            icon = Icons.Filled.QrCodeScanner,
                            title = "Provera IMEI broja",
                            subtitle = "Proveri model, status i garanciju uređaja",
                            external = true,
                            onClick = { ExternalActions.openUrl(context, "https://kupitelefon.rs/provera-imei") },
                        )
                        HorizontalDivider(color = MaterialTheme.colorScheme.outline.copy(alpha = 0.5f))
                        AccountMenuRow(
                            icon = Icons.Filled.Star,
                            title = "Kategorije izloga, logo i PIB verifikacija",
                            subtitle = "Napredna podešavanja naloga na sajtu",
                            external = true,
                            onClick = { ExternalActions.openUrl(context, "https://kupitelefon.rs/nalog.php?tab=profil") },
                        )
                        HorizontalDivider(color = MaterialTheme.colorScheme.outline.copy(alpha = 0.5f))
                        AccountMenuRow(
                            icon = Icons.Filled.HelpOutline,
                            title = "Pomoć i podrška",
                            subtitle = "Kontaktiraj KupiTelefon tim",
                            external = true,
                            onClick = { ExternalActions.openUrl(context, "https://kupitelefon.rs/kontakt") },
                        )
                    }
                }

                // Odjava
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

                Text(
                    text = "KupiTelefon Android v${BuildConfig.VERSION_NAME}",
                    fontSize = 12.sp,
                    color = MaterialTheme.colorScheme.onSurfaceVariant,
                    modifier = Modifier.align(Alignment.CenterHorizontally),
                )
                Spacer(Modifier.height(8.dp))
            }
        }

        // Native Modal za izmenu profila i podataka izloga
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
                ) {
                    Text("Otkaži")
                }
                Button(
                    onClick = { onSave(fullName, shopName, location, phone, bio) },
                    colors = ButtonDefaults.buttonColors(containerColor = KtGreen, contentColor = Color.White),
                    shape = RoundedCornerShape(12.dp),
                    modifier = Modifier.weight(1.5f),
                ) {
                    Text("Sačuvaj izmene", fontWeight = FontWeight.Bold)
                }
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
                .background(KtGreenSoft),
            contentAlignment = Alignment.Center,
        ) {
            Icon(icon, contentDescription = null, tint = KtGreen, modifier = Modifier.size(20.dp))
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
            imageVector = if (external) Icons.Filled.OpenInNew else Icons.AutoMirrored.Filled.KeyboardArrowRight,
            contentDescription = null,
            tint = MaterialTheme.colorScheme.onSurfaceVariant,
            modifier = Modifier.size(if (external) 17.dp else 20.dp),
        )
    }
}

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun MyAdsScreen(
    repository: KupiTelefonRepository,
    onBack: () -> Unit,
    onAdClick: (Int) -> Unit,
    onShowMessage: (String) -> Unit,
) {
    val scope = rememberCoroutineScope()
    var filter by remember { mutableStateOf("all") }
    var items by remember { mutableStateOf<List<AdCard>>(emptyList()) }
    var counts by remember { mutableStateOf(MyAdsCounts()) }
    var isLoading by remember { mutableStateOf(true) }
    var error by remember { mutableStateOf<String?>(null) }

    fun load() {
        scope.launch {
            isLoading = true
            error = null
            repository.getMyAds(filter)
                .onSuccess { res ->
                    items = res.items
                    counts = res.counts
                }
                .onFailure { error = repository.parseError(it) }
            isLoading = false
        }
    }

    LaunchedEffect(filter) { load() }

    Scaffold(
        topBar = {
            TopAppBar(
                title = { Text("Moji oglasi", fontWeight = FontWeight.Bold) },
                navigationIcon = {
                    IconButton(onClick = onBack) {
                        Icon(Icons.AutoMirrored.Filled.ArrowBack, contentDescription = "Nazad")
                    }
                },
            )
        },
    ) { padding ->
        Column(
            modifier = Modifier
                .fillMaxSize()
                .padding(padding)
                .background(MaterialTheme.colorScheme.background),
        ) {
            Row(
                horizontalArrangement = Arrangement.spacedBy(8.dp),
                modifier = Modifier
                    .fillMaxWidth()
                    .horizontalScroll(rememberScrollState())
                    .padding(horizontal = 12.dp, vertical = 8.dp),
            ) {
                FilterChip(selected = filter == "all", onClick = { filter = "all" }, label = { Text("Svi (${counts.all})") })
                FilterChip(selected = filter == "active", onClick = { filter = "active" }, label = { Text("Aktivni (${counts.active})") })
                FilterChip(selected = filter == "sold", onClick = { filter = "sold" }, label = { Text("Prodati (${counts.sold})") })
                FilterChip(selected = filter == "inactive", onClick = { filter = "inactive" }, label = { Text("Neaktivni (${counts.inactive})") })
            }

            when {
                isLoading -> Box(Modifier.fillMaxSize(), contentAlignment = Alignment.Center) { CircularProgressIndicator(color = KtGreen) }
                error != null -> ErrorState(message = error!!, onRetry = ::load)
                items.isEmpty() -> EmptyState(title = "Nema oglasa", subtitle = "U ovoj kategoriji trenutno nemaš oglasa.")
                else -> LazyColumn(
                    contentPadding = PaddingValues(12.dp),
                    verticalArrangement = Arrangement.spacedBy(10.dp),
                ) {
                    items(items, key = { it.id }) { ad ->
                        Column(verticalArrangement = Arrangement.spacedBy(4.dp)) {
                            AdListCard(
                                ad = ad,
                                isFavorite = false,
                                showSeller = false,
                                onClick = { onAdClick(ad.id) },
                                onToggleFavorite = {},
                            )
                            OutlinedButton(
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
                                modifier = Modifier.fillMaxWidth(),
                                shape = RoundedCornerShape(10.dp),
                            ) {
                                Icon(Icons.Filled.CheckCircle, contentDescription = null, modifier = Modifier.size(16.dp))
                                Spacer(Modifier.width(6.dp))
                                Text(if (ad.isSold) "Vrati u aktivne" else "Označi kao prodato", fontWeight = FontWeight.Bold)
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
fun NotificationsScreen(
    repository: KupiTelefonRepository,
    onBack: () -> Unit,
    onShowMessage: (String) -> Unit,
) {
    val scope = rememberCoroutineScope()
    var items by remember { mutableStateOf<List<AppNotification>>(emptyList()) }
    var isLoading by remember { mutableStateOf(true) }
    var error by remember { mutableStateOf<String?>(null) }

    fun load() {
        scope.launch {
            isLoading = true
            error = null
            repository.getNotifications()
                .onSuccess { items = it }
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
            items.isEmpty() -> EmptyState(
                title = "Nema obaveštenja",
                subtitle = "Kada stignu nova obaveštenja za tvoj nalog ili pretrage, pojaviće se ovde.",
                icon = Icons.Outlined.NotificationsNone,
                modifier = Modifier.padding(padding),
            )
            else -> LazyColumn(
                contentPadding = PaddingValues(12.dp),
                verticalArrangement = Arrangement.spacedBy(8.dp),
                modifier = Modifier
                    .fillMaxSize()
                    .padding(padding)
                    .background(MaterialTheme.colorScheme.background),
            ) {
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
