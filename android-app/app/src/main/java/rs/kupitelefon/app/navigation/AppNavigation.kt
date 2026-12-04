package rs.kupitelefon.app.navigation

import android.net.Uri
import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.navigationBarsPadding
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.Chat
import androidx.compose.material.icons.automirrored.outlined.Chat
import androidx.compose.material.icons.filled.AddCircle
import androidx.compose.material.icons.filled.Favorite
import androidx.compose.material.icons.filled.Home
import androidx.compose.material.icons.filled.Person
import androidx.compose.material.icons.outlined.AddCircleOutline
import androidx.compose.material.icons.outlined.FavoriteBorder
import androidx.compose.material.icons.outlined.Home
import androidx.compose.material.icons.outlined.PersonOutline
import androidx.compose.material3.Badge
import androidx.compose.material3.BadgedBox
import androidx.compose.material3.Icon
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Scaffold
import androidx.compose.material3.SnackbarHost
import androidx.compose.material3.SnackbarHostState
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.navigation.NavGraph.Companion.findStartDestination
import androidx.navigation.NavType
import androidx.navigation.compose.NavHost
import androidx.navigation.compose.composable
import androidx.navigation.compose.currentBackStackEntryAsState
import androidx.navigation.compose.rememberNavController
import androidx.navigation.navArgument
import com.google.firebase.messaging.FirebaseMessaging
import kotlinx.coroutines.delay
import kotlinx.coroutines.launch
import rs.kupitelefon.app.BuildConfig
import rs.kupitelefon.app.data.repository.KupiTelefonRepository
import rs.kupitelefon.app.ui.screens.AccountScreen
import rs.kupitelefon.app.ui.screens.AdDetailScreen
import rs.kupitelefon.app.ui.screens.ChatScreen
import rs.kupitelefon.app.ui.screens.CreateAdScreen
import rs.kupitelefon.app.ui.screens.FavoritesScreen
import rs.kupitelefon.app.ui.screens.FeedScreen
import rs.kupitelefon.app.ui.screens.InboxScreen
import rs.kupitelefon.app.ui.screens.ImeiCheckScreen
import rs.kupitelefon.app.ui.screens.LoginScreen
import rs.kupitelefon.app.ui.screens.MyAdsScreen
import rs.kupitelefon.app.ui.screens.NotificationsScreen
import rs.kupitelefon.app.ui.screens.PriceEstimateScreen
import rs.kupitelefon.app.ui.screens.ProfileSettingsScreen
import rs.kupitelefon.app.ui.screens.RegisterScreen
import rs.kupitelefon.app.ui.screens.SavedSearchesScreen
import rs.kupitelefon.app.ui.screens.ShopScreen
import rs.kupitelefon.app.ui.screens.SupportChatScreen
import rs.kupitelefon.app.ui.screens.WalletScreen

object Routes {
    const val FEED = "feed"
    const val FAVORITES = "favorites"
    const val CREATE = "create"
    const val INBOX = "inbox"
    const val ACCOUNT = "account"
    const val LOGIN = "login"
    const val REGISTER = "register"
    const val MY_ADS = "my_ads"
    const val NOTIFICATIONS = "notifications"
    const val SAVED_SEARCHES = "saved_searches"
    const val PRICE_ESTIMATE = "price_estimate"
    const val SUPPORT_CHAT = "support_chat"
    const val IMEI_CHECK = "imei_check"
    const val PROFILE_SETTINGS = "profile_settings"
    const val WALLET = "wallet"
    const val AD_DETAIL = "ad/{id}"
    const val SHOP = "shop?slug={slug}&sellerId={sellerId}"
    const val CHAT = "chat/{adId}/{partnerId}?partnerName={partnerName}&adTitle={adTitle}"

    fun adDetail(id: Int) = "ad/$id"
    fun shop(slug: String, sellerId: Int) =
        "shop?slug=${Uri.encode(slug)}&sellerId=$sellerId"
    fun chat(adId: Int, partnerId: Int, partnerName: String, adTitle: String) =
        "chat/$adId/$partnerId?partnerName=${Uri.encode(partnerName)}&adTitle=${Uri.encode(adTitle)}"
}

private data class BottomTab(
    val route: String,
    val label: String,
    val icon: ImageVector,
    val selectedIcon: ImageVector,
)

