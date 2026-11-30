package rs.kupitelefon.app.ui.screens

import android.net.Uri
import androidx.activity.compose.rememberLauncherForActivityResult
import androidx.activity.result.PickVisualMediaRequest
import androidx.activity.result.contract.ActivityResultContracts
import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.background
import androidx.compose.foundation.horizontalScroll
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.AddAPhoto
import androidx.compose.material.icons.filled.Close
import androidx.compose.material.icons.filled.Lock
import androidx.compose.material.icons.filled.PhotoLibrary
import androidx.compose.material3.Button
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.Checkbox
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.FilterChip
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Slider
import androidx.compose.material3.Switch
import androidx.compose.material3.Text
import androidx.compose.material3.TopAppBar
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableFloatStateOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.core.content.FileProvider
import coil.compose.AsyncImage
import kotlinx.coroutines.launch
import rs.kupitelefon.app.data.repository.KupiTelefonRepository
import rs.kupitelefon.app.ui.components.EmptyState
import java.io.File
import kotlin.math.roundToInt

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun CreateAdScreen(
    repository: KupiTelefonRepository,
    onRequireLogin: () -> Unit,
    onAdPublished: (Int) -> Unit,
    onShowMessage: (String) -> Unit,
) {
    val context = LocalContext.current
    val scope = rememberCoroutineScope()
    val currentUser by repository.currentUser.collectAsState()

    var submitToken by remember { mutableStateOf("") }
    var brands by remember { mutableStateOf(listOf("Apple", "Samsung", "Xiaomi", "Huawei", "Honor", "Google", "OnePlus", "Motorola")) }
    var cities by remember { mutableStateOf(listOf("Beograd", "Novi Sad", "Niš", "Kragujevac", "Subotica", "Čačak", "Pančevo", "Zrenjanin")) }
    var storages by remember { mutableStateOf(listOf("64GB", "128GB", "256GB", "512GB", "1TB")) }
    var conditions by remember { mutableStateOf(listOf("Novo", "Kao novo", "Polovno", "Oštećeno/Za delove")) }

    var adType by remember { mutableStateOf("telefon") }
    var listingType by remember { mutableStateOf("sell") }
    var brand by remember { mutableStateOf("") }
    var model by remember { mutableStateOf("") }
    var storage by remember { mutableStateOf("") }
    var condition by remember { mutableStateOf("Polovno") }
    var batteryUnknown by remember { mutableStateOf(true) }
    var batterySlider by remember { mutableFloatStateOf(90f) }
    var title by remember { mutableStateOf("") }
    var titleEditedManually by remember { mutableStateOf(false) }
    var price by remember { mutableStateOf("") }
    var priceOpen by remember { mutableStateOf(false) }
    var location by remember { mutableStateOf(currentUser?.location.orEmpty()) }
    var contactPhone by remember { mutableStateOf("") }
    var description by remember { mutableStateOf("") }
    var selectedImages by remember { mutableStateOf<List<Uri>>(emptyList()) }
    var pendingCameraUri by remember { mutableStateOf<Uri?>(null) }

    var isBootstrapping by remember { mutableStateOf(false) }
    var isSubmitting by remember { mutableStateOf(false) }

    // Auto-compose title if user hasn't manually overridden it
    LaunchedEffect(adType, brand, model, storage, condition, batteryUnknown, batterySlider, titleEditedManually) {
        if (titleEditedManually) return@LaunchedEffect
        if (adType == "telefon") {
            val parts = mutableListOf<String>()
            if (brand.isNotBlank() && !model.lowercase().startsWith(brand.lowercase())) parts.add(brand)
            if (model.isNotBlank()) parts.add(model)
            if (storage.isNotBlank() && !model.lowercase().contains(storage.lowercase())) parts.add(storage)
            if (!batteryUnknown) parts.add("BH ${batterySlider.roundToInt()}%")
            val base = parts.joinToString(" ").trim()
            title = if (base.isNotBlank() && condition.isNotBlank()) "$base – $condition" else base
        }
    }

    LaunchedEffect(currentUser?.id) {
        if (currentUser != null) {
            isBootstrapping = true
            repository.getCreateAdBootstrap()
                .onSuccess { res ->
                    submitToken = res.adSubmitToken
                    if (res.brands.isNotEmpty()) brands = res.brands
                    if (res.cities.isNotEmpty()) cities = res.cities
                    if (res.storages.isNotEmpty()) storages = res.storages
                    if (res.conditions.isNotEmpty()) conditions = res.conditions
                    if (location.isBlank() && !currentUser?.location.isNullOrBlank()) {
                        location = currentUser!!.location
                    }
                }
            isBootstrapping = false
        }
    }

    val galleryPicker = rememberLauncherForActivityResult(
        contract = ActivityResultContracts.PickMultipleVisualMedia(maxItems = 8)
    ) { uris ->
        if (uris.isNotEmpty()) {
            selectedImages = (selectedImages + uris).distinct().take(8)
        }
    }

    val cameraLauncher = rememberLauncherForActivityResult(
        contract = ActivityResultContracts.TakePicture()
    ) { success ->
        val uri = pendingCameraUri
        if (success && uri != null) {
            selectedImages = (selectedImages + uri).take(8)
        }
        pendingCameraUri = null
    }

    fun launchCamera() {
        runCatching {
            val dir = File(context.cacheDir, "camera").apply { mkdirs() }
            val file = File(dir, "capture_${System.currentTimeMillis()}.jpg")
            val uri = FileProvider.getUriForFile(context, "${context.packageName}.fileprovider", file)
            pendingCameraUri = uri
            cameraLauncher.launch(uri)
        }.onFailure {
            onShowMessage("Nije moguće pokrenuti kameru.")
        }
    }

    Scaffold(
        topBar = {
            TopAppBar(
                title = { Text("Postavi oglas", fontWeight = FontWeight.Bold) },
            )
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
                    title = "Prijavi se da postaviš oglas",
                    subtitle = "Objava oglasa na KupiTelefon je besplatna. Prijavi se ili napravi nalog za 30 sekundi.",
                    icon = Icons.Filled.Lock,
                    actionLabel = "Prijavi se / Registruj se",
                    onAction = onRequireLogin,
                )
            }
            return@Scaffold
        }

        Column(
            modifier = Modifier
                .fillMaxSize()
                .padding(padding)
                .background(MaterialTheme.colorScheme.background)
                .verticalScroll(rememberScrollState())
                .padding(12.dp),
            verticalArrangement = Arrangement.spacedBy(12.dp),
        ) {
            // Section 1: Category & Device
            FormSectionCard(title = "1. Uređaj i kategorija") {
                Text("Kategorija", fontSize = 13.sp, fontWeight = FontWeight.Bold)
                Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                    listOf("telefon" to "Telefon", "delovi" to "Delovi/Oprema", "servis" to "Servis").forEach { (k, lbl) ->
                        FilterChip(
                            selected = adType == k,
                            onClick = { adType = k },
                            label = { Text(lbl) },
                        )
                    }
                }

                if (adType != "servis") {
                    Text("Namera", fontSize = 13.sp, fontWeight = FontWeight.Bold)
                    Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                        listOf("sell" to "Prodajem", "buy" to "Tražim", "trade" to "Zamena").forEach { (k, lbl) ->
                            FilterChip(
                                selected = listingType == k,
                                onClick = { listingType = k },
                                label = { Text(lbl) },
                            )
                        }
                    }
                }

                Text("Brend", fontSize = 13.sp, fontWeight = FontWeight.Bold)
                Row(
                    horizontalArrangement = Arrangement.spacedBy(7.dp),
                    modifier = Modifier.horizontalScroll(rememberScrollState()),
                ) {
                    brands.take(15).forEach { b ->
                        FilterChip(
                            selected = brand == b,
                            onClick = { brand = if (brand == b) "" else b },
                            label = { Text(b) },
                        )
                    }
                }

                OutlinedTextField(
                    value = model,
                    onValueChange = { model = it },
                    label = { Text(if (adType == "servis") "Vrsta usluge" else "Model (npr. iPhone 15 Pro)") },
                    singleLine = true,
                    modifier = Modifier.fillMaxWidth(),
                )

                if (adType == "telefon") {
                    Text("Memorija", fontSize = 13.sp, fontWeight = FontWeight.Bold)
                    Row(
                        horizontalArrangement = Arrangement.spacedBy(7.dp),
                        modifier = Modifier.horizontalScroll(rememberScrollState()),
                    ) {
                        storages.forEach { st ->
                            FilterChip(
                                selected = storage == st,
                                onClick = { storage = if (storage == st) "" else st },
                                label = { Text(st) },
                            )
                        }
                    }

                    Row(
                        modifier = Modifier.fillMaxWidth(),
                        horizontalArrangement = Arrangement.SpaceBetween,
                        verticalAlignment = Alignment.CenterVertically,
                    ) {
                        Text(
                            text = if (batteryUnknown) "Baterija (BH): Nepoznato" else "Baterija (BH): ${batterySlider.roundToInt()}%",
                            fontSize = 13.sp,
                            fontWeight = FontWeight.Bold,
                        )
                        Row(verticalAlignment = Alignment.CenterVertically) {
                            Text("Ne znam", fontSize = 12.sp)
                            Checkbox(checked = batteryUnknown, onCheckedChange = { batteryUnknown = it })
                        }
                    }
                    if (!batteryUnknown) {
                        Slider(
                            value = batterySlider,
                            onValueChange = { batterySlider = it },
                            valueRange = 50f..100f,
                            steps = 49,
                        )
                    }
                }

                if (adType != "servis") {
                    Text("Stanje", fontSize = 13.sp, fontWeight = FontWeight.Bold)
                    Row(
                        horizontalArrangement = Arrangement.spacedBy(7.dp),
                        modifier = Modifier.horizontalScroll(rememberScrollState()),
                    ) {
                        conditions.forEach { c ->
                            FilterChip(
                                selected = condition == c,
                                onClick = { condition = c },
                                label = { Text(c) },
                            )
                        }
                    }
                }

                OutlinedTextField(
                    value = title,
                    onValueChange = {
                        title = it
                        titleEditedManually = true
                    },
                    label = { Text("Naslov oglasa *") },
                    singleLine = true,
                    modifier = Modifier.fillMaxWidth(),
                )
            }

            // Section 2: Photos
            FormSectionCard(title = "2. Fotografije (${selectedImages.size}/8)") {
                Row(horizontalArrangement = Arrangement.spacedBy(8.dp), modifier = Modifier.fillMaxWidth()) {
                    OutlinedButton(
                        onClick = {
                            galleryPicker.launch(
                                PickVisualMediaRequest(ActivityResultContracts.PickVisualMedia.ImageOnly)
                            )
                        },
                        modifier = Modifier.weight(1f),
                    ) {
                        Icon(Icons.Filled.PhotoLibrary, contentDescription = null, modifier = Modifier.size(18.dp))
                        Spacer(Modifier.width(6.dp))
                        Text("Galerija")
                    }
                    OutlinedButton(
                        onClick = ::launchCamera,
                        modifier = Modifier.weight(1f),
                    ) {
                        Icon(Icons.Filled.AddAPhoto, contentDescription = null, modifier = Modifier.size(18.dp))
                        Spacer(Modifier.width(6.dp))
                        Text("Kamera")
                    }
                }

                if (selectedImages.isNotEmpty()) {
                    Row(
                        horizontalArrangement = Arrangement.spacedBy(8.dp),
                        modifier = Modifier.horizontalScroll(rememberScrollState()),
                    ) {
                        selectedImages.forEachIndexed { idx, uri ->
                            Box(modifier = Modifier.size(86.dp)) {
                                AsyncImage(
                                    model = uri,
                                    contentDescription = null,
                                    contentScale = ContentScale.Crop,
                                    modifier = Modifier
                                        .fillMaxSize()
                                        .clip(RoundedCornerShape(10.dp)),
                                )
                                IconButton(
                                    onClick = { selectedImages = selectedImages.filterIndexed { i, _ -> i != idx } },
                                    modifier = Modifier
                                        .align(Alignment.TopEnd)
                                        .padding(3.dp)
                                        .size(22.dp)
                                        .clip(CircleShape)
                                        .background(Color(0xBB000000)),
                                ) {
                                    Icon(Icons.Filled.Close, contentDescription = "Ukloni", tint = Color.White, modifier = Modifier.size(14.dp))
                                }
                            }
                        }
                    }
                }
            }

            // Section 3: Price, Contact & Description
            FormSectionCard(title = "3. Cena, lokacija i opis") {
                Row(
                    modifier = Modifier.fillMaxWidth(),
                    horizontalArrangement = Arrangement.SpaceBetween,
                    verticalAlignment = Alignment.CenterVertically,
                ) {
                    Text("Cena po dogovoru", fontWeight = FontWeight.Medium)
                    Switch(checked = priceOpen, onCheckedChange = { priceOpen = it })
                }

                if (!priceOpen) {
                    OutlinedTextField(
                        value = price,
                        onValueChange = { price = it.filter(Char::isDigit) },
                        label = { Text("Cena (€)") },
                        singleLine = true,
                        keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
                        modifier = Modifier.fillMaxWidth(),
                    )
                }

                OutlinedTextField(
                    value = location,
                    onValueChange = { location = it },
                    label = { Text("Grad *") },
                    singleLine = true,
                    modifier = Modifier.fillMaxWidth(),
                )
                Row(
                    horizontalArrangement = Arrangement.spacedBy(6.dp),
                    modifier = Modifier.horizontalScroll(rememberScrollState()),
                ) {
                    cities.take(10).forEach { c ->
                        FilterChip(
                            selected = location.equals(c, ignoreCase = true),
                            onClick = { location = c },
                            label = { Text(c) },
                        )
                    }
                }

                OutlinedTextField(
                    value = contactPhone,
                    onValueChange = { contactPhone = it },
                    label = { Text("Kontakt telefon (npr. 064 123 4567)") },
                    singleLine = true,
                    keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Phone),
                    modifier = Modifier.fillMaxWidth(),
                )

                OutlinedTextField(
                    value = description,
                    onValueChange = { description = it },
                    label = { Text("Opis oglasa * (min. 10 karaktera)") },
                    minLines = 4,
                    maxLines = 8,
                    modifier = Modifier.fillMaxWidth(),
                )
            }

            Button(
                onClick = {
                    if (title.trim().length < 3) {
                        onShowMessage("Unesi naslov oglasa (bar 3 karaktera).")
                        return@Button
                    }
                    if (location.isBlank()) {
                        onShowMessage("Unesi grad / lokaciju.")
                        return@Button
                    }
                    if (description.trim().length < 10) {
                        onShowMessage("Opis mora imati najmanje 10 karaktera.")
                        return@Button
                    }
                    scope.launch {
                        isSubmitting = true
                        var tokenToUse = submitToken
                        if (tokenToUse.isBlank()) {
                            repository.getCreateAdBootstrap().onSuccess { tokenToUse = it.adSubmitToken }
                        }
                        repository.createAd(
                            submitToken = tokenToUse,
                            adType = adType,
                            listingType = listingType,
                            title = title,
                            brand = brand,
                            model = model,
                            storage = storage,
                            conditionState = condition,
                            batteryHealth = if (adType == "telefon" && !batteryUnknown) batterySlider.roundToInt() else null,
                            price = price,
                            priceOpen = priceOpen,
                            location = location,
                            contactPhone = contactPhone,
                            description = description,
                            imageUris = selectedImages,
                        ).onSuccess { res ->
                            onShowMessage("Oglas je uspešno objavljen!")
                            // Reset form
                            model = ""
                            title = ""
                            titleEditedManually = false
                            price = ""
                            description = ""
                            selectedImages = emptyList()
                            submitToken = ""
                            if (res.adId > 0) onAdPublished(res.adId)
                        }.onFailure { err ->
                            onShowMessage(repository.parseError(err))
                            repository.getCreateAdBootstrap().onSuccess { submitToken = it.adSubmitToken }
                        }
                        isSubmitting = false
                    }
                },
                enabled = !isSubmitting && !isBootstrapping,
                modifier = Modifier
                    .fillMaxWidth()
                    .height(52.dp),
                shape = RoundedCornerShape(12.dp),
            ) {
                if (isSubmitting) {
                    CircularProgressIndicator(modifier = Modifier.size(20.dp), color = MaterialTheme.colorScheme.onPrimary, strokeWidth = 2.dp)
                    Spacer(Modifier.width(10.dp))
                    Text("Objavljivanje…", fontWeight = FontWeight.Bold)
                } else {
                    Text("Objavi oglas besplatno", fontSize = 15.sp, fontWeight = FontWeight.Bold)
                }
            }
            Spacer(Modifier.height(16.dp))
        }
    }
}

@Composable
private fun FormSectionCard(
    title: String,
    content: @Composable () -> Unit,
) {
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
            Text(title, fontWeight = FontWeight.ExtraBold, fontSize = 15.sp, color = MaterialTheme.colorScheme.primary)
            content()
        }
    }
}
