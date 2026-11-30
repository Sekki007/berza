package rs.kupitelefon.app.ui.screens

import androidx.compose.foundation.BorderStroke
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
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.ArrowBack
import androidx.compose.material.icons.automirrored.filled.ExitToApp
import androidx.compose.material.icons.automirrored.filled.KeyboardArrowRight
import androidx.compose.material.icons.filled.CheckCircle
import androidx.compose.material.icons.filled.Favorite
import androidx.compose.material.icons.filled.Inventory2
import androidx.compose.material.icons.filled.Notifications
import androidx.compose.material.icons.filled.Person
import androidx.compose.material.icons.filled.Storefront
import androidx.compose.material.icons.outlined.NotificationsNone
import androidx.compose.material3.Button
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.FilterChip
import androidx.compose.material3.HorizontalDivider
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.material3.TopAppBar
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import kotlinx.coroutines.launch
import rs.kupitelefon.app.BuildConfig
import rs.kupitelefon.app.data.model.AdCard
import rs.kupitelefon.app.data.model.AppNotification
import rs.kupitelefon.app.data.model.MyAdsCounts
import rs.kupitelefon.app.data.repository.KupiTelefonRepository
import rs.kupitelefon.app.ui.components.AdListCard
import rs.kupitelefon.app.ui.components.EmptyState
import rs.kupitelefon.app.ui.components.ErrorState
import rs.kupitelefon.app.ui.theme.KtGreenSoft
import rs.kupitelefon.app.ui.theme.KtRed

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun AccountScreen(
    repository: KupiTelefonRepository,
    onOpenLogin: () -> Unit,
    onOpenRegister: () -> Unit,
    onOpenMyAds: () -> Unit,
    onOpenFavorites: () -> Unit,
    onOpenNotifications: () -> Unit,
    onOpenMyShop: (String, Int) -> Unit,
    onShowMessage: (String) -> Unit,
) {
    val scope = rememberCoroutineScope()
    val user by repository.currentUser.collectAsState()
    val unreadNotifs by repository.unreadNotifications.collectAsState()

    Scaffold(
        topBar = {
            TopAppBar(title = { Text("Moj nalog", fontWeight = FontWeight.Bold) })
        },
    ) { padding ->
        Column(
            modifier = Modifier
                .fillMaxSize()
                .padding(padding)
                .background(MaterialTheme.colorScheme.background)
                .verticalScroll(rememberScrollState())
                .padding(14.dp),
            verticalArrangement = Arrangement.spacedBy(12.dp),
        ) {
            if (user == null) {
                Card(
                    shape = RoundedCornerShape(16.dp),
                    colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
                    border = BorderStroke(1.dp, MaterialTheme.colorScheme.outline),
                    modifier = Modifier.fillMaxWidth(),
                ) {
                    Column(
                        modifier = Modifier.padding(18.dp),
                        horizontalAlignment = Alignment.CenterHorizontally,
                        verticalArrangement = Arrangement.spacedBy(10.dp),
                    ) {
                        Box(
                            modifier = Modifier
                                .size(60.dp)
                                .clip(CircleShape)
                                .background(MaterialTheme.colorScheme.primaryContainer),
                            contentAlignment = Alignment.Center,
                        ) {
                            Icon(Icons.Filled.Person, contentDescription = null, tint = MaterialTheme.colorScheme.primary, modifier = Modifier.size(32.dp))
                        }
                        Text("Prijavi se na KupiTelefon", fontSize = 18.sp, fontWeight = FontWeight.ExtraBold)
                        Text(
                            text = "Objavljuj oglase besplatno, šalji poruke i čuvaj omiljene telefone na svim uređajima.",
                            fontSize = 13.5.sp,
                            color = MaterialTheme.colorScheme.onSurfaceVariant,
                        )
                        Button(onClick = onOpenLogin, modifier = Modifier.fillMaxWidth(), shape = RoundedCornerShape(12.dp)) {
                            Text("Prijavi se", fontWeight = FontWeight.Bold)
                        }
                        OutlinedButton(onClick = onOpenRegister, modifier = Modifier.fillMaxWidth(), shape = RoundedCornerShape(12.dp)) {
                            Text("Napravi nalog", fontWeight = FontWeight.Bold)
                        }
                    }
                }
            } else {
                val u = user!!
                Card(
                    shape = RoundedCornerShape(16.dp),
                    colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
                    border = BorderStroke(1.dp, MaterialTheme.colorScheme.outline),
                    modifier = Modifier.fillMaxWidth(),
                ) {
                    Row(
                        modifier = Modifier.padding(16.dp),
                        verticalAlignment = Alignment.CenterVertically,
                        horizontalArrangement = Arrangement.spacedBy(14.dp),
                    ) {
                        Box(
                            modifier = Modifier
                                .size(54.dp)
                                .clip(CircleShape)
                                .background(MaterialTheme.colorScheme.primary),
                            contentAlignment = Alignment.Center,
                        ) {
                            Text(
                                text = u.name.firstOrNull()?.uppercase() ?: "K",
                                color = MaterialTheme.colorScheme.onPrimary,
                                fontSize = 22.sp,
                                fontWeight = FontWeight.ExtraBold,
                            )
                        }
                        Column(modifier = Modifier.weight(1f)) {
                            Text(u.name.ifBlank { u.username }, fontSize = 17.sp, fontWeight = FontWeight.ExtraBold)
                            Text("@${u.username}", fontSize = 13.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                            if (u.location.isNotBlank()) {
                                Text(u.location, fontSize = 12.5.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                            }
                        }
                    }
                }

                Card(
                    shape = RoundedCornerShape(16.dp),
                    colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
                    border = BorderStroke(1.dp, MaterialTheme.colorScheme.outline),
                ) {
                    Column {
                        AccountMenuRow(icon = Icons.Filled.Inventory2, title = "Moji oglasi", onClick = onOpenMyAds)
                        HorizontalDivider(color = MaterialTheme.colorScheme.outline.copy(alpha = 0.5f))
                        AccountMenuRow(icon = Icons.Filled.Storefront, title = "Moj izlog", onClick = { onOpenMyShop(u.username, u.id) })
                        HorizontalDivider(color = MaterialTheme.colorScheme.outline.copy(alpha = 0.5f))
                        AccountMenuRow(icon = Icons.Filled.Favorite, title = "Omiljeni oglasi", onClick = onOpenFavorites)
                        HorizontalDivider(color = MaterialTheme.colorScheme.outline.copy(alpha = 0.5f))
                        AccountMenuRow(
                            icon = Icons.Filled.Notifications,
                            title = "Obaveštenja",
                            badgeCount = unreadNotifs,
                            onClick = onOpenNotifications,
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
                    modifier = Modifier.fillMaxWidth(),
                    shape = RoundedCornerShape(12.dp),
                ) {
                    Icon(Icons.AutoMirrored.Filled.ExitToApp, contentDescription = null, modifier = Modifier.size(18.dp))
                    Spacer(Modifier.width(8.dp))
                    Text("Odjavi se", fontWeight = FontWeight.Bold)
                }
            }

            Spacer(Modifier.height(8.dp))
            Text(
                text = "KupiTelefon Android v${BuildConfig.VERSION_NAME}",
                fontSize = 12.sp,
                color = MaterialTheme.colorScheme.onSurfaceVariant,
                modifier = Modifier.align(Alignment.CenterHorizontally),
            )
        }
    }
}

@Composable
private fun AccountMenuRow(
    icon: ImageVector,
    title: String,
    badgeCount: Int = 0,
    onClick: () -> Unit,
) {
    Row(
        modifier = Modifier
            .fillMaxWidth()
            .clickable(onClick = onClick)
            .padding(horizontal = 16.dp, vertical = 14.dp),
        verticalAlignment = Alignment.CenterVertically,
        horizontalArrangement = Arrangement.spacedBy(12.dp),
    ) {
        Icon(icon, contentDescription = null, tint = MaterialTheme.colorScheme.primary, modifier = Modifier.size(22.dp))
        Text(title, fontSize = 15.sp, fontWeight = FontWeight.SemiBold, modifier = Modifier.weight(1f))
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
        Icon(Icons.AutoMirrored.Filled.KeyboardArrowRight, contentDescription = null, tint = MaterialTheme.colorScheme.onSurfaceVariant)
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
                isLoading -> Box(Modifier.fillMaxSize(), contentAlignment = Alignment.Center) { CircularProgressIndicator() }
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
            isLoading -> Box(Modifier.fillMaxSize().padding(padding), contentAlignment = Alignment.Center) { CircularProgressIndicator() }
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