private val BOTTOM_TABS = listOf(
    BottomTab(Routes.FEED, "Oglasi", Icons.Outlined.Home, Icons.Filled.Home),
    BottomTab(Routes.FAVORITES, "Omiljeni", Icons.Outlined.FavoriteBorder, Icons.Filled.Favorite),
    BottomTab(Routes.CREATE, "Postavi", Icons.Outlined.AddCircleOutline, Icons.Filled.AddCircle),
    BottomTab(Routes.INBOX, "Poruke", Icons.AutoMirrored.Outlined.Chat, Icons.AutoMirrored.Filled.Chat),
    BottomTab(Routes.ACCOUNT, "Nalog", Icons.Outlined.PersonOutline, Icons.Filled.Person),
)

@Composable
fun KupiTelefonRoot(
    repository: KupiTelefonRepository,
    deepLinkUri: Uri?,
    onDeepLinkConsumed: () -> Unit,
    onCheckForUpdate: () -> Unit = {},
) {
    val navController = rememberNavController()
    val snackbarHostState = remember { SnackbarHostState() }
    val scope = rememberCoroutineScope()

    val currentUser by repository.currentUser.collectAsState()
    val unreadMessages by repository.unreadMessages.collectAsState()
    val unreadNotifs by repository.unreadNotifications.collectAsState()

    fun showMessage(text: String) {
        scope.launch {
            snackbarHostState.currentSnackbarData?.dismiss()
            snackbarHostState.showSnackbar(text)
        }
    }

    // Bootstrap session on app start
    LaunchedEffect(Unit) {
        repository.bootstrapSession()
    }

    // Periodic unread badge refresh while logged in + FCM token registration
    LaunchedEffect(currentUser?.id) {
        if (currentUser != null) {
            if (BuildConfig.FCM_CONFIGURED) {
                runCatching {
                    FirebaseMessaging.getInstance().token.addOnSuccessListener { fcm ->
                        if (!fcm.isNullOrBlank()) {
                            scope.launch { repository.registerPushToken(fcm) }
                        }
                    }
                }
            }
            while (true) {
                repository.refreshUnreadCounts()
                delay(15_000)
            }
        }
    }

    // Handle incoming App Links / push tap deep links
    LaunchedEffect(deepLinkUri) {
        val uri = deepLinkUri ?: return@LaunchedEffect
        val path = uri.path.orEmpty()
        when {
            path.startsWith("/oglas/") -> {
                val id = Regex("/oglas/(\\d+)").find(path)?.groupValues?.getOrNull(1)?.toIntOrNull()
                if (id != null && id > 0) navController.navigate(Routes.adDetail(id))
            }
            path.startsWith("/izlog/") -> {
                val slug = path.removePrefix("/izlog/").substringBefore("/").trim()
                if (slug.isNotBlank()) navController.navigate(Routes.shop(slug, 0))
            }
            path.startsWith("/poruke") -> {
                val adId = uri.getQueryParameter("ad")?.toIntOrNull() ?: 0
                val withId = uri.getQueryParameter("with")?.toIntOrNull() ?: 0
                if (adId > 0 && withId > 0) {
                    navController.navigate(Routes.chat(adId, withId, "Razgovor", ""))
                } else {
                    navController.navigate(Routes.INBOX)
                }
            }
        }
        onDeepLinkConsumed()
    }

    val navBackStackEntry by navController.currentBackStackEntryAsState()
    val currentRoute = navBackStackEntry?.destination?.route
    val showBottomBar = currentRoute in BOTTOM_TABS.map { it.route }

    // Live analytics: screen_view na svaku promenu ekrana + 60s heartbeat dok je aplikacija otvorena
    LaunchedEffect(currentRoute) {
        val route = currentRoute ?: return@LaunchedEffect
        val (screenKey, screenTitle) = when {
            route == Routes.FEED -> "feed" to "Oglasi"
            route == Routes.FAVORITES -> "favorites" to "Omiljeni"
            route == Routes.CREATE -> "create_ad" to "Postavi oglas"
            route == Routes.INBOX -> "inbox" to "Poruke"
            route == Routes.ACCOUNT -> "account" to "Nalog"
            route == Routes.LOGIN -> "login" to "Prijava"
            route == Routes.REGISTER -> "register" to "Registracija"
            route == Routes.MY_ADS -> "my_ads" to "Moji oglasi"
            route == Routes.NOTIFICATIONS -> "notifications" to "Obaveštenja"
            route == Routes.SAVED_SEARCHES -> "saved_searches" to "Sačuvane pretrage"
            route == Routes.PRICE_ESTIMATE -> "price_estimate" to "Procena cene"
            route.startsWith("ad/") -> "ad_detail" to "Detalj oglasa"
            route.startsWith("shop") -> "shop" to "Izlog"
            route.startsWith("chat/") -> "chat" to "Čet"
            else -> route.substringBefore("/").substringBefore("?") to route
        }
        repository.trackScreen(screenKey, screenTitle, event = "screen_view")
        while (true) {
            delay(60_000)
            repository.trackScreen(screenKey, screenTitle, event = "heartbeat")
        }
    }

    Scaffold(
        snackbarHost = { SnackbarHost(snackbarHostState) },
        bottomBar = {
            if (showBottomBar) {
                val isDark = rs.kupitelefon.app.ui.theme.LocalIsDarkTheme.current
                Box(
                    modifier = Modifier
                        .fillMaxWidth()
                        .navigationBarsPadding()
                        .padding(horizontal = 12.dp, vertical = 10.dp),
                    contentAlignment = Alignment.Center,
                ) {
                    Surface(
                        shape = RoundedCornerShape(28.dp),
                        color = if (isDark) Color(0xF01C2128) else Color(0xFAFFFFFF),
                        border = BorderStroke(
                            width = 1.dp,
                            color = if (isDark) Color(0x2EFFFFFF) else MaterialTheme.colorScheme.outline,
                        ),
                        shadowElevation = if (isDark) 10.dp else 8.dp,
                        modifier = Modifier.fillMaxWidth(),
                    ) {
                        Row(
                            modifier = Modifier
                                .fillMaxWidth()
                                .padding(horizontal = 6.dp, vertical = 6.dp),
                            horizontalArrangement = Arrangement.SpaceEvenly,
                            verticalAlignment = Alignment.CenterVertically,
                        ) {
                            BOTTOM_TABS.forEach { tab ->
                                val selected = currentRoute == tab.route
                                val badgeCount = when (tab.route) {
                                    Routes.INBOX -> unreadMessages
                                    Routes.ACCOUNT -> unreadNotifs
                                    else -> 0
                                }
                                val activePillBg = if (isDark) Color(0x26FFFFFF) else MaterialTheme.colorScheme.primaryContainer
                                val activeContent = if (isDark) Color.White else MaterialTheme.colorScheme.primary
                                val inactiveContent = MaterialTheme.colorScheme.onSurfaceVariant

                                Column(
                                    modifier = Modifier
                                        .weight(1f)
                                        .clip(RoundedCornerShape(22.dp))
                                        .background(if (selected) activePillBg else Color.Transparent)
                                        .clickable {
                                            if (!selected) {
                                                navController.navigate(tab.route) {
                                                    popUpTo(navController.graph.findStartDestination().id) {
                                                        saveState = true
                                                    }
                                                    launchSingleTop = true
                                                    restoreState = true
                                                }
                                            }
                                        }
                                        .padding(vertical = 6.dp),
                                    horizontalAlignment = Alignment.CenterHorizontally,
                                    verticalArrangement = Arrangement.spacedBy(2.dp),
                                ) {
                                    if (badgeCount > 0) {
                                        BadgedBox(
                                            badge = {
                                                Badge(containerColor = rs.kupitelefon.app.ui.theme.KtRed, contentColor = Color.White) {
                                                    Text(if (badgeCount > 99) "99+" else badgeCount.toString(), fontSize = 9.5.sp)
                                                }
                                            }
                                        ) {
                                            Icon(
                                                imageVector = if (selected) tab.selectedIcon else tab.icon,
                                                contentDescription = tab.label,
                                                tint = if (selected) activeContent else inactiveContent,
                                                modifier = Modifier.size(22.dp),
                                            )
                                        }
                                    } else {
                                        Icon(
                                            imageVector = if (selected) tab.selectedIcon else tab.icon,
                                            contentDescription = tab.label,
                                            tint = if (selected) activeContent else inactiveContent,
                                            modifier = Modifier.size(22.dp),
                                        )
                                    }
                                    Text(
                                        text = tab.label,
                                        fontSize = 10.sp,
                                        fontWeight = if (selected) FontWeight.Bold else FontWeight.Medium,
                                        color = if (selected) activeContent else inactiveContent,
                                        maxLines = 1,
                                    )
                                }
                            }
                        }
                    }
                }
            }
        },
    ) { innerPadding ->
        Box(modifier = Modifier.padding(bottom = innerPadding.calculateBottomPadding())) {
            NavHost(
                navController = navController,
                startDestination = Routes.FEED,
            ) {
                composable(Routes.FEED) {
                    FeedScreen(
                        repository = repository,
                        onAdClick = { id -> navController.navigate(Routes.adDetail(id)) },
                        onSellerClick = { slug, sellerId -> navController.navigate(Routes.shop(slug, sellerId)) },
                        onShowMessage = ::showMessage,
                    )
                }

                composable(Routes.FAVORITES) {
                    FavoritesScreen(
                        repository = repository,
                        onAdClick = { id -> navController.navigate(Routes.adDetail(id)) },
                        onBrowseClick = { navController.navigate(Routes.FEED) },
                        onShowMessage = ::showMessage,
                    )
                }

                composable(Routes.CREATE) {
                    CreateAdScreen(
                        repository = repository,
                        onRequireLogin = { navController.navigate(Routes.LOGIN) },
                        onAdPublished = { id -> navController.navigate(Routes.adDetail(id)) },
                        onShowMessage = ::showMessage,
                    )
                }

                composable(Routes.INBOX) {
                    InboxScreen(
                        repository = repository,
                        onOpenChat = { adId, partnerId, partnerName, adTitle ->
                            navController.navigate(Routes.chat(adId, partnerId, partnerName, adTitle))
                        },
                        onRequireLogin = { navController.navigate(Routes.LOGIN) },
                        onShowMessage = ::showMessage,
                    )
                }

                composable(Routes.ACCOUNT) {
                    AccountScreen(
                        repository = repository,
                        onOpenLogin = { navController.navigate(Routes.LOGIN) },
                        onOpenRegister = { navController.navigate(Routes.REGISTER) },
                        onOpenMyAds = { navController.navigate(Routes.MY_ADS) },
                        onOpenFavorites = { navController.navigate(Routes.FAVORITES) },
                        onOpenNotifications = { navController.navigate(Routes.NOTIFICATIONS) },
                        onOpenMessages = { navController.navigate(Routes.INBOX) },
                        onOpenSavedSearches = { navController.navigate(Routes.SAVED_SEARCHES) },
                        onOpenPriceEstimate = { navController.navigate(Routes.PRICE_ESTIMATE) },
                        onOpenMyShop = { slug, sellerId -> navController.navigate(Routes.shop(slug, sellerId)) },
                        onShowMessage = ::showMessage,
                        onCheckForUpdate = onCheckForUpdate,
                        onOpenImeiCheck = { navController.navigate(Routes.IMEI_CHECK) },
                        onOpenWallet = { navController.navigate(Routes.WALLET) },
                        onOpenProfileSettings = { navController.navigate(Routes.PROFILE_SETTINGS) },
                        onOpenSupportChat = { navController.navigate(Routes.SUPPORT_CHAT) },
                    )
                }

                composable(Routes.SUPPORT_CHAT) {
                    SupportChatScreen(
                        repository = repository,
                        onBack = { navController.popBackStack() },
                        onShowMessage = ::showMessage,
                    )
                }

                composable(Routes.IMEI_CHECK) {
                    ImeiCheckScreen(
                        repository = repository,
                        onBack = { navController.popBackStack() },
                        onShowMessage = ::showMessage,
                    )
                }

                composable(Routes.PROFILE_SETTINGS) {
                    ProfileSettingsScreen(
                        repository = repository,
                        onBack = { navController.popBackStack() },
                        onShowMessage = ::showMessage,
                    )
                }

                composable(Routes.WALLET) {
                    WalletScreen(
                        repository = repository,
                        onBack = { navController.popBackStack() },
                        onShowMessage = ::showMessage,
                    )
                }

                composable(Routes.LOGIN) {
                    LoginScreen(
                        repository = repository,
                        onBack = { navController.popBackStack() },
                        onLoginSuccess = { navController.popBackStack() },
                        onOpenRegister = {
                            navController.navigate(Routes.REGISTER) {
                                popUpTo(Routes.LOGIN) { inclusive = true }
                            }
                        },
                        onShowMessage = ::showMessage,
                    )
                }

                composable(Routes.REGISTER) {
                    RegisterScreen(
                        repository = repository,
                        onBack = { navController.popBackStack() },
                        onSuccess = { navController.popBackStack() },
                        onShowMessage = ::showMessage,
                    )
                }

                composable(Routes.MY_ADS) {
                    MyAdsScreen(
                        repository = repository,
                        onBack = { navController.popBackStack() },
                        onAdClick = { id -> navController.navigate(Routes.adDetail(id)) },
                        onShowMessage = ::showMessage,
                    )
                }

                composable(Routes.NOTIFICATIONS) {
                    NotificationsScreen(
                        repository = repository,
                        onBack = { navController.popBackStack() },
                        onShowMessage = ::showMessage,
                    )
                }

                composable(Routes.SAVED_SEARCHES) {
                    SavedSearchesScreen(
                        repository = repository,
                        onBack = { navController.popBackStack() },
                        onShowMessage = ::showMessage,
                    )
                }

                composable(Routes.PRICE_ESTIMATE) {
                    PriceEstimateScreen(
                        repository = repository,
                        onBack = { navController.popBackStack() },
                        onAdClick = { id -> navController.navigate(Routes.adDetail(id)) },
                        onShowMessage = ::showMessage,
                    )
                }

                composable(
                    route = Routes.AD_DETAIL,
                    arguments = listOf(navArgument("id") { type = NavType.IntType }),
                ) { entry ->
                    val id = entry.arguments?.getInt("id") ?: 0
                    AdDetailScreen(
                        adId = id,
                        repository = repository,
                        onBack = { navController.popBackStack() },
                        onOpenAd = { nextId -> navController.navigate(Routes.adDetail(nextId)) },
                        onOpenShop = { slug, sellerId -> navController.navigate(Routes.shop(slug, sellerId)) },
                        onOpenChat = { adId, partnerId, partnerName, adTitle ->
                            navController.navigate(Routes.chat(adId, partnerId, partnerName, adTitle))
                        },
                        onRequireLogin = { navController.navigate(Routes.LOGIN) },
                        onShowMessage = ::showMessage,
                    )
                }

                composable(
                    route = Routes.SHOP,
                    arguments = listOf(
                        navArgument("slug") { type = NavType.StringType; defaultValue = "" },
                        navArgument("sellerId") { type = NavType.IntType; defaultValue = 0 },
                    ),
                ) { entry ->
                    val slug = entry.arguments?.getString("slug")
                    val sellerId = entry.arguments?.getInt("sellerId")
                    ShopScreen(
                        slug = slug,
                        sellerId = sellerId,
                        repository = repository,
                        onBack = { navController.popBackStack() },
                        onAdClick = { id -> navController.navigate(Routes.adDetail(id)) },
                        onShowMessage = ::showMessage,
                    )
                }

                composable(
                    route = Routes.CHAT,
                    arguments = listOf(
                        navArgument("adId") { type = NavType.IntType },
                        navArgument("partnerId") { type = NavType.IntType },
                        navArgument("partnerName") { type = NavType.StringType; defaultValue = "Razgovor" },
                        navArgument("adTitle") { type = NavType.StringType; defaultValue = "" },
                    ),
                ) { entry ->
                    val adId = entry.arguments?.getInt("adId") ?: 0
                    val partnerId = entry.arguments?.getInt("partnerId") ?: 0
                    val partnerName = entry.arguments?.getString("partnerName").orEmpty().ifBlank { "Razgovor" }
                    val adTitle = entry.arguments?.getString("adTitle").orEmpty()
                    ChatScreen(
                        adId = adId,
                        partnerId = partnerId,
                        partnerName = partnerName,
                        adTitle = adTitle,
                        repository = repository,
                        onBack = { navController.popBackStack() },
                        onOpenAd = { id -> navController.navigate(Routes.adDetail(id)) },
                        onShowMessage = ::showMessage,
                    )
                }
            }
        }
    }
}
