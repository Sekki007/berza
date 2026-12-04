package rs.kupitelefon.app.ui.screens

import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.background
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
import androidx.compose.foundation.layout.imePadding
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.layout.widthIn
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.lazy.rememberLazyListState
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.ArrowBack
import androidx.compose.material.icons.automirrored.filled.Send
import androidx.compose.material.icons.filled.AccountBalanceWallet
import androidx.compose.material.icons.filled.CheckCircle
import androidx.compose.material.icons.filled.ContentPaste
import androidx.compose.material.icons.filled.Lock
import androidx.compose.material.icons.filled.Person
import androidx.compose.material.icons.filled.QrCodeScanner
import androidx.compose.material.icons.filled.Refresh
import androidx.compose.material.icons.filled.SupportAgent
import androidx.compose.material3.Button
import androidx.compose.material3.ButtonDefaults
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.Checkbox
import androidx.compose.material3.CheckboxDefaults
import androidx.compose.material3.CircularProgressIndicator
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
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.platform.LocalClipboardManager
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.input.PasswordVisualTransformation
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import kotlinx.coroutines.delay
import kotlinx.coroutines.launch
import rs.kupitelefon.app.data.model.ImeiCheckResponse
import rs.kupitelefon.app.data.model.ImeiServiceItem
import rs.kupitelefon.app.data.model.SupportMessage
import rs.kupitelefon.app.data.model.WalletResponse
import rs.kupitelefon.app.data.repository.KupiTelefonRepository
import rs.kupitelefon.app.ui.components.ErrorState
import rs.kupitelefon.app.ui.theme.KtGreen
import rs.kupitelefon.app.ui.theme.KtGreenSoft
import rs.kupitelefon.app.ui.theme.KtSemanticColors
import rs.kupitelefon.app.ui.theme.KtYellow

