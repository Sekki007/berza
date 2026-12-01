package rs.kupitelefon.app.ui.screens

import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.ExperimentalFoundationApi
import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.combinedClickable
import androidx.compose.foundation.horizontalScroll
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.imePadding
import androidx.compose.foundation.layout.navigationBarsPadding
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.layout.widthIn
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.lazy.rememberLazyListState
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.ArrowBack
import androidx.compose.material.icons.automirrored.filled.Send
import androidx.compose.material.icons.filled.Delete
import androidx.compose.material.icons.outlined.ChatBubbleOutline
import androidx.compose.material.icons.outlined.DeleteOutline
import androidx.compose.material.icons.outlined.Lock
import androidx.compose.material3.AlertDialog
import androidx.compose.material3.ButtonDefaults
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.HorizontalDivider
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Surface
import androidx.compose.material3.SwipeToDismissBox
import androidx.compose.material3.SwipeToDismissBoxValue
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.material3.TopAppBar
import androidx.compose.material3.TopAppBarDefaults
import androidx.compose.material3.pulltorefresh.PullToRefreshBox
import androidx.compose.material3.rememberSwipeToDismissBoxState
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
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import kotlinx.coroutines.delay
import kotlinx.coroutines.launch
import rs.kupitelefon.app.data.model.ChatMessage
import rs.kupitelefon.app.data.model.MessageThread
import rs.kupitelefon.app.data.repository.KupiTelefonRepository
import rs.kupitelefon.app.ui.components.EmptyState
import rs.kupitelefon.app.ui.components.ErrorState
import rs.kupitelefon.app.ui.theme.KtGreen
import rs.kupitelefon.app.ui.theme.KtGreenSoft
import rs.kupitelefon.app.ui.theme.KtRed

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun InboxScreen(
    repository: KupiTelefonRepository,
    onOpenChat: (adId: Int, partnerId: Int, partnerName: String, adTitle: String) -> Unit,
    onRequireLogin: () -> Unit,
    onShowMessage: (String) -> Unit = {},
) {
    val scope = rememberCoroutineScope()
    val currentUser by repository.currentUser.collectAsState()

    var threads by remember { mutableStateOf<List<MessageThread>>(emptyList()) }
    var isLoading by remember { mutableStateOf(true) }
    var isRefreshing by remember { mutableStateOf(false) }
    var error by remember { mutableStateOf<String?>(null) }
    var pendingDeleteThread by remember { mutableStateOf<MessageThread?>(null) }
    var isDeleting by remember { mutableStateOf(false) }

    fun load(refresh: Boolean = false) {
        if (currentUser == null) return
        scope.launch {
            if (refresh) isRefreshing = true else isLoading = true
            error = null
            repository.getMessageThreads()
                .onSuccess { threads = it }
                .onFailure { error = repository.parseError(it) }
            isLoading = false
            isRefreshing = false
        }
    }

    LaunchedEffect(currentUser?.id) {
        if (currentUser != null) load()
    }

    // Dijalog za potvrdu brisanja razgovora
    pendingDeleteThread?.let { target ->
        AlertDialog(
            onDismissRequest = { if (!isDeleting) pendingDeleteThread = null },
            icon = { Icon(Icons.Filled.Delete, contentDescription = null, tint = KtRed) },
            title = { Text("Obriši razgovor?", fontWeight = FontWeight.Bold) },
            text = {
                Text(
                    "Razgovor sa ${target.partnerName} (${target.adTitle}) biće trajno obrisan.",
                    fontSize = 14.sp,
                )
            },
            confirmButton = {
                TextButton(
                    enabled = !isDeleting,
                    colors = ButtonDefaults.textButtonColors(contentColor = KtRed),
                    onClick = {
                        scope.launch {
                            isDeleting = true
                            repository.deleteThread(target.adId, target.partnerId)
                                .onSuccess {
                                    threads = threads.filterNot { it.key == target.key }
                                    pendingDeleteThread = null
                                    onShowMessage("Razgovor je obrisan.")
                                }
                                .onFailure { err ->
                                    pendingDeleteThread = null
                                    onShowMessage(repository.parseError(err))
                                }
                            isDeleting = false
                        }
                    },
                ) {
                    Text(if (isDeleting) "Brisanje…" else "Obriši", fontWeight = FontWeight.Bold)
                }
            },
            dismissButton = {
                TextButton(
                    enabled = !isDeleting,
                    onClick = { pendingDeleteThread = null },
                ) {
                    Text("Otkaži")
                }
            },
        )
    }

    Scaffold(
        topBar = {
            Column {
                TopAppBar(
                    title = {
                        Column {
                            Text("Poruke", fontWeight = FontWeight.ExtraBold, fontSize = 19.sp)
                            if (threads.isNotEmpty()) {
                                Text(
                                    text = "${threads.size} razgovora · prevuci ulevo ili klikni kantu za brisanje",
                                    fontSize = 11.sp,
                                    color = MaterialTheme.colorScheme.onSurfaceVariant,
                                )
                            }
                        }
                    },
                    colors = TopAppBarDefaults.topAppBarColors(containerColor = MaterialTheme.colorScheme.surface),
                )
                HorizontalDivider(color = MaterialTheme.colorScheme.outline)
            }
        },
    ) { padding ->
        if (currentUser == null) {
            Box(
                modifier = Modifier
                    .fillMaxSize()
                    .padding(padding),
                contentAlignment = Alignment.Center,
            ) {
                EmptyState(
                    title = "Prijavi se za poruke",
                    subtitle = "Dopisi se direktno sa kupcima i prodavcima unutar aplikacije.",
                    icon = Icons.Outlined.Lock,
                    actionLabel = "Prijavi se",
                    onAction = onRequireLogin,
                )
            }
            return@Scaffold
        }

        PullToRefreshBox(
            isRefreshing = isRefreshing,
            onRefresh = { load(refresh = true) },
            modifier = Modifier
                .fillMaxSize()
                .padding(padding)
                .background(MaterialTheme.colorScheme.background),
        ) {
            when {
                isLoading && threads.isEmpty() -> Box(Modifier.fillMaxSize(), contentAlignment = Alignment.Center) {
                    CircularProgressIndicator()
                }
                error != null && threads.isEmpty() -> ErrorState(message = error!!, onRetry = { load() })
                threads.isEmpty() -> EmptyState(
                    title = "Nemaš još poruka",
                    subtitle = "Otvori bilo koji oglas i klikni „Poruka“ da započneš razgovor sa prodavcem.",
                    icon = Icons.Outlined.ChatBubbleOutline,
                )
                else -> LazyColumn(
                    contentPadding = PaddingValues(12.dp),
                    verticalArrangement = Arrangement.spacedBy(8.dp),
                    modifier = Modifier.fillMaxSize(),
                ) {
                    items(threads, key = { it.key }) { t ->
                        val dismissState = rememberSwipeToDismissBoxState(
                            confirmValueChange = { value ->
                                if (value == SwipeToDismissBoxValue.EndToStart) {
                                    pendingDeleteThread = t
                                }
                                // Ne uklanjamo dok korisnik ne potvrdi u dijalogu
                                false
                            },
                        )

                        SwipeToDismissBox(
                            state = dismissState,
                            enableDismissFromStartToEnd = false,
                            backgroundContent = {
                                Box(
                                    modifier = Modifier
                                        .fillMaxSize()
                                        .clip(RoundedCornerShape(14.dp))
                                        .background(KtRed)
                                        .padding(horizontal = 20.dp),
                                    contentAlignment = Alignment.CenterEnd,
                                ) {
                                    Row(
                                        verticalAlignment = Alignment.CenterVertically,
                                        horizontalArrangement = Arrangement.spacedBy(6.dp),
                                    ) {
                                        Icon(Icons.Filled.Delete, contentDescription = "Obriši", tint = Color.White, modifier = Modifier.size(20.dp))
                                        Text("Obriši", color = Color.White, fontWeight = FontWeight.Bold, fontSize = 13.sp)
                                    }
                                }
                            },
                        ) {
                            Card(
                                onClick = { onOpenChat(t.adId, t.partnerId, t.partnerName, t.adTitle) },
                                shape = RoundedCornerShape(14.dp),
                                colors = CardDefaults.cardColors(
                                    containerColor = if (t.unread > 0) KtGreenSoft.copy(alpha = 0.5f) else MaterialTheme.colorScheme.surface
                                ),
                                border = BorderStroke(
                                    1.dp,
                                    if (t.unread > 0) KtGreen else MaterialTheme.colorScheme.outline
                                ),
                            ) {
                                Row(
                                    modifier = Modifier
                                        .fillMaxWidth()
                                        .padding(start = 12.dp, top = 11.dp, bottom = 11.dp, end = 6.dp),
                                    verticalAlignment = Alignment.CenterVertically,
                                    horizontalArrangement = Arrangement.spacedBy(11.dp),
                                ) {
                                    Box(
                                        modifier = Modifier
                                            .size(44.dp)
                                            .clip(CircleShape)
                                            .background(KtGreen),
                                        contentAlignment = Alignment.Center,
                                    ) {
                                        Text(
                                            text = t.partnerName.firstOrNull()?.uppercase() ?: "?",
                                            color = Color.White,
                                            fontWeight = FontWeight.Bold,
                                            fontSize = 17.sp,
                                        )
                                    }
                                    Column(modifier = Modifier.weight(1f), verticalArrangement = Arrangement.spacedBy(2.dp)) {
                                        Row(
                                            modifier = Modifier.fillMaxWidth(),
                                            horizontalArrangement = Arrangement.SpaceBetween,
                                            verticalAlignment = Alignment.CenterVertically,
                                        ) {
                                            Text(
                                                text = t.partnerName,
                                                fontWeight = FontWeight.Bold,
                                                fontSize = 14.5.sp,
                                                maxLines = 1,
                                                overflow = TextOverflow.Ellipsis,
                                                modifier = Modifier.weight(1f),
                                            )
                                            Text(
                                                text = t.relative,
                                                fontSize = 11.sp,
                                                color = MaterialTheme.colorScheme.onSurfaceVariant,
                                            )
                                        }
                                        Text(
                                            text = t.adTitle,
                                            fontSize = 12.5.sp,
                                            fontWeight = FontWeight.SemiBold,
                                            color = KtGreen,
                                            maxLines = 1,
                                            overflow = TextOverflow.Ellipsis,
                                        )
                                        Row(
                                            modifier = Modifier.fillMaxWidth(),
                                            horizontalArrangement = Arrangement.SpaceBetween,
                                            verticalAlignment = Alignment.CenterVertically,
                                        ) {
                                            Text(
                                                text = t.lastBody,
                                                fontSize = 13.sp,
                                                color = MaterialTheme.colorScheme.onSurfaceVariant,
                                                maxLines = 1,
                                                overflow = TextOverflow.Ellipsis,
                                                modifier = Modifier.weight(1f),
                                            )
                                            if (t.unread > 0) {
                                                Spacer(Modifier.width(6.dp))
                                                Surface(
                                                    color = KtRed,
                                                    shape = CircleShape,
                                                ) {
                                                    Text(
                                                        text = if (t.unread > 99) "99+" else t.unread.toString(),
                                                        color = Color.White,
                                                        fontSize = 11.sp,
                                                        fontWeight = FontWeight.Bold,
                                                        modifier = Modifier.padding(horizontal = 7.dp, vertical = 2.dp),
                                                    )
                                                }
                                            }
                                        }
                                    }
                                    IconButton(
                                        onClick = { pendingDeleteThread = t },
                                        modifier = Modifier.size(36.dp),
                                    ) {
                                        Icon(
                                            imageVector = Icons.Outlined.DeleteOutline,
                                            contentDescription = "Obriši razgovor",
                                            tint = MaterialTheme.colorScheme.onSurfaceVariant.copy(alpha = 0.7f),
                                            modifier = Modifier.size(20.dp),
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

@OptIn(ExperimentalMaterial3Api::class, ExperimentalFoundationApi::class)
@Composable
fun ChatScreen(
    adId: Int,
    partnerId: Int,
    partnerName: String,
    adTitle: String,
    repository: KupiTelefonRepository,
    onBack: () -> Unit,
    onOpenAd: (Int) -> Unit,
    onShowMessage: (String) -> Unit,
) {
    val scope = rememberCoroutineScope()
    val listState = rememberLazyListState()

    var messages by remember { mutableStateOf<List<ChatMessage>>(emptyList()) }
    var lastId by remember { mutableIntStateOf(0) }
    var draft by remember { mutableStateOf("") }
    var isLoading by remember { mutableStateOf(true) }
    var isSending by remember { mutableStateOf(false) }

    var showDeleteThreadDialog by remember { mutableStateOf(false) }
    var pendingDeleteMessage by remember { mutableStateOf<ChatMessage?>(null) }
    var isDeleting by remember { mutableStateOf(false) }

    LaunchedEffect(adId, partnerId) {
        isLoading = true
        repository.getThreadMessages(adId, partnerId, afterId = 0)
            .onSuccess { res ->
                messages = res.messages
                lastId = res.lastId
            }
            .onFailure { onShowMessage(repository.parseError(it)) }
        isLoading = false

        // Live 3s polling while screen is open
        while (true) {
            delay(3000)
            repository.getThreadMessages(adId, partnerId, afterId = lastId)
                .onSuccess { res ->
                    if (res.messages.isNotEmpty()) {
                        val existing = messages.map { it.id }.toSet()
                        val fresh = res.messages.filterNot { it.id in existing }
                        if (fresh.isNotEmpty()) {
                            messages = messages + fresh
                            lastId = maxOf(lastId, res.lastId)
                        }
                    }
                }
        }
    }

    LaunchedEffect(messages.size) {
        if (messages.isNotEmpty()) {
            listState.animateScrollToItem(messages.lastIndex)
        }
    }

    // Potvrda brisanja celog razgovora iz chata
    if (showDeleteThreadDialog) {
        AlertDialog(
            onDismissRequest = { if (!isDeleting) showDeleteThreadDialog = false },
            icon = { Icon(Icons.Filled.Delete, contentDescription = null, tint = KtRed) },
            title = { Text("Obriši ceo razgovor?", fontWeight = FontWeight.Bold) },
            text = { Text("Sve poruke sa korisnikom $partnerName za ovaj oglas biće trajno obrisane.") },
            confirmButton = {
                TextButton(
                    enabled = !isDeleting,
                    colors = ButtonDefaults.textButtonColors(contentColor = KtRed),
                    onClick = {
                        scope.launch {
                            isDeleting = true
                            repository.deleteThread(adId, partnerId)
                                .onSuccess {
                                    showDeleteThreadDialog = false
                                    onShowMessage("Razgovor je obrisan.")
                                    onBack()
                                }
                                .onFailure { err ->
                                    showDeleteThreadDialog = false
                                    onShowMessage(repository.parseError(err))
                                }
                            isDeleting = false
                        }
                    },
                ) {
                    Text(if (isDeleting) "Brisanje…" else "Obriši sve", fontWeight = FontWeight.Bold)
                }
            },
            dismissButton = {
                TextButton(enabled = !isDeleting, onClick = { showDeleteThreadDialog = false }) {
                    Text("Otkaži")
                }
            },
        )
    }

    // Potvrda brisanja pojedinačne poruke (dugi pritisak)
    pendingDeleteMessage?.let { targetMsg ->
        AlertDialog(
            onDismissRequest = { if (!isDeleting) pendingDeleteMessage = null },
            icon = { Icon(Icons.Filled.Delete, contentDescription = null, tint = KtRed) },
            title = { Text("Obriši poruku?", fontWeight = FontWeight.Bold) },
            text = {
                Text(
                    "„${targetMsg.body.take(120)}${if (targetMsg.body.length > 120) "…" else ""}“",
                    fontSize = 13.5.sp,
                )
            },
            confirmButton = {
                TextButton(
                    enabled = !isDeleting,
                    colors = ButtonDefaults.textButtonColors(contentColor = KtRed),
                    onClick = {
                        scope.launch {
                            isDeleting = true
                            repository.deleteMessage(targetMsg.id)
                                .onSuccess {
                                    messages = messages.filterNot { it.id == targetMsg.id }
                                    pendingDeleteMessage = null
                                    onShowMessage("Poruka je obrisana.")
                                }
                                .onFailure { err ->
                                    pendingDeleteMessage = null
                                    onShowMessage(repository.parseError(err))
                                }
                            isDeleting = false
                        }
                    },
                ) {
                    Text(if (isDeleting) "Brisanje…" else "Obriši", fontWeight = FontWeight.Bold)
                }
            },
            dismissButton = {
                TextButton(enabled = !isDeleting, onClick = { pendingDeleteMessage = null }) {
                    Text("Otkaži")
                }
            },
        )
    }

    Scaffold(
        topBar = {
            Column {
                TopAppBar(
                    title = {
                        Column(
                            modifier = Modifier.clickable { onOpenAd(adId) },
                        ) {
                            Text(partnerName, fontWeight = FontWeight.Bold, fontSize = 16.sp, maxLines = 1, overflow = TextOverflow.Ellipsis)
                            if (adTitle.isNotBlank()) {
                                Text(
                                    text = adTitle,
                                    fontSize = 12.sp,
                                    color = KtGreen,
                                    maxLines = 1,
                                    overflow = TextOverflow.Ellipsis,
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
                        IconButton(onClick = { showDeleteThreadDialog = true }) {
                            Icon(
                                imageVector = Icons.Outlined.DeleteOutline,
                                contentDescription = "Obriši razgovor",
                                tint = KtRed,
                            )
                        }
                    },
                    colors = TopAppBarDefaults.topAppBarColors(containerColor = MaterialTheme.colorScheme.surface),
                )
                HorizontalDivider(color = MaterialTheme.colorScheme.outline)
            }
        },
        bottomBar = {
            Surface(
                color = MaterialTheme.colorScheme.surface,
                shadowElevation = 6.dp,
            ) {
                Column(
                    modifier = Modifier
                        .fillMaxWidth()
                        .navigationBarsPadding()
                        .imePadding(),
                ) {
                    val quickReplies = remember {
                        listOf(
                            "Da, telefon je dostupan.",
                            "Cena je fiksna.",
                            "Može lično preuzimanje ili slanje kurirskom.",
                            "Nisam zainteresovan za zamenu.",
                            "Pozovite me na broj iz oglasa.",
                        )
                    }
                    Row(
                        modifier = Modifier
                            .fillMaxWidth()
                            .horizontalScroll(rememberScrollState())
                            .padding(horizontal = 10.dp, vertical = 6.dp),
                        horizontalArrangement = Arrangement.spacedBy(6.dp),
                    ) {
                        quickReplies.forEach { reply ->
                            Surface(
                                shape = RoundedCornerShape(99.dp),
                                color = MaterialTheme.colorScheme.primaryContainer,
                                border = BorderStroke(1.dp, MaterialTheme.colorScheme.primary.copy(alpha = 0.35f)),
                                modifier = Modifier.clickable { draft = reply },
                            ) {
                                Text(
                                    text = reply,
                                    fontSize = 11.5.sp,
                                    fontWeight = FontWeight.SemiBold,
                                    color = MaterialTheme.colorScheme.onPrimaryContainer,
                                    modifier = Modifier.padding(horizontal = 10.dp, vertical = 5.dp),
                                )
                            }
                        }
                    }
                    HorizontalDivider(color = MaterialTheme.colorScheme.outline.copy(alpha = 0.5f))
                    Row(
                        modifier = Modifier
                            .fillMaxWidth()
                            .padding(horizontal = 10.dp, vertical = 8.dp),
                        verticalAlignment = Alignment.Bottom,
                        horizontalArrangement = Arrangement.spacedBy(8.dp),
                    ) {
                        OutlinedTextField(
                            value = draft,
                            onValueChange = { draft = it },
                            placeholder = { Text("Napiši poruku…") },
                            maxLines = 4,
                            shape = RoundedCornerShape(22.dp),
                            modifier = Modifier.weight(1f),
                        )
                        Surface(
                            onClick = {
                                val text = draft.trim()
                                if (text.isEmpty() || isSending) return@Surface
                                scope.launch {
                                    isSending = true
                                    repository.sendMessage(adId, partnerId, text)
                                        .onSuccess { msg ->
                                            draft = ""
                                            if (messages.none { it.id == msg.id }) {
                                                messages = messages + msg
                                                lastId = maxOf(lastId, msg.id)
                                            }
                                        }
                                        .onFailure { onShowMessage(repository.parseError(it)) }
                                    isSending = false
                                }
                            },
                            shape = CircleShape,
                            color = KtGreen,
                            modifier = Modifier.size(48.dp),
                        ) {
                            Box(contentAlignment = Alignment.Center) {
                                if (isSending) {
                                    CircularProgressIndicator(
                                        modifier = Modifier.size(20.dp),
                                        color = Color.White,
                                        strokeWidth = 2.dp,
                                    )
                                } else {
                                    Icon(
                                        imageVector = Icons.AutoMirrored.Filled.Send,
                                        contentDescription = "Pošalji",
                                        tint = Color.White,
                                        modifier = Modifier.size(20.dp),
                                    )
                                }
                            }
                        }
                    }
                }
            }
        },
    ) { padding ->
        if (isLoading) {
            Box(
                modifier = Modifier
                    .fillMaxSize()
                    .padding(padding),
                contentAlignment = Alignment.Center,
            ) { CircularProgressIndicator() }
        } else if (messages.isEmpty()) {
            Box(
                modifier = Modifier
                    .fillMaxSize()
                    .padding(padding),
                contentAlignment = Alignment.Center,
            ) {
                EmptyState(
                    title = "Započni razgovor",
                    subtitle = "Napiši prvu poruku prodavcu ispod.",
                    icon = Icons.Outlined.ChatBubbleOutline,
                )
            }
        } else {
            LazyColumn(
                state = listState,
                contentPadding = PaddingValues(12.dp),
                verticalArrangement = Arrangement.spacedBy(8.dp),
                modifier = Modifier
                    .fillMaxSize()
                    .padding(padding)
                    .background(MaterialTheme.colorScheme.background),
            ) {
                item(key = "hint") {
                    Text(
                        text = "Savet: zadrži prst na poruci da je obrišeš, ili klikni kantu gore za ceo razgovor.",
                        fontSize = 11.sp,
                        color = MaterialTheme.colorScheme.onSurfaceVariant,
                        modifier = Modifier
                            .fillMaxWidth()
                            .padding(bottom = 4.dp),
                    )
                }
                items(messages, key = { it.id }) { msg ->
                    Row(
                        modifier = Modifier.fillMaxWidth(),
                        horizontalArrangement = if (msg.mine) Arrangement.End else Arrangement.Start,
                    ) {
                        Surface(
                            color = if (msg.mine) MaterialTheme.colorScheme.primaryContainer else MaterialTheme.colorScheme.surface,
                            shape = RoundedCornerShape(
                                topStart = 14.dp,
                                topEnd = 14.dp,
                                bottomStart = if (msg.mine) 14.dp else 4.dp,
                                bottomEnd = if (msg.mine) 4.dp else 14.dp,
                            ),
                            border = if (msg.mine) BorderStroke(1.dp, MaterialTheme.colorScheme.primary.copy(alpha = 0.25f)) else BorderStroke(1.dp, MaterialTheme.colorScheme.outline),
                            modifier = Modifier
                                .widthIn(max = 290.dp)
                                .combinedClickable(
                                    onClick = {},
                                    onLongClick = { pendingDeleteMessage = msg },
                                ),
                        ) {
                            Column(
                                modifier = Modifier.padding(horizontal = 12.dp, vertical = 8.dp),
                                verticalArrangement = Arrangement.spacedBy(3.dp),
                            ) {
                                Text(
                                    text = msg.body,
                                    fontSize = 14.5.sp,
                                    lineHeight = 20.sp,
                                    color = MaterialTheme.colorScheme.onSurface,
                                )
                                Text(
                                    text = msg.relative,
                                    fontSize = 10.5.sp,
                                    color = MaterialTheme.colorScheme.onSurfaceVariant,
                                    modifier = Modifier.align(Alignment.End),
                                )
                            }
                        }
                    }
                }
            }
        }
    }
}