// =========================================================================
// 1. LIVE CHAT SA PODRŠKOM (ADMINOM)
// =========================================================================

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun SupportChatScreen(
    repository: KupiTelefonRepository,
    onBack: () -> Unit,
    onShowMessage: (String) -> Unit,
) {
    val scope = rememberCoroutineScope()
    val listState = rememberLazyListState()
    var messages by remember { mutableStateOf<List<SupportMessage>>(emptyList()) }
    var selectedTopic by remember { mutableStateOf("Opšta podrška") }
    var draft by remember { mutableStateOf("") }
    var isLoading by remember { mutableStateOf(true) }
    var isSending by remember { mutableStateOf(false) }
    var error by remember { mutableStateOf<String?>(null) }

    val topics = listOf("Opšta podrška", "Problem sa oglasom", "Krediti / uplata", "Prijava korisnika")

    suspend fun refresh(markRead: Int = 1) {
        repository.getSupportThread(markRead)
            .onSuccess { res ->
                res.thread?.let { t ->
                    messages = t.messages
                    if (t.topic.isNotBlank()) selectedTopic = t.topic
                }
                error = null
            }
            .onFailure {
                if (messages.isEmpty()) error = repository.parseError(it)
            }
    }

    LaunchedEffect(Unit) {
        isLoading = true
        refresh(1)
        isLoading = false
        while (true) {
            delay(3500)
            refresh(1)
        }
    }

    LaunchedEffect(messages.size) {
        if (messages.isNotEmpty()) {
            listState.animateScrollToItem(messages.size - 1)
        }
    }

    Scaffold(
        topBar = {
            TopAppBar(
                title = {
                    Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                        Icon(Icons.Filled.SupportAgent, contentDescription = null, tint = KtGreen)
                        Column {
                            Text("KupiTelefon Podrška", fontWeight = FontWeight.Bold, fontSize = 16.sp)
                            Text("Live chat sa administratorom", fontSize = 11.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                        }
                    }
                },
                navigationIcon = {
                    IconButton(onClick = onBack) {
                        Icon(Icons.AutoMirrored.Filled.ArrowBack, contentDescription = "Nazad")
                    }
                },
                actions = {
                    IconButton(onClick = { scope.launch { refresh(1) } }) {
                        Icon(Icons.Filled.Refresh, contentDescription = "Osveži")
                    }
                },
            )
        },
        bottomBar = {
            Surface(
                tonalElevation = 3.dp,
                color = MaterialTheme.colorScheme.surface,
                modifier = Modifier.imePadding(),
            ) {
                Column(modifier = Modifier.padding(10.dp), verticalArrangement = Arrangement.spacedBy(6.dp)) {
                    Row(
                        modifier = Modifier.horizontalScroll(rememberScrollState()),
                        horizontalArrangement = Arrangement.spacedBy(6.dp),
                    ) {
                        topics.forEach { t ->
                            val selected = selectedTopic == t
                            Surface(
                                shape = RoundedCornerShape(99.dp),
                                color = if (selected) KtGreen else MaterialTheme.colorScheme.surfaceVariant,
                                modifier = Modifier.clickable { selectedTopic = t },
                            ) {
                                Text(
                                    text = t,
                                    fontSize = 11.5.sp,
                                    fontWeight = FontWeight.SemiBold,
                                    color = if (selected) Color.White else MaterialTheme.colorScheme.onSurfaceVariant,
                                    modifier = Modifier.padding(horizontal = 10.dp, vertical = 5.dp),
                                )
                            }
                        }
                    }
                    Row(
                        verticalAlignment = Alignment.CenterVertically,
                        horizontalArrangement = Arrangement.spacedBy(8.dp),
                    ) {
                        OutlinedTextField(
                            value = draft,
                            onValueChange = { draft = it },
                            placeholder = { Text("Napiši poruku podršci…") },
                            maxLines = 4,
                            shape = RoundedCornerShape(12.dp),
                            colors = OutlinedTextFieldDefaults.colors(focusedBorderColor = KtGreen),
                            modifier = Modifier.weight(1f),
                        )
                        Button(
                            onClick = {
                                val text = draft.trim()
                                if (text.isBlank() || isSending) return@Button
                                scope.launch {
                                    isSending = true
                                    repository.sendSupportMessage(text, selectedTopic)
                                        .onSuccess { res ->
                                            draft = ""
                                            res.thread?.let { messages = it.messages }
                                        }
                                        .onFailure { onShowMessage(repository.parseError(it)) }
                                    isSending = false
                                }
                            },
                            enabled = draft.isNotBlank() && !isSending,
                            colors = ButtonDefaults.buttonColors(containerColor = KtGreen, contentColor = Color.White),
                            shape = RoundedCornerShape(12.dp),
                            contentPadding = PaddingValues(horizontal = 14.dp, vertical = 14.dp),
                        ) {
                            if (isSending) {
                                CircularProgressIndicator(modifier = Modifier.size(18.dp), strokeWidth = 2.dp, color = Color.White)
                            } else {
                                Icon(Icons.AutoMirrored.Filled.Send, contentDescription = "Pošalji")
                            }
                        }
                    }
                }
            }
        },
    ) { padding ->
        when {
            isLoading -> Box(Modifier.fillMaxSize().padding(padding), contentAlignment = Alignment.Center) {
                CircularProgressIndicator(color = KtGreen)
            }
            error != null -> ErrorState(message = error!!, onRetry = { scope.launch { refresh(1) } }, modifier = Modifier.padding(padding))
            messages.isEmpty() -> Box(
                Modifier.fillMaxSize().padding(padding).padding(24.dp),
                contentAlignment = Alignment.Center,
            ) {
                Card(
                    shape = RoundedCornerShape(16.dp),
                    colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
                    border = BorderStroke(1.dp, MaterialTheme.colorScheme.outline),
                ) {
                    Column(
                        modifier = Modifier.padding(20.dp),
                        horizontalAlignment = Alignment.CenterHorizontally,
                        verticalArrangement = Arrangement.spacedBy(8.dp),
                    ) {
                        Icon(Icons.Filled.SupportAgent, contentDescription = null, tint = KtGreen, modifier = Modifier.size(40.dp))
                        Text("Tu smo da pomognemo!", fontWeight = FontWeight.ExtraBold, fontSize = 16.sp)
                        Text(
                            "Izaberi temu ispod i napiši poruku administratoru. Odgovor stiže direktno ovde i kao push obaveštenje.",
                            fontSize = 13.sp,
                            color = MaterialTheme.colorScheme.onSurfaceVariant,
                        )
                    }
                }
            }
            else -> LazyColumn(
                state = listState,
                contentPadding = PaddingValues(12.dp),
                verticalArrangement = Arrangement.spacedBy(8.dp),
                modifier = Modifier
                    .fillMaxSize()
                    .padding(padding)
                    .background(MaterialTheme.colorScheme.background),
            ) {
                items(messages, key = { it.id }) { m ->
                    val isUser = m.sender != "admin"
                    Box(
                        modifier = Modifier.fillMaxWidth(),
                        contentAlignment = if (isUser) Alignment.CenterEnd else Alignment.CenterStart,
                    ) {
                        Surface(
                            shape = RoundedCornerShape(14.dp),
                            color = if (isUser) KtGreen else MaterialTheme.colorScheme.surface,
                            border = if (isUser) null else BorderStroke(1.dp, MaterialTheme.colorScheme.outline),
                            modifier = Modifier.widthIn(max = 290.dp),
                        ) {
                            Column(modifier = Modifier.padding(horizontal = 12.dp, vertical = 8.dp)) {
                                if (!isUser) {
                                    Text("Admin podrška", fontSize = 11.sp, fontWeight = FontWeight.Bold, color = KtGreen)
                                }
                                Text(
                                    text = m.text,
                                    fontSize = 14.sp,
                                    color = if (isUser) Color.White else MaterialTheme.colorScheme.onSurface,
                                )
                                if (m.createdAt.isNotBlank()) {
                                    Text(
                                        text = m.createdAt.takeLast(8).take(5),
                                        fontSize = 10.sp,
                                        color = if (isUser) Color.White.copy(alpha = 0.75f) else MaterialTheme.colorScheme.onSurfaceVariant,
                                        modifier = Modifier.align(Alignment.End).padding(top = 2.dp),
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

// =========================================================================
// 2. NATIVNA PROVERA IMEI BROJA
// =========================================================================

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun ImeiCheckScreen(
    repository: KupiTelefonRepository,
    onBack: () -> Unit,
    onShowMessage: (String) -> Unit,
) {
    val scope = rememberCoroutineScope()
    val clipboard = LocalClipboardManager.current
    var imeiInput by remember { mutableStateOf("") }
    var services by remember { mutableStateOf<List<ImeiServiceItem>>(emptyList()) }
    var selectedKeys by remember { mutableStateOf<Set<String>>(emptySet()) }
    var freeRemaining by remember { mutableStateOf(0) }
    var userCredits by remember { mutableStateOf(0) }
    var isChecking by remember { mutableStateOf(false) }
    var result by remember { mutableStateOf<ImeiCheckResponse?>(null) }

    LaunchedEffect(Unit) {
        repository.getImeiConfig().onSuccess { res ->
            services = res.services
            freeRemaining = res.freeRemaining
            userCredits = res.userCredits
        }
    }

    val cleanDigits = imeiInput.filter { it.isDigit() }.take(15)

    Scaffold(
        topBar = {
            TopAppBar(
                title = { Text("Provera IMEI broja", fontWeight = FontWeight.Bold) },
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
                .verticalScroll(rememberScrollState())
                .padding(14.dp),
            verticalArrangement = Arrangement.spacedBy(12.dp),
        ) {
            Card(
                shape = RoundedCornerShape(16.dp),
                colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
                border = BorderStroke(1.dp, MaterialTheme.colorScheme.outline),
            ) {
                Column(modifier = Modifier.padding(14.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
                    Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                        Icon(Icons.Filled.QrCodeScanner, contentDescription = null, tint = KtGreen)
                        Text("Unesi 15-cifreni IMEI (*#06#)", fontWeight = FontWeight.Bold, fontSize = 15.sp)
                    }
                    OutlinedTextField(
                        value = cleanDigits,
                        onValueChange = { imeiInput = it.filter { ch -> ch.isDigit() }.take(15) },
                        label = { Text("IMEI broj (${cleanDigits.length}/15)") },
                        keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
                        singleLine = true,
                        trailingIcon = {
                            IconButton(onClick = {
                                val clip = clipboard.getText()?.text.orEmpty().filter { it.isDigit() }.take(15)
                                if (clip.isNotBlank()) imeiInput = clip
                            }) {
                                Icon(Icons.Filled.ContentPaste, contentDescription = "Nalepi", tint = KtGreen)
                            }
                        },
                        shape = RoundedCornerShape(12.dp),
                        colors = OutlinedTextFieldDefaults.colors(focusedBorderColor = KtGreen, focusedLabelColor = KtGreen),
                        modifier = Modifier.fillMaxWidth(),
                    )

                    if (services.isNotEmpty()) {
                        Text(
                            "Dodatne provere (besplatno preostalo: $freeRemaining · krediti: $userCredits din):",
                            fontSize = 12.sp,
                            color = MaterialTheme.colorScheme.onSurfaceVariant,
                        )
                        services.forEach { s ->
                            val checked = s.key in selectedKeys
                            Row(
                                verticalAlignment = Alignment.CenterVertically,
                                modifier = Modifier
                                    .fillMaxWidth()
                                    .clickable {
                                        selectedKeys = if (checked) selectedKeys - s.key else selectedKeys + s.key
                                    },
                            ) {
                                Checkbox(
                                    checked = checked,
                                    onCheckedChange = {
                                        selectedKeys = if (checked) selectedKeys - s.key else selectedKeys + s.key
                                    },
                                    colors = CheckboxDefaults.colors(checkedColor = KtGreen),
                                )
                                Text(
                                    text = "${s.label} (${if (s.din > 0) "${s.din} din" else "${s.credits} kr"})",
                                    fontSize = 13.sp,
                                )
                            }
                        }
                    }

                    Button(
                        onClick = {
                            if (cleanDigits.length != 15) {
                                onShowMessage("Unesi tačno 15 cifara IMEI broja.")
                                return@Button
                            }
                            scope.launch {
                                isChecking = true
                                repository.checkImei(cleanDigits, selectedKeys.toList())
                                    .onSuccess { res ->
                                        result = res
                                        freeRemaining = res.freeRemaining
                                        userCredits = res.userCredits
                                    }
                                    .onFailure { onShowMessage(repository.parseError(it)) }
                                isChecking = false
                            }
                        },
                        enabled = !isChecking && cleanDigits.length == 15,
                        colors = ButtonDefaults.buttonColors(containerColor = KtGreen, contentColor = Color.White),
                        shape = RoundedCornerShape(12.dp),
                        modifier = Modifier.fillMaxWidth(),
                    ) {
                        if (isChecking) {
                            CircularProgressIndicator(modifier = Modifier.size(18.dp), strokeWidth = 2.dp, color = Color.White)
                            Spacer(Modifier.width(8.dp))
                        }
                        Text("Proveri IMEI", fontWeight = FontWeight.Bold)
                    }
                }
            }

            result?.result?.let { r ->
                Card(
                    shape = RoundedCornerShape(16.dp),
                    colors = CardDefaults.cardColors(containerColor = KtGreenSoft.copy(alpha = 0.45f)),
                    border = BorderStroke(1.dp, KtGreen.copy(alpha = 0.5f)),
                ) {
                    Column(modifier = Modifier.padding(14.dp), verticalArrangement = Arrangement.spacedBy(6.dp)) {
                        Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                            Icon(Icons.Filled.CheckCircle, contentDescription = null, tint = KtGreen)
                            Text("Rezultat provere", fontWeight = FontWeight.ExtraBold, fontSize = 15.sp)
                        }
                        if (r.brand.isNotBlank()) Text("Brend: ${r.brand}", fontWeight = FontWeight.SemiBold)
                        if (r.name.isNotBlank()) Text("Model: ${r.name}", fontWeight = FontWeight.SemiBold)
                        if (r.model.isNotBlank() && r.model != r.name) Text("Oznaka: ${r.model}")
                        if (r.tac.isNotBlank()) Text("TAC: ${r.tac}", fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                        result?.billingInfo?.let { Text(it, fontSize = 12.sp, color = KtGreen, fontWeight = FontWeight.SemiBold) }
                        result?.extendedError?.let { Text(it, fontSize = 12.sp, color = MaterialTheme.colorScheme.error) }
                        result?.extended?.forEach { (k, v) ->
                            HorizontalDivider(color = MaterialTheme.colorScheme.outline.copy(alpha = 0.4f))
                            Text("$k: $v", fontSize = 13.sp)
                        }
                    }
                }
            }
        }
    }
}

// =========================================================================
// 3. NATIVNA PODEŠAVANJA PROFILA I LOZINKE
// =========================================================================

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun ProfileSettingsScreen(
    repository: KupiTelefonRepository,
    onBack: () -> Unit,
    onShowMessage: (String) -> Unit,
) {
    val scope = rememberCoroutineScope()
    var isLoading by remember { mutableStateOf(true) }
    var isSaving by remember { mutableStateOf(false) }
    var isSavingPass by remember { mutableStateOf(false) }
    var error by remember { mutableStateOf<String?>(null) }

    var fullName by remember { mutableStateOf("") }
    var phone by remember { mutableStateOf("") }
    var location by remember { mutableStateOf("") }
    var shopName by remember { mutableStateOf("") }
    var shopBio by remember { mutableStateOf("") }

    var currentPassword by remember { mutableStateOf("") }
    var newPassword by remember { mutableStateOf("") }
    var confirmPassword by remember { mutableStateOf("") }

    fun load() {
        scope.launch {
            isLoading = true
            error = null
            repository.getProfile()
                .onSuccess { res ->
                    res.profile?.let { p ->
                        fullName = p.fullName
                        phone = p.phone
                        location = p.location
                        shopName = p.shopName
                        shopBio = p.shopBio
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
                title = { Text("Podešavanja profila", fontWeight = FontWeight.Bold) },
                navigationIcon = {
                    IconButton(onClick = onBack) {
                        Icon(Icons.AutoMirrored.Filled.ArrowBack, contentDescription = "Nazad")
                    }
                },
            )
        },
    ) { padding ->
        when {
            isLoading -> Box(Modifier.fillMaxSize().padding(padding), contentAlignment = Alignment.Center) {
                CircularProgressIndicator(color = KtGreen)
            }
            error != null -> ErrorState(message = error!!, onRetry = ::load, modifier = Modifier.padding(padding))
            else -> Column(
                modifier = Modifier
                    .fillMaxSize()
                    .padding(padding)
                    .verticalScroll(rememberScrollState())
                    .padding(14.dp),
                verticalArrangement = Arrangement.spacedBy(14.dp),
            ) {
                Card(
                    shape = RoundedCornerShape(16.dp),
                    colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
                    border = BorderStroke(1.dp, MaterialTheme.colorScheme.outline),
                ) {
                    Column(modifier = Modifier.padding(14.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
                        Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                            Icon(Icons.Filled.Person, contentDescription = null, tint = KtGreen)
                            Text("Lični podaci i izlog", fontWeight = FontWeight.ExtraBold, fontSize = 15.sp)
                        }
                        OutlinedTextField(
                            value = fullName,
                            onValueChange = { fullName = it },
                            label = { Text("Ime i prezime") },
                            singleLine = true,
                            shape = RoundedCornerShape(12.dp),
                            colors = OutlinedTextFieldDefaults.colors(focusedBorderColor = KtGreen),
                            modifier = Modifier.fillMaxWidth(),
                        )
                        OutlinedTextField(
                            value = phone,
                            onValueChange = { phone = it },
                            label = { Text("Telefon (npr. 06x xxx xxxx)") },
                            keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Phone),
                            singleLine = true,
                            shape = RoundedCornerShape(12.dp),
                            colors = OutlinedTextFieldDefaults.colors(focusedBorderColor = KtGreen),
                            modifier = Modifier.fillMaxWidth(),
                        )
                        OutlinedTextField(
                            value = location,
                            onValueChange = { location = it },
                            label = { Text("Grad / lokacija") },
                            singleLine = true,
                            shape = RoundedCornerShape(12.dp),
                            colors = OutlinedTextFieldDefaults.colors(focusedBorderColor = KtGreen),
                            modifier = Modifier.fillMaxWidth(),
                        )
                        OutlinedTextField(
                            value = shopName,
                            onValueChange = { shopName = it },
                            label = { Text("Naziv izloga / prodavnice") },
                            singleLine = true,
                            shape = RoundedCornerShape(12.dp),
                            colors = OutlinedTextFieldDefaults.colors(focusedBorderColor = KtGreen),
                            modifier = Modifier.fillMaxWidth(),
                        )
                        OutlinedTextField(
                            value = shopBio,
                            onValueChange = { shopBio = it },
                            label = { Text("Opis izloga") },
                            maxLines = 3,
                            shape = RoundedCornerShape(12.dp),
                            colors = OutlinedTextFieldDefaults.colors(focusedBorderColor = KtGreen),
                            modifier = Modifier.fillMaxWidth(),
                        )
                        Button(
                            onClick = {
                                scope.launch {
                                    isSaving = true
                                    repository.saveProfileSettings(fullName, phone, location, shopName, shopBio)
                                        .onSuccess { onShowMessage(it.message ?: "Profil je sačuvan.") }
                                        .onFailure { onShowMessage(repository.parseError(it)) }
                                    isSaving = false
                                }
                            },
                            enabled = !isSaving,
                            colors = ButtonDefaults.buttonColors(containerColor = KtGreen, contentColor = Color.White),
                            shape = RoundedCornerShape(12.dp),
                            modifier = Modifier.fillMaxWidth(),
                        ) {
                            if (isSaving) {
                                CircularProgressIndicator(modifier = Modifier.size(16.dp), strokeWidth = 2.dp, color = Color.White)
                                Spacer(Modifier.width(8.dp))
                            }
                            Text("Sačuvaj profil", fontWeight = FontWeight.Bold)
                        }
                    }
                }

                Card(
                    shape = RoundedCornerShape(16.dp),
                    colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
                    border = BorderStroke(1.dp, MaterialTheme.colorScheme.outline),
                ) {
                    Column(modifier = Modifier.padding(14.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
                        Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                            Icon(Icons.Filled.Lock, contentDescription = null, tint = KtGreen)
                            Text("Promena lozinke", fontWeight = FontWeight.ExtraBold, fontSize = 15.sp)
                        }
                        OutlinedTextField(
                            value = currentPassword,
                            onValueChange = { currentPassword = it },
                            label = { Text("Trenutna lozinka") },
                            visualTransformation = PasswordVisualTransformation(),
                            singleLine = true,
                            shape = RoundedCornerShape(12.dp),
                            colors = OutlinedTextFieldDefaults.colors(focusedBorderColor = KtGreen),
                            modifier = Modifier.fillMaxWidth(),
                        )
                        OutlinedTextField(
                            value = newPassword,
                            onValueChange = { newPassword = it },
                            label = { Text("Nova lozinka (min 6 karaktera)") },
                            visualTransformation = PasswordVisualTransformation(),
                            singleLine = true,
                            shape = RoundedCornerShape(12.dp),
                            colors = OutlinedTextFieldDefaults.colors(focusedBorderColor = KtGreen),
                            modifier = Modifier.fillMaxWidth(),
                        )
                        OutlinedTextField(
                            value = confirmPassword,
                            onValueChange = { confirmPassword = it },
                            label = { Text("Potvrdi novu lozinku") },
                            visualTransformation = PasswordVisualTransformation(),
                            singleLine = true,
                            shape = RoundedCornerShape(12.dp),
                            colors = OutlinedTextFieldDefaults.colors(focusedBorderColor = KtGreen),
                            modifier = Modifier.fillMaxWidth(),
                        )
                        OutlinedButton(
                            onClick = {
                                scope.launch {
                                    isSavingPass = true
                                    repository.changePassword(currentPassword, newPassword, confirmPassword)
                                        .onSuccess {
                                            currentPassword = ""
                                            newPassword = ""
                                            confirmPassword = ""
                                            onShowMessage(it.message ?: "Lozinka je promenjena.")
                                        }
                                        .onFailure { onShowMessage(repository.parseError(it)) }
                                    isSavingPass = false
                                }
                            },
                            enabled = !isSavingPass && currentPassword.isNotBlank() && newPassword.length >= 6,
                            shape = RoundedCornerShape(12.dp),
                            modifier = Modifier.fillMaxWidth(),
                        ) {
                            Text("Promeni lozinku", fontWeight = FontWeight.Bold)
                        }
                    }
                }
            }
        }
    }
}

// =========================================================================
// 4. NATIVNI NOVČANIK I KREDITI
// =========================================================================

@OptIn(ExperimentalMaterial3Api::class, ExperimentalLayoutApi::class)
@Composable
fun WalletScreen(
    repository: KupiTelefonRepository,
    onBack: () -> Unit,
    onShowMessage: (String) -> Unit,
) {
    val scope = rememberCoroutineScope()
    var wallet by remember { mutableStateOf<WalletResponse?>(null) }
    var isLoading by remember { mutableStateOf(true) }
    var isRequesting by remember { mutableStateOf(false) }
    var error by remember { mutableStateOf<String?>(null) }

    fun load() {
        scope.launch {
            isLoading = true
            error = null
            repository.getWallet()
                .onSuccess { wallet = it }
                .onFailure { error = repository.parseError(it) }
            isLoading = false
        }
    }

    LaunchedEffect(Unit) { load() }

    Scaffold(
        topBar = {
            TopAppBar(
                title = { Text("Novčanik i krediti", fontWeight = FontWeight.Bold) },
                navigationIcon = {
                    IconButton(onClick = onBack) {
                        Icon(Icons.AutoMirrored.Filled.ArrowBack, contentDescription = "Nazad")
                    }
                },
            )
        },
    ) { padding ->
        when {
            isLoading -> Box(Modifier.fillMaxSize().padding(padding), contentAlignment = Alignment.Center) {
                CircularProgressIndicator(color = KtGreen)
            }
            error != null -> ErrorState(message = error!!, onRetry = ::load, modifier = Modifier.padding(padding))
            else -> {
                val w = wallet ?: WalletResponse()
                LazyColumn(
                    contentPadding = PaddingValues(14.dp),
                    verticalArrangement = Arrangement.spacedBy(12.dp),
                    modifier = Modifier.fillMaxSize().padding(padding),
                ) {
                    item(key = "balance") {
                        Surface(
                            shape = RoundedCornerShape(16.dp),
                            color = KtSemanticColors.amberContainer(),
                            border = BorderStroke(1.dp, KtYellow.copy(alpha = 0.6f)),
                            modifier = Modifier.fillMaxWidth(),
                        ) {
                            Row(
                                modifier = Modifier.padding(16.dp),
                                verticalAlignment = Alignment.CenterVertically,
                                horizontalArrangement = Arrangement.spacedBy(12.dp),
                            ) {
                                Icon(Icons.Filled.AccountBalanceWallet, contentDescription = null, tint = Color(0xFFB45309), modifier = Modifier.size(32.dp))
                                Column {
                                    Text("Trenutno stanje", fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                                    Text("${w.balance} ${w.currencyLabel}", fontWeight = FontWeight.ExtraBold, fontSize = 22.sp)
                                }
                            }
                        }
                    }

                    if (w.creditsEnabled && w.topupAmounts.isNotEmpty()) {
                        item(key = "topup") {
                            Card(
                                shape = RoundedCornerShape(16.dp),
                                colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
                                border = BorderStroke(1.dp, MaterialTheme.colorScheme.outline),
                            ) {
                                Column(modifier = Modifier.padding(14.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
                                    Text("Dopuni kredite", fontWeight = FontWeight.ExtraBold, fontSize = 15.sp)
                                    if (w.paymentInfo.isNotBlank()) {
                                        Text(w.paymentInfo, fontSize = 12.5.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                                    }
                                    FlowRow(
                                        horizontalArrangement = Arrangement.spacedBy(8.dp),
                                        verticalArrangement = Arrangement.spacedBy(8.dp),
                                    ) {
                                        w.topupAmounts.forEach { amt ->
                                            Button(
                                                onClick = {
                                                    scope.launch {
                                                        isRequesting = true
                                                        repository.requestCreditDeposit(amt)
                                                            .onSuccess {
                                                                wallet = it
                                                                onShowMessage(it.message ?: "Zahtev je poslat.")
                                                            }
                                                            .onFailure { onShowMessage(repository.parseError(it)) }
                                                        isRequesting = false
                                                    }
                                                },
                                                enabled = !isRequesting,
                                                colors = ButtonDefaults.buttonColors(containerColor = KtGreen, contentColor = Color.White),
                                                shape = RoundedCornerShape(10.dp),
                                            ) {
                                                Text("+$amt ${w.currencyLabel}", fontWeight = FontWeight.Bold)
                                            }
                                        }
                                    }
                                }
                            }
                        }
                    }

                    if (w.deposits.isNotEmpty()) {
                        item(key = "dep_title") {
                            Text("Zahtevi za dopunu", fontWeight = FontWeight.Bold, fontSize = 14.sp)
                        }
                        items(w.deposits, key = { "dep_${it.id}" }) { d ->
                            Card(
                                shape = RoundedCornerShape(12.dp),
                                colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
                                border = BorderStroke(1.dp, MaterialTheme.colorScheme.outline),
                            ) {
                                Row(
                                    modifier = Modifier.fillMaxWidth().padding(12.dp),
                                    horizontalArrangement = Arrangement.SpaceBetween,
                                ) {
                                    Column {
                                        Text("${d.amount} ${w.currencyLabel}", fontWeight = FontWeight.Bold)
                                        if (d.reference.isNotBlank()) Text("Poziv: ${d.reference}", fontSize = 11.5.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                                    }
                                    Text(
                                        text = d.status.uppercase(),
                                        fontSize = 11.5.sp,
                                        fontWeight = FontWeight.Bold,
                                        color = if (d.status == "approved") KtGreen else Color(0xFFB45309),
                                    )
                                }
                            }
                        }
                    }

                    item(key = "tx_title") {
                        Text("Istorija transakcija", fontWeight = FontWeight.Bold, fontSize = 14.sp)
                    }
                    if (w.transactions.isEmpty()) {
                        item(key = "tx_empty") {
                            Text("Još nema transakcija.", fontSize = 13.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                        }
                    } else {
                        items(w.transactions, key = { "tx_${it.id}" }) { tx ->
                            Card(
                                shape = RoundedCornerShape(12.dp),
                                colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
                                border = BorderStroke(1.dp, MaterialTheme.colorScheme.outline),
                            ) {
                                Row(
                                    modifier = Modifier.fillMaxWidth().padding(12.dp),
                                    horizontalArrangement = Arrangement.SpaceBetween,
                                    verticalAlignment = Alignment.CenterVertically,
                                ) {
                                    Column(modifier = Modifier.weight(1f)) {
                                        Text(tx.note.ifBlank { tx.type }, fontWeight = FontWeight.SemiBold, fontSize = 13.5.sp)
                                        Text(tx.createdAt, fontSize = 11.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                                    }
                                    Text(
                                        text = (if (tx.amount > 0) "+" else "") + "${tx.amount} ${w.currencyLabel}",
                                        fontWeight = FontWeight.Bold,
                                        color = if (tx.amount >= 0) KtGreen else MaterialTheme.colorScheme.error,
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
