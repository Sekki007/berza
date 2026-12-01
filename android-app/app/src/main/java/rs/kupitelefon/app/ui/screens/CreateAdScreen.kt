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
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.AddAPhoto
import androidx.compose.material.icons.filled.AutoAwesome
import androidx.compose.material.icons.filled.BatteryChargingFull
import androidx.compose.material.icons.filled.Build
import androidx.compose.material.icons.filled.Check
import androidx.compose.material.icons.filled.CheckCircle
import androidx.compose.material.icons.filled.Close
import androidx.compose.material.icons.filled.Edit
import androidx.compose.material.icons.filled.ExpandLess
import androidx.compose.material.icons.filled.ExpandMore
import androidx.compose.material.icons.filled.Headphones
import androidx.compose.material.icons.filled.LocationOn
import androidx.compose.material.icons.filled.Lock
import androidx.compose.material.icons.filled.Phone
import androidx.compose.material.icons.filled.PhotoLibrary
import androidx.compose.material.icons.filled.Refresh
import androidx.compose.material.icons.filled.Search
import androidx.compose.material.icons.filled.Smartphone
import androidx.compose.material.icons.filled.Star
import androidx.compose.material.icons.filled.SwapHoriz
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
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.OutlinedTextFieldDefaults
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Slider
import androidx.compose.material3.SliderDefaults
import androidx.compose.material3.Surface
import androidx.compose.material3.Switch
import androidx.compose.material3.SwitchDefaults
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.material3.TopAppBar
import androidx.compose.material3.TopAppBarDefaults
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableDoubleStateOf
import androidx.compose.runtime.mutableFloatStateOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.core.content.FileProvider
import coil.compose.AsyncImage
import kotlinx.coroutines.delay
import kotlinx.coroutines.launch
import rs.kupitelefon.app.data.CatalogDefaults
import rs.kupitelefon.app.data.model.CatalogModel
import rs.kupitelefon.app.data.model.CatalogVariant
import rs.kupitelefon.app.data.model.KeyLabelOption
import rs.kupitelefon.app.data.model.PartsKindOption
import rs.kupitelefon.app.data.repository.KupiTelefonRepository
import rs.kupitelefon.app.ui.components.EmptyState
import rs.kupitelefon.app.ui.theme.KtGreen
import rs.kupitelefon.app.ui.theme.KtGreenDark
import rs.kupitelefon.app.ui.theme.KtGreenSoft
import java.io.File
import java.text.NumberFormat
import java.util.Locale
import kotlin.math.roundToInt

@OptIn(ExperimentalMaterial3Api::class, ExperimentalLayoutApi::class)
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

    // Podaci iz baze / bootstrap-a
    var submitToken by remember { mutableStateOf("") }
    var brands by remember { mutableStateOf(CatalogDefaults.defaultBrands) }
    var cities by remember { mutableStateOf(CatalogDefaults.defaultCities) }
    var defaultStorages by remember { mutableStateOf(listOf("64GB", "128GB", "256GB", "512GB", "1TB")) }
    var ramOptions by remember { mutableStateOf(listOf("4GB", "6GB", "8GB", "12GB", "16GB")) }
    var phoneConditions by remember { mutableStateOf(listOf("Novo", "Kao novo", "Polovno", "Oštećeno/Za delove")) }
    var partsConditions by remember { mutableStateOf(listOf("Novo", "Polovno")) }
    var simStatuses by remember { mutableStateOf(listOf("SIM Free", "Zaključan na mrežu", "Dual SIM/eSIM")) }
    var originalityOptions by remember { mutableStateOf(listOf("Original", "Kopija/A klasa", "Univerzalno", "Ne znam")) }
    var deviceTypes by remember { mutableStateOf(CatalogDefaults.defaultDeviceTypes) }
    var accessoryOptions by remember { mutableStateOf(CatalogDefaults.defaultAccessories) }
    var partsKinds by remember { mutableStateOf(CatalogDefaults.defaultPartsKinds) }
    var serviceTypeOptions by remember { mutableStateOf(CatalogDefaults.defaultServiceTypes) }
    var serviceExtraOptions by remember { mutableStateOf(CatalogDefaults.defaultServiceExtras) }
    var shopCategories by remember { mutableStateOf<List<KeyLabelOption>>(emptyList()) }
    var modelPool by remember { mutableStateOf(CatalogDefaults.fallbackModels) }
    var eurRsdRate by remember { mutableDoubleStateOf(117.0) }
    var canPostService by remember { mutableStateOf(true) }

    // Osnovni state forme
    var adType by remember { mutableStateOf("telefon") }
    var listingType by remember { mutableStateOf("sell") }

    // Telefon state + katalog autocomplete
    var selectedCatalogModel by remember { mutableStateOf<CatalogModel?>(null) }
    var phoneQuery by remember { mutableStateOf("") }
    var showPhoneDropdown by remember { mutableStateOf(false) }
    var liveSearchModels by remember { mutableStateOf<List<CatalogModel>>(emptyList()) }
    var isSearchingModels by remember { mutableStateOf(false) }
    var manualPhoneOpen by remember { mutableStateOf(false) }

    var brand by remember { mutableStateOf("") }
    var brandQuery by remember { mutableStateOf("") }
    var showBrandDropdown by remember { mutableStateOf(false) }
    var model by remember { mutableStateOf("") }
    var phoneModelId by remember { mutableStateOf("") }
    var phoneVariantId by remember { mutableStateOf("") }
    var storage by remember { mutableStateOf("") }
    var condition by remember { mutableStateOf("Polovno") }
    var batteryUnknown by remember { mutableStateOf(true) }
    var batterySlider by remember { mutableFloatStateOf(92f) }

    // Više detalja za telefon
    var moreDetailsOpen by remember { mutableStateOf(false) }
    var deviceType by remember { mutableStateOf("phone") }
    var ram by remember { mutableStateOf("") }
    var color by remember { mutableStateOf("") }
    var customColorMode by remember { mutableStateOf(false) }
    var simStatus by remember { mutableStateOf("") }
    var hasWarranty by remember { mutableStateOf(false) }
    var warrantyMonths by remember { mutableStateOf("") }
    var selectedAccessories by remember { mutableStateOf<Set<String>>(emptySet()) }

    // Zamena autocomplete
    var tradeFor by remember { mutableStateOf("") }
    var showTradeDropdown by remember { mutableStateOf(false) }

    // Delovi / Oprema state
    var selectedPartsKind by remember { mutableStateOf<PartsKindOption?>(null) }
    var compatQuery by remember { mutableStateOf("") }
    var showCompatDropdown by remember { mutableStateOf(false) }
    var compatibleList by remember { mutableStateOf<List<String>>(emptyList()) }
    var originality by remember { mutableStateOf("Ne znam") }

    // Servis state
    var selectedServiceTypes by remember { mutableStateOf<Set<String>>(emptySet()) }
    var selectedSupportedBrands by remember { mutableStateOf<Set<String>>(emptySet()) }
    var hasWorkWarranty by remember { mutableStateOf(false) }
    var workWarrantyMonths by remember { mutableStateOf("") }
    var selectedServiceExtras by remember { mutableStateOf<Set<String>>(emptySet()) }

    // Naslov, slike, cena, lokacija, kontakt, opis
    var title by remember { mutableStateOf("") }
    var titleEditedManually by remember { mutableStateOf(false) }
    var showTitleEditor by remember { mutableStateOf(false) }
    var selectedImages by remember { mutableStateOf<List<Uri>>(emptyList()) }
    var pendingCameraUri by remember { mutableStateOf<Uri?>(null) }

    var price by remember { mutableStateOf("") }
    var priceOpen by remember { mutableStateOf(false) }
    var currency by remember { mutableStateOf("eur") }
    var selectedShopCategoryId by remember { mutableStateOf("") }

    var location by remember { mutableStateOf(currentUser?.location.orEmpty()) }
    var showCityDropdown by remember { mutableStateOf(false) }
    var contactPhone by remember { mutableStateOf("") }
    var description by remember { mutableStateOf("") }

    var isBootstrapping by remember { mutableStateOf(false) }
    var isSubmitting by remember { mutableStateOf(false) }

    // Učitaj bazu modela, gradova, brendova i podešavanja sa servera
    LaunchedEffect(currentUser?.id) {
        if (currentUser != null) {
            isBootstrapping = true
            repository.getCreateAdBootstrap()
                .onSuccess { res ->
                    submitToken = res.adSubmitToken
                    if (res.brands.isNotEmpty()) brands = res.brands
                    cities = CatalogDefaults.mergeCities(res.cities)
                    if (res.storages.isNotEmpty()) defaultStorages = res.storages
                    if (res.ramOptions.isNotEmpty()) ramOptions = res.ramOptions
                    if (res.conditions.isNotEmpty()) phoneConditions = res.conditions
                    if (res.partsConditions.isNotEmpty()) partsConditions = res.partsConditions
                    if (res.simStatuses.isNotEmpty()) simStatuses = res.simStatuses
                    if (res.originalityOptions.isNotEmpty()) originalityOptions = res.originalityOptions
                    if (res.deviceTypes.isNotEmpty()) deviceTypes = res.deviceTypes
                    if (res.accessories.isNotEmpty()) accessoryOptions = res.accessories
                    if (res.partsKinds.isNotEmpty()) partsKinds = res.partsKinds
                    if (res.serviceTypes.isNotEmpty()) serviceTypeOptions = res.serviceTypes
                    if (res.serviceExtras.isNotEmpty()) serviceExtraOptions = res.serviceExtras
                    if (res.shopCategories.isNotEmpty()) shopCategories = res.shopCategories
                    if (res.eurRsdRate > 50.0) eurRsdRate = res.eurRsdRate
                    canPostService = res.canPostService

                    modelPool = CatalogDefaults.mergeModels(res.catalog, res.dbModels)

                    if (location.isBlank()) {
                        location = res.userLocation.ifBlank { currentUser?.location.orEmpty() }
                    }
                    if (contactPhone.isBlank() && res.userPhone.isNotBlank()) {
                        contactPhone = res.userPhone
                    }
                }
            isBootstrapping = false
        }
    }

    // Živi server autocomplete iz baze aktivnih oglasa dok korisnik kuca model
    LaunchedEffect(phoneQuery, adType) {
        if (adType != "telefon") {
            liveSearchModels = emptyList()
            return@LaunchedEffect
        }
        val q = phoneQuery.trim()
        if (q.length < 2 || selectedCatalogModel?.label.equals(q, ignoreCase = true)) {
            liveSearchModels = emptyList()
            isSearchingModels = false
            return@LaunchedEffect
        }
        delay(220)
        isSearchingModels = true
        val suggestions = repository.getSearchSuggestions(q)
        liveSearchModels = suggestions.mapNotNull { s ->
            when (s.type) {
                "model" -> {
                    val clean = s.label.trim()
                    if (clean.length < 2) null
                    else {
                        val guessedBrand = guessBrandFromText(clean, brands)
                        val stripped = if (guessedBrand.isNotBlank() && clean.startsWith(guessedBrand, ignoreCase = true)) {
                            clean.removePrefix(guessedBrand).trim().ifBlank { clean }
                        } else clean
                        CatalogModel(
                            id = "",
                            brand = guessedBrand,
                            name = stripped,
                            label = if (guessedBrand.isNotBlank() && !clean.startsWith(guessedBrand, ignoreCase = true)) "$guessedBrand $clean" else clean,
                            source = "db",
                        )
                    }
                }
                "ad" -> {
                    val rawTitle = s.label
                        .replace(Regex("^(Tražim:|Zamena:)\\s*", RegexOption.IGNORE_CASE), "")
                        .substringBefore("–")
                        .substringBefore(" - ")
                        .replace(Regex("\\bBH\\s*\\d+%?", RegexOption.IGNORE_CASE), "")
                        .replace(Regex("\\b\\d+\\s*(?:GB|TB)\\b", RegexOption.IGNORE_CASE), "")
                        .replace(Regex("\\s+"), " ")
                        .trim()
                    if (rawTitle.length in 3..55) {
                        val guessedBrand = guessBrandFromText(rawTitle, brands)
                        val stripped = if (guessedBrand.isNotBlank() && rawTitle.startsWith(guessedBrand, ignoreCase = true)) {
                            rawTitle.removePrefix(guessedBrand).trim().ifBlank { rawTitle }
                        } else rawTitle
                        CatalogModel(
                            id = "",
                            brand = guessedBrand,
                            name = stripped,
                            label = if (guessedBrand.isNotBlank() && !rawTitle.startsWith(guessedBrand, ignoreCase = true)) "$guessedBrand $rawTitle" else rawTitle,
                            source = "live",
                        )
                    } else null
                }
                else -> null
            }
        }
        isSearchingModels = false
    }

    // Spajanje lokalnog/bootstrap kataloga sa živim rezultatima sa servera
    val phoneSuggestions = remember(phoneQuery, modelPool, liveSearchModels, brand) {
        val combined = CatalogDefaults.mergeModels(modelPool, liveSearchModels)
        CatalogDefaults.searchModels(
            query = phoneQuery,
            pool = combined,
            brandFilter = if (phoneQuery.isBlank()) brand else "",
            limit = 7,
        )
    }

    val citySuggestions = remember(location, cities) {
        CatalogDefaults.searchCities(location, cities, limit = 6)
    }

    val brandSuggestions = remember(brandQuery, brands) {
        val q = CatalogDefaults.foldLatin(brandQuery)
        if (q.isBlank()) brands.take(8)
        else brands.filter { CatalogDefaults.foldLatin(it).contains(q) }.take(8)
    }

    val compatSuggestions = remember(compatQuery, modelPool) {
        if (compatQuery.trim().isEmpty()) emptyList()
        else CatalogDefaults.searchModels(compatQuery, modelPool, limit = 6)
    }

    val tradeSuggestions = remember(tradeFor, modelPool) {
        if (tradeFor.trim().length < 2) emptyList()
        else CatalogDefaults.searchModels(tradeFor, modelPool, limit = 5)
    }

    // Varijante memorije za izabrani model ili podrazumevane
    val activeStorageVariants: List<CatalogVariant> = remember(selectedCatalogModel, defaultStorages) {
        val modelVariants = selectedCatalogModel?.variants.orEmpty()
        if (modelVariants.isNotEmpty()) modelVariants
        else defaultStorages.map { CatalogVariant(id = "", storage = it) }
    }

    // Automatski predlog naslova
    fun composeSuggestedTitle(): String = when (adType) {
        "telefon" -> {
            val parts = mutableListOf<String>()
            if (brand.isNotBlank() && !model.lowercase().startsWith(brand.lowercase())) parts.add(brand)
            if (model.isNotBlank()) parts.add(model)
            if (storage.isNotBlank() && !model.lowercase().contains(storage.lowercase())) parts.add(storage)
            if (!batteryUnknown) parts.add("BH ${batterySlider.roundToInt()}%")
            val base = parts.joinToString(" ").trim()
            if (base.isNotBlank() && condition.isNotBlank()) "$base – $condition" else base
        }
        "delovi" -> {
            val kindLabel = selectedPartsKind?.equipmentType?.ifBlank { selectedPartsKind?.label } ?: "Oprema / Deo"
            val target = when {
                compatibleList.isNotEmpty() -> "za " + compatibleList.take(2).joinToString(", ")
                brand.isNotBlank() -> brand
                else -> ""
            }
            val orig = if (originality == "Original") "Original" else ""
            listOf(kindLabel, target, orig).filter { it.isNotBlank() }.joinToString(" ")
        }
        else -> {
            val svcs = serviceTypeOptions.filter { it.key in selectedServiceTypes }.map { it.label }
            val head = if (svcs.isNotEmpty()) svcs.take(2).joinToString(" i ") else "Servis mobilnih telefona"
            if (location.isNotBlank()) "$head – $location" else head
        }
    }

    LaunchedEffect(
        adType, listingType, brand, model, storage, condition, batteryUnknown, batterySlider,
        selectedPartsKind, compatibleList, originality, selectedServiceTypes, location, titleEditedManually,
    ) {
        if (!titleEditedManually) {
            title = composeSuggestedTitle()
        }
    }

    // Predlog prirodnog opisa oglasa
    fun generateSuggestedDescription(): String {
        val lines = mutableListOf<String>()
        when (adType) {
            "telefon" -> {
                val verb = when (listingType) {
                    "buy" -> "Tražim"
                    "trade" -> "Menjam"
                    else -> "Na prodaju"
                }
                val deviceName = listOf(brand, model, storage)
                    .filter { it.isNotBlank() }
                    .distinctBy { it.lowercase() }
                    .joinToString(" ")
                    .ifBlank { "telefon" }
                lines.add("$verb $deviceName (${condition.lowercase()}).")

                val specs = mutableListOf<String>()
                if (ram.isNotBlank()) specs.add("RAM: $ram")
                if (color.isNotBlank()) specs.add("Boja: $color")
                if (!batteryUnknown) specs.add("Zdravlje baterije: ${batterySlider.roundToInt()}%")
                if (simStatus.isNotBlank()) specs.add(simStatus)
                if (specs.isNotEmpty()) lines.add(specs.joinToString(" · ") + ".")

                if (hasWarranty) {
                    val mTxt = warrantyMonths.toIntOrNull()?.let { "$it meseci" } ?: "da"
                    lines.add("Garancija: $mTxt.")
                }
                if (selectedAccessories.isNotEmpty()) {
                    val accLabels = accessoryOptions.filter { it.key in selectedAccessories }.map { it.label }
                    if (accLabels.isNotEmpty()) {
                        lines.add("Uz uređaj ide: ${accLabels.joinToString(", ").lowercase()}.")
                    }
                }
                if (listingType == "trade" && tradeFor.isNotBlank()) {
                    lines.add("Zamena za: $tradeFor.")
                }
            }
            "delovi" -> {
                val kind = selectedPartsKind?.equipmentType?.ifBlank { selectedPartsKind?.label } ?: "Deo / oprema"
                val compat = if (compatibleList.isNotEmpty()) " za ${compatibleList.joinToString(", ")}" else ""
                lines.add("$kind$compat, stanje: ${condition.lowercase()}.")
                if (originality.isNotBlank() && originality != "Ne znam") {
                    lines.add("Originalnost: $originality.")
                }
            }
            "servis" -> {
                val svcs = serviceTypeOptions.filter { it.key in selectedServiceTypes }.map { it.label }
                if (svcs.isNotEmpty()) {
                    lines.add("Pružamo usluge: ${svcs.joinToString(", ").lowercase()}.")
                } else {
                    lines.add("Profesionalan servis mobilnih telefona i tableta.")
                }
                if (selectedSupportedBrands.isNotEmpty()) {
                    lines.add("Podržani brendovi: ${selectedSupportedBrands.joinToString(", ")}.")
                }
                if (hasWorkWarranty) {
                    val mTxt = workWarrantyMonths.toIntOrNull()?.let { "$it meseci" } ?: "da"
                    lines.add("Garancija na izvršen rad: $mTxt.")
                }
            }
        }
        val locNote = if (location.isNotBlank()) "Lično preuzimanje u mestu $location ili slanje kurirskom službom." else "Moguće lično preuzimanje ili slanje kurirskom službom."
        lines.add(locNote)
        return lines.joinToString("\n")
    }

    fun applySelectedCatalogModel(chosen: CatalogModel) {
        selectedCatalogModel = chosen
        phoneQuery = chosen.label
        brand = chosen.brand
        brandQuery = chosen.brand
        model = chosen.name
        phoneModelId = chosen.id
        phoneVariantId = ""
        if (chosen.ram.isNotBlank()) ram = chosen.ram
        if (chosen.deviceType.isNotBlank()) deviceType = chosen.deviceType
        if (chosen.variants.size == 1) {
            storage = chosen.variants.first().storage
            phoneVariantId = chosen.variants.first().id
        } else if (storage.isNotBlank() && chosen.variants.isNotEmpty() && chosen.variants.none { it.storage.equals(storage, ignoreCase = true) }) {
            storage = ""
        }
        if (chosen.colors.isNotEmpty() && color.isNotBlank() && chosen.colors.none { it.equals(color, ignoreCase = true) }) {
            color = ""
        }
        customColorMode = false
        showPhoneDropdown = false
        manualPhoneOpen = false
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

    // Status popunjenosti za 3 koraka u zaglavlju
    val step1Done = title.trim().length >= 3 && (adType == "servis" || model.isNotBlank() || brand.isNotBlank() || selectedPartsKind != null)
    val step2Done = selectedImages.isNotEmpty()
    val step3Done = location.isNotBlank() && description.trim().length >= 10 && (priceOpen || (price.toIntOrNull() ?: 0) > 0)

    Scaffold(
        topBar = {
            Column {
                TopAppBar(
                    title = {
                        Column {
                            Text("Postavi oglas", fontWeight = FontWeight.ExtraBold, fontSize = 19.sp)
                            Text(
                                text = "Brza besplatna objava na KupiTelefon.rs",
                                fontSize = 11.sp,
                                color = MaterialTheme.colorScheme.onSurfaceVariant,
                            )
                        }
                    },
                    colors = TopAppBarDefaults.topAppBarColors(
                        containerColor = MaterialTheme.colorScheme.surface,
                    ),
                )
                if (currentUser != null) {
                    StepProgressStrip(
                        step1Done = step1Done,
                        step2Done = step2Done,
                        step3Done = step3Done,
                    )
                }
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
                .padding(horizontal = 12.dp, vertical = 14.dp),
            verticalArrangement = Arrangement.spacedBy(14.dp),
        ) {
            // =========================================================================
            // SEKCIJA 1: KATEGORIJA I UREĐAJ
            // =========================================================================
            FormSectionCard(
                stepNumber = 1,
                title = "Šta postavljaš?",
                subtitle = "Izaberi kategoriju i pronađi model iz baze",
                completed = step1Done,
            ) {
                // Vizuelne kartice za kategoriju (3 kolone)
                Row(
                    modifier = Modifier.fillMaxWidth(),
                    horizontalArrangement = Arrangement.spacedBy(8.dp),
                ) {
                    CategoryTile(
                        title = "Telefon",
                        subtitle = "Telefoni, satovi",
                        icon = Icons.Filled.Smartphone,
                        selected = adType == "telefon",
                        modifier = Modifier.weight(1f),
                        onClick = {
                            adType = "telefon"
                            if (listingType == "service") listingType = "sell"
                            if (condition !in phoneConditions) condition = "Polovno"
                        },
                    )
                    CategoryTile(
                        title = "Delovi",
                        subtitle = "Oprema, ekrani",
                        icon = Icons.Filled.Headphones,
                        selected = adType == "delovi",
                        modifier = Modifier.weight(1f),
                        onClick = {
                            adType = "delovi"
                            if (listingType == "service" || listingType == "trade") listingType = "sell"
                            if (condition !in partsConditions) condition = "Novo"
                        },
                    )
                    CategoryTile(
                        title = "Servis",
                        subtitle = if (canPostService) "Popravke" else "PIB firma",
                        icon = Icons.Filled.Build,
                        selected = adType == "servis",
                        enabled = canPostService,
                        modifier = Modifier.weight(1f),
                        onClick = {
                            if (canPostService) {
                                adType = "servis"
                                listingType = "service"
                            } else {
                                onShowMessage("Servisne usluge objavljuju firme sa potvrđenim PIB-om (Nalog → Profil).")
                            }
                        },
                    )
                }

                // Namera (Segmented control)
                if (adType != "servis") {
                    FieldLabel("Šta želiš?")
                    val intentOptions = if (adType == "telefon") {
                        listOf("sell" to "Prodajem", "buy" to "Tražim", "trade" to "Zamena")
                    } else {
                        listOf("sell" to "Prodajem", "buy" to "Tražim")
                    }
                    KtSegmentedControl(
                        options = intentOptions,
                        selectedKey = listingType,
                        onSelect = { listingType = it },
                    )
                }

                // ---------- PANEL: TELEFON ----------
                if (adType == "telefon") {
                    val promptLabel = when (listingType) {
                        "buy" -> "Koji telefon tražiš?"
                        "trade" -> "Koji telefon menjaš?"
                        else -> "Koji telefon prodaješ?"
                    }
                    FieldLabel(promptLabel)

                    // Baner ako je model izabran iz kataloga / baze
                    if (selectedCatalogModel != null && !manualPhoneOpen) {
                        SelectedModelBanner(
                            model = selectedCatalogModel!!,
                            onChange = {
                                selectedCatalogModel = null
                                phoneModelId = ""
                                phoneVariantId = ""
                                showPhoneDropdown = true
                            },
                        )
                    } else {
                        // Hero Autocomplete polje koje vuče podatke iz kataloga + baze oglasa + uživo search API
                        OutlinedTextField(
                            value = phoneQuery,
                            onValueChange = { input ->
                                phoneQuery = input
                                showPhoneDropdown = true
                                selectedCatalogModel = null
                                phoneModelId = ""
                                phoneVariantId = ""
                                // Ako korisnik kuca direktno bez klika, popuni brend/model pametno
                                val guessedBrand = guessBrandFromText(input, brands)
                                if (guessedBrand.isNotBlank()) {
                                    brand = guessedBrand
                                    model = input.replaceFirst(Regex("^${Regex.escape(guessedBrand)}\\s*", RegexOption.IGNORE_CASE), "").trim()
                                } else {
                                    model = input.trim()
                                }
                            },
                            placeholder = { Text("npr. iPhone 15 Pro, S24 Ultra, Xiaomi 14…", fontSize = 14.sp) },
                            leadingIcon = {
                                Icon(Icons.Filled.Search, contentDescription = null, tint = KtGreen)
                            },
                            trailingIcon = {
                                when {
                                    isSearchingModels -> CircularProgressIndicator(
                                        modifier = Modifier.size(18.dp),
                                        strokeWidth = 2.dp,
                                        color = KtGreen,
                                    )
                                    phoneQuery.isNotEmpty() -> IconButton(onClick = {
                                        phoneQuery = ""
                                        brand = ""
                                        model = ""
                                        selectedCatalogModel = null
                                        showPhoneDropdown = true
                                    }) {
                                        Icon(Icons.Filled.Close, contentDescription = "Obriši", modifier = Modifier.size(18.dp))
                                    }
                                }
                            },
                            singleLine = true,
                            shape = RoundedCornerShape(12.dp),
                            colors = ktFieldColors(),
                            modifier = Modifier.fillMaxWidth(),
                        )

                        // Inline Autocomplete Dropdown (100% stabilan na telefonu i BlueStacks-u!)
                        AnimatedVisibility(visible = showPhoneDropdown && phoneSuggestions.isNotEmpty()) {
                            ModelAutocompleteDropdown(
                                suggestions = phoneSuggestions,
                                onSelect = ::applySelectedCatalogModel,
                                onDismiss = { showPhoneDropdown = false },
                            )
                        }

                        // Brzi izbor top brendova za filtriranje predloga
                        Row(
                            modifier = Modifier.horizontalScroll(rememberScrollState()),
                            horizontalArrangement = Arrangement.spacedBy(6.dp),
                        ) {
                            brands.take(8).forEach { b ->
                                KtChoiceChip(
                                    label = b,
                                    selected = brand.equals(b, ignoreCase = true),
                                    compact = true,
                                    onClick = {
                                        if (brand.equals(b, ignoreCase = true)) {
                                            brand = ""
                                            phoneQuery = ""
                                        } else {
                                            brand = b
                                            phoneQuery = "$b "
                                            showPhoneDropdown = true
                                        }
                                    },
                                )
                            }
                        }
                    }

                    // Link za ručni unos brenda i modela (ako model ne postoji u bazi)
                    Row(
                        modifier = Modifier.fillMaxWidth(),
                        horizontalArrangement = Arrangement.End,
                    ) {
                        TextButton(
                            onClick = {
                                manualPhoneOpen = !manualPhoneOpen
                                if (manualPhoneOpen) {
                                    showPhoneDropdown = false
                                    brandQuery = brand
                                }
                            },
                            contentPadding = PaddingValues(horizontal = 8.dp, vertical = 0.dp),
                        ) {
                            Text(
                                text = if (manualPhoneOpen) "Sakrij ručni unos" else "Ne vidiš model? Unesi ručno",
                                fontSize = 12.sp,
                                fontWeight = FontWeight.SemiBold,
                                color = KtGreen,
                            )
                        }
                    }

                    AnimatedVisibility(visible = manualPhoneOpen) {
                        Column(
                            modifier = Modifier
                                .fillMaxWidth()
                                .clip(RoundedCornerShape(12.dp))
                                .background(MaterialTheme.colorScheme.surfaceVariant.copy(alpha = 0.55f))
                                .padding(10.dp),
                            verticalArrangement = Arrangement.spacedBy(8.dp),
                        ) {
                            // Brend autocomplete
                            OutlinedTextField(
                                value = brandQuery,
                                onValueChange = {
                                    brandQuery = it
                                    brand = it.trim()
                                    showBrandDropdown = true
                                },
                                label = { Text("Brend (pretraga)") },
                                singleLine = true,
                                shape = RoundedCornerShape(10.dp),
                                colors = ktFieldColors(),
                                modifier = Modifier.fillMaxWidth(),
                            )
                            AnimatedVisibility(visible = showBrandDropdown && brandSuggestions.isNotEmpty()) {
                                SimpleAutocompleteDropdown(
                                    items = brandSuggestions,
                                    icon = Icons.Filled.Smartphone,
                                    onSelect = {
                                        brand = it
                                        brandQuery = it
                                        showBrandDropdown = false
                                    },
                                )
                            }
                            OutlinedTextField(
                                value = model,
                                onValueChange = { model = it },
                                label = { Text("Tačan naziv modela") },
                                placeholder = { Text("npr. iPhone 15 Pro Max") },
                                singleLine = true,
                                shape = RoundedCornerShape(10.dp),
                                colors = ktFieldColors(),
                                modifier = Modifier.fillMaxWidth(),
                            )
                        }
                    }

                    // Memorija (dinamički iz varijanti izabranog modela!)
                    FieldLabel("Memorija")
                    FlowRow(
                        horizontalArrangement = Arrangement.spacedBy(8.dp),
                        verticalArrangement = Arrangement.spacedBy(8.dp),
                    ) {
                        activeStorageVariants.forEach { variant ->
                            val isSelected = storage.equals(variant.storage, ignoreCase = true)
                            KtChoiceChip(
                                label = variant.storage,
                                selected = isSelected,
                                onClick = {
                                    if (isSelected) {
                                        storage = ""
                                        phoneVariantId = ""
                                    } else {
                                        storage = variant.storage
                                        phoneVariantId = variant.id
                                    }
                                },
                            )
                        }
                    }

                    // Stanje uređaja
                    FieldLabel("Stanje uređaja")
                    FlowRow(
                        horizontalArrangement = Arrangement.spacedBy(8.dp),
                        verticalArrangement = Arrangement.spacedBy(8.dp),
                    ) {
                        phoneConditions.forEach { c ->
                            KtChoiceChip(
                                label = c,
                                selected = condition == c,
                                onClick = { condition = c },
                            )
                        }
                    }

                    // Zdravlje baterije (BH %) sa brzim opcijama i kolornim bedžom
                    BatteryHealthCard(
                        batteryUnknown = batteryUnknown,
                        batteryPct = batterySlider,
                        onSetUnknown = { batteryUnknown = it },
                        onChangePct = { pct ->
                            batteryUnknown = false
                            batterySlider = pct
                        },
                    )

                    // Zamena za... sa autocomplete-om
                    AnimatedVisibility(visible = listingType == "trade") {
                        Column(verticalArrangement = Arrangement.spacedBy(6.dp)) {
                            FieldLabel("Menjam za…")
                            OutlinedTextField(
                                value = tradeFor,
                                onValueChange = {
                                    tradeFor = it
                                    showTradeDropdown = true
                                },
                                placeholder = { Text("npr. iPhone 16 Pro ili Galaxy S24 Ultra") },
                                leadingIcon = { Icon(Icons.Filled.SwapHoriz, contentDescription = null, tint = KtGreen) },
                                singleLine = true,
                                shape = RoundedCornerShape(12.dp),
                                colors = ktFieldColors(),
                                modifier = Modifier.fillMaxWidth(),
                            )
                            AnimatedVisibility(visible = showTradeDropdown && tradeSuggestions.isNotEmpty()) {
                                ModelAutocompleteDropdown(
                                    suggestions = tradeSuggestions,
                                    onSelect = {
                                        tradeFor = it.label
                                        showTradeDropdown = false
                                    },
                                    onDismiss = { showTradeDropdown = false },
                                )
                            }
                        }
                    }

                    // Više detalja (rasklopiva kartica: Tip, RAM, Boja, SIM, Garancija, Oprema)
                    val filledExtrasCount = listOf(
                        deviceType != "phone",
                        ram.isNotBlank(),
                        color.isNotBlank(),
                        simStatus.isNotBlank(),
                        hasWarranty,
                        selectedAccessories.isNotEmpty(),
                    ).count { it }

                    Surface(
                        shape = RoundedCornerShape(12.dp),
                        color = MaterialTheme.colorScheme.surfaceVariant.copy(alpha = 0.55f),
                        border = BorderStroke(1.dp, MaterialTheme.colorScheme.outline),
                        modifier = Modifier
                            .fillMaxWidth()
                            .clickable { moreDetailsOpen = !moreDetailsOpen },
                    ) {
                        Row(
                            modifier = Modifier.padding(horizontal = 12.dp, vertical = 11.dp),
                            verticalAlignment = Alignment.CenterVertically,
                            horizontalArrangement = Arrangement.SpaceBetween,
                        ) {
                            Row(
                                verticalAlignment = Alignment.CenterVertically,
                                horizontalArrangement = Arrangement.spacedBy(8.dp),
                            ) {
                                Text(
                                    text = "Više detalja (RAM, boja, SIM, garancija, oprema)",
                                    fontSize = 13.sp,
                                    fontWeight = FontWeight.SemiBold,
                                    color = MaterialTheme.colorScheme.onSurface,
                                )
                                if (filledExtrasCount > 0) {
                                    Box(
                                        modifier = Modifier
                                            .clip(CircleShape)
                                            .background(KtGreen)
                                            .padding(horizontal = 7.dp, vertical = 2.dp),
                                    ) {
                                        Text(
                                            text = filledExtrasCount.toString(),
                                            color = Color.White,
                                            fontSize = 11.sp,
                                            fontWeight = FontWeight.Bold,
                                        )
                                    }
                                }
                            }
                            Icon(
                                imageVector = if (moreDetailsOpen) Icons.Filled.ExpandLess else Icons.Filled.ExpandMore,
                                contentDescription = null,
                                tint = KtGreen,
                            )
                        }
                    }

                    AnimatedVisibility(visible = moreDetailsOpen) {
                        Column(
                            modifier = Modifier
                                .fillMaxWidth()
                                .clip(RoundedCornerShape(12.dp))
                                .border(1.dp, MaterialTheme.colorScheme.outline, RoundedCornerShape(12.dp))
                                .padding(12.dp),
                            verticalArrangement = Arrangement.spacedBy(12.dp),
                        ) {
                            FieldLabel("Tip uređaja")
                            FlowRow(
                                horizontalArrangement = Arrangement.spacedBy(7.dp),
                                verticalArrangement = Arrangement.spacedBy(7.dp),
                            ) {
                                deviceTypes.forEach { dt ->
                                    KtChoiceChip(
                                        label = dt.label,
                                        selected = deviceType == dt.key,
                                        compact = true,
                                        onClick = { deviceType = dt.key },
                                    )
                                }
                            }

                            FieldLabel("RAM memorija")
                            FlowRow(
                                horizontalArrangement = Arrangement.spacedBy(7.dp),
                                verticalArrangement = Arrangement.spacedBy(7.dp),
                            ) {
                                ramOptions.forEach { r ->
                                    KtChoiceChip(
                                        label = r,
                                        selected = ram == r,
                                        compact = true,
                                        onClick = { ram = if (ram == r) "" else r },
                                    )
                                }
                            }

                            FieldLabel("Boja")
                            val catalogColors = selectedCatalogModel?.colors.orEmpty()
                            if (catalogColors.isNotEmpty()) {
                                FlowRow(
                                    horizontalArrangement = Arrangement.spacedBy(7.dp),
                                    verticalArrangement = Arrangement.spacedBy(7.dp),
                                ) {
                                    catalogColors.forEach { c ->
                                        KtChoiceChip(
                                            label = c,
                                            selected = !customColorMode && color.equals(c, ignoreCase = true),
                                            compact = true,
                                            onClick = {
                                                customColorMode = false
                                                color = if (color.equals(c, ignoreCase = true)) "" else c
                                            },
                                        )
                                    }
                                    KtChoiceChip(
                                        label = "Druga boja",
                                        selected = customColorMode,
                                        compact = true,
                                        onClick = { customColorMode = !customColorMode },
                                    )
                                }
                            }
                            if (catalogColors.isEmpty() || customColorMode) {
                                OutlinedTextField(
                                    value = color,
                                    onValueChange = { color = it },
                                    placeholder = { Text("npr. Natural Titanium, Crna, Bela…") },
                                    singleLine = true,
                                    shape = RoundedCornerShape(10.dp),
                                    colors = ktFieldColors(),
                                    modifier = Modifier.fillMaxWidth(),
                                )
                            }

                            FieldLabel("SIM status")
                            FlowRow(
                                horizontalArrangement = Arrangement.spacedBy(7.dp),
                                verticalArrangement = Arrangement.spacedBy(7.dp),
                            ) {
                                simStatuses.forEach { sim ->
                                    KtChoiceChip(
                                        label = sim,
                                        selected = simStatus == sim,
                                        compact = true,
                                        onClick = { simStatus = if (simStatus == sim) "" else sim },
                                    )
                                }
                            }

                            // Garancija
                            Row(
                                modifier = Modifier.fillMaxWidth(),
                                horizontalArrangement = Arrangement.SpaceBetween,
                                verticalAlignment = Alignment.CenterVertically,
                            ) {
                                Text("Ima garanciju", fontSize = 13.sp, fontWeight = FontWeight.SemiBold)
                                Switch(
                                    checked = hasWarranty,
                                    onCheckedChange = { hasWarranty = it },
                                    colors = SwitchDefaults.colors(checkedTrackColor = KtGreen),
                                )
                            }
                            AnimatedVisibility(visible = hasWarranty) {
                                OutlinedTextField(
                                    value = warrantyMonths,
                                    onValueChange = { warrantyMonths = it.filter(Char::isDigit).take(2) },
                                    label = { Text("Trajanje garancije (meseci)") },
                                    placeholder = { Text("npr. 12") },
                                    singleLine = true,
                                    keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
                                    shape = RoundedCornerShape(10.dp),
                                    colors = ktFieldColors(),
                                    modifier = Modifier.fillMaxWidth(),
                                )
                            }

                            FieldLabel("Prateća oprema")
                            FlowRow(
                                horizontalArrangement = Arrangement.spacedBy(7.dp),
                                verticalArrangement = Arrangement.spacedBy(7.dp),
                            ) {
                                accessoryOptions.forEach { acc ->
                                    val on = acc.key in selectedAccessories
                                    KtChoiceChip(
                                        label = acc.label,
                                        selected = on,
                                        compact = true,
                                        showCheck = true,
                                        onClick = {
                                            selectedAccessories = if (on) selectedAccessories - acc.key else selectedAccessories + acc.key
                                        },
                                    )
                                }
                            }
                        }
                    }
                }

                // ---------- PANEL: DELOVI / OPREMA ----------
                if (adType == "delovi") {
                    FieldLabel("Vrsta dela ili opreme")
                    FlowRow(
                        horizontalArrangement = Arrangement.spacedBy(8.dp),
                        verticalArrangement = Arrangement.spacedBy(8.dp),
                    ) {
                        partsKinds.forEach { kind ->
                            KtChoiceChip(
                                label = kind.label,
                                selected = selectedPartsKind?.key == kind.key,
                                onClick = { selectedPartsKind = kind },
                            )
                        }
                    }

                    FieldLabel("Za koji model odgovara? (iz baze)")
                    OutlinedTextField(
                        value = compatQuery,
                        onValueChange = {
                            compatQuery = it
                            showCompatDropdown = true
                        },
                        placeholder = { Text("Kucaj model da dodaš (npr. iPhone 14 Pro)…") },
                        leadingIcon = { Icon(Icons.Filled.Search, contentDescription = null, tint = KtGreen) },
                        singleLine = true,
                        shape = RoundedCornerShape(12.dp),
                        colors = ktFieldColors(),
                        modifier = Modifier.fillMaxWidth(),
                    )
                    AnimatedVisibility(visible = showCompatDropdown && compatSuggestions.isNotEmpty()) {
                        ModelAutocompleteDropdown(
                            suggestions = compatSuggestions,
                            onSelect = { chosen ->
                                if (chosen.label !in compatibleList) {
                                    compatibleList = compatibleList + chosen.label
                                }
                                if (brand.isBlank() && chosen.brand.isNotBlank()) {
                                    brand = chosen.brand
                                }
                                compatQuery = ""
                                showCompatDropdown = false
                            },
                            onDismiss = { showCompatDropdown = false },
                        )
                    }
                    if (compatibleList.isNotEmpty()) {
                        FlowRow(
                            horizontalArrangement = Arrangement.spacedBy(6.dp),
                            verticalArrangement = Arrangement.spacedBy(6.dp),
                        ) {
                            compatibleList.forEach { item ->
                                Surface(
                                    shape = RoundedCornerShape(20.dp),
                                    color = KtGreenSoft,
                                    border = BorderStroke(1.dp, KtGreen),
                                ) {
                                    Row(
                                        modifier = Modifier.padding(start = 10.dp, end = 6.dp, top = 5.dp, bottom = 5.dp),
                                        verticalAlignment = Alignment.CenterVertically,
                                    ) {
                                        Text(item, fontSize = 12.sp, fontWeight = FontWeight.SemiBold, color = KtGreenDark)
                                        Spacer(Modifier.width(4.dp))
                                        Icon(
                                            Icons.Filled.Close,
                                            contentDescription = "Ukloni",
                                            tint = KtGreenDark,
                                            modifier = Modifier
                                                .size(16.dp)
                                                .clickable { compatibleList = compatibleList - item },
                                        )
                                    }
                                }
                            }
                        }
                    }

                    FieldLabel("Brend")
                    Row(
                        modifier = Modifier.horizontalScroll(rememberScrollState()),
                        horizontalArrangement = Arrangement.spacedBy(6.dp),
                    ) {
                        brands.take(12).forEach { b ->
                            KtChoiceChip(
                                label = b,
                                selected = brand.equals(b, ignoreCase = true),
                                compact = true,
                                onClick = { brand = if (brand.equals(b, ignoreCase = true)) "" else b },
                            )
                        }
                    }

                    FieldLabel("Originalnost")
                    FlowRow(
                        horizontalArrangement = Arrangement.spacedBy(8.dp),
                        verticalArrangement = Arrangement.spacedBy(8.dp),
                    ) {
                        originalityOptions.forEach { orig ->
                            KtChoiceChip(
                                label = orig,
                                selected = originality == orig,
                                compact = true,
                                onClick = { originality = orig },
                            )
                        }
                    }

                    FieldLabel("Stanje")
                    Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                        partsConditions.forEach { c ->
                            KtChoiceChip(
                                label = c,
                                selected = condition == c,
                                onClick = { condition = c },
                            )
                        }
                    }
                }

                // ---------- PANEL: SERVIS ----------
                if (adType == "servis") {
                    FieldLabel("Vrste usluga")
                    FlowRow(
                        horizontalArrangement = Arrangement.spacedBy(7.dp),
                        verticalArrangement = Arrangement.spacedBy(7.dp),
                    ) {
                        serviceTypeOptions.forEach { svc ->
                            val on = svc.key in selectedServiceTypes
                            KtChoiceChip(
                                label = svc.label,
                                selected = on,
                                compact = true,
                                showCheck = true,
                                onClick = {
                                    selectedServiceTypes = if (on) selectedServiceTypes - svc.key else selectedServiceTypes + svc.key
                                },
                            )
                        }
                    }

                    FieldLabel("Brendovi koje servisirate")
                    FlowRow(
                        horizontalArrangement = Arrangement.spacedBy(7.dp),
                        verticalArrangement = Arrangement.spacedBy(7.dp),
                    ) {
                        brands.take(12).forEach { b ->
                            val on = b in selectedSupportedBrands
                            KtChoiceChip(
                                label = b,
                                selected = on,
                                compact = true,
                                showCheck = true,
                                onClick = {
                                    selectedSupportedBrands = if (on) selectedSupportedBrands - b else selectedSupportedBrands + b
                                },
                            )
                        }
                    }

                    Row(
                        modifier = Modifier.fillMaxWidth(),
                        horizontalArrangement = Arrangement.SpaceBetween,
                        verticalAlignment = Alignment.CenterVertically,
                    ) {
                        Text("Garancija na rad", fontSize = 13.sp, fontWeight = FontWeight.SemiBold)
                        Switch(
                            checked = hasWorkWarranty,
                            onCheckedChange = { hasWorkWarranty = it },
                            colors = SwitchDefaults.colors(checkedTrackColor = KtGreen),
                        )
                    }
                    AnimatedVisibility(visible = hasWorkWarranty) {
                        OutlinedTextField(
                            value = workWarrantyMonths,
                            onValueChange = { workWarrantyMonths = it.filter(Char::isDigit).take(2) },
                            label = { Text("Garancija na rad (meseci)") },
                            singleLine = true,
                            keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
                            shape = RoundedCornerShape(10.dp),
                            colors = ktFieldColors(),
                            modifier = Modifier.fillMaxWidth(),
                        )
                    }

                    FieldLabel("Dodatne pogodnosti")
                    FlowRow(
                        horizontalArrangement = Arrangement.spacedBy(7.dp),
                        verticalArrangement = Arrangement.spacedBy(7.dp),
                    ) {
                        serviceExtraOptions.forEach { ext ->
                            val on = ext.key in selectedServiceExtras
                            KtChoiceChip(
                                label = ext.label,
                                selected = on,
                                compact = true,
                                showCheck = true,
                                onClick = {
                                    selectedServiceExtras = if (on) selectedServiceExtras - ext.key else selectedServiceExtras + ext.key
                                },
                            )
                        }
                    }
                }

                // Live pregled automatskog naslova oglasa
                TitlePreviewCard(
                    title = title,
                    isEditing = showTitleEditor,
                    onToggleEdit = { showTitleEditor = !showTitleEditor },
                    onTitleChange = {
                        title = it
                        titleEditedManually = true
                    },
                    onResetAuto = {
                        titleEditedManually = false
                        title = composeSuggestedTitle()
                    },
                )
            }

            // =========================================================================
            // SEKCIJA 2: FOTOGRAFIJE
            // =========================================================================
            FormSectionCard(
                stepNumber = 2,
                title = "Fotografije (${selectedImages.size}/8)",
                subtitle = if (adType == "telefon" && listingType != "buy") {
                    "Prva slika je naslovna · oglasi sa slikama se prodaju 3× brže"
                } else {
                    "Dodaj fotografije (opciono) · prva slika je naslovna"
                },
                completed = step2Done,
            ) {
                if (selectedImages.isEmpty()) {
                    Box(
                        modifier = Modifier
                            .fillMaxWidth()
                            .clip(RoundedCornerShape(14.dp))
                            .background(KtGreenSoft.copy(alpha = 0.55f))
                            .border(1.5.dp, KtGreen.copy(alpha = 0.35f), RoundedCornerShape(14.dp))
                            .clickable {
                                galleryPicker.launch(
                                    PickVisualMediaRequest(ActivityResultContracts.PickVisualMedia.ImageOnly)
                                )
                            }
                            .padding(vertical = 20.dp, horizontal = 14.dp),
                        contentAlignment = Alignment.Center,
                    ) {
                        Column(
                            horizontalAlignment = Alignment.CenterHorizontally,
                            verticalArrangement = Arrangement.spacedBy(6.dp),
                        ) {
                            Box(
                                modifier = Modifier
                                    .size(46.dp)
                                    .clip(CircleShape)
                                    .background(KtGreen),
                                contentAlignment = Alignment.Center,
                            ) {
                                Icon(Icons.Filled.AddAPhoto, contentDescription = null, tint = Color.White, modifier = Modifier.size(22.dp))
                            }
                            Text(
                                text = "Dodaj fotografije uređaja",
                                fontWeight = FontWeight.Bold,
                                fontSize = 14.sp,
                                color = KtGreenDark,
                            )
                            Text(
                                text = "Automatska kompresija · do 8 slika",
                                fontSize = 12.sp,
                                color = MaterialTheme.colorScheme.onSurfaceVariant,
                            )
                        }
                    }
                } else {
                    Row(
                        horizontalArrangement = Arrangement.spacedBy(10.dp),
                        modifier = Modifier.horizontalScroll(rememberScrollState()),
                    ) {
                        selectedImages.forEachIndexed { idx, uri ->
                            Box(
                                modifier = Modifier
                                    .size(96.dp)
                                    .clip(RoundedCornerShape(12.dp))
                                    .border(
                                        width = if (idx == 0) 2.dp else 1.dp,
                                        color = if (idx == 0) KtGreen else MaterialTheme.colorScheme.outline,
                                        shape = RoundedCornerShape(12.dp),
                                    )
                                    .clickable {
                                        if (idx > 0) {
                                            val reordered = selectedImages.toMutableList()
                                            val picked = reordered.removeAt(idx)
                                            reordered.add(0, picked)
                                            selectedImages = reordered
                                            onShowMessage("Slika je postavljena kao naslovna.")
                                        }
                                    },
                            ) {
                                AsyncImage(
                                    model = uri,
                                    contentDescription = null,
                                    contentScale = ContentScale.Crop,
                                    modifier = Modifier.fillMaxSize(),
                                )
                                // X ukloni
                                Box(
                                    modifier = Modifier
                                        .align(Alignment.TopEnd)
                                        .padding(4.dp)
                                        .size(22.dp)
                                        .clip(CircleShape)
                                        .background(Color(0xCC000000))
                                        .clickable {
                                            selectedImages = selectedImages.filterIndexed { i, _ -> i != idx }
                                        },
                                    contentAlignment = Alignment.Center,
                                ) {
                                    Icon(Icons.Filled.Close, contentDescription = "Ukloni", tint = Color.White, modifier = Modifier.size(13.dp))
                                }
                                // Naslovna bedž na prvoj slici
                                if (idx == 0) {
                                    Box(
                                        modifier = Modifier
                                            .align(Alignment.BottomCenter)
                                            .fillMaxWidth()
                                            .background(KtGreen.copy(alpha = 0.92f))
                                            .padding(vertical = 3.dp),
                                        contentAlignment = Alignment.Center,
                                    ) {
                                        Text(
                                            text = "NASLOVNA",
                                            color = Color.White,
                                            fontSize = 9.sp,
                                            fontWeight = FontWeight.ExtraBold,
                                            letterSpacing = 0.5.sp,
                                        )
                                    }
                                } else {
                                    Box(
                                        modifier = Modifier
                                            .align(Alignment.BottomStart)
                                            .padding(4.dp)
                                            .clip(RoundedCornerShape(6.dp))
                                            .background(Color(0x99000000))
                                            .padding(horizontal = 5.dp, vertical = 2.dp),
                                    ) {
                                        Icon(Icons.Filled.Star, contentDescription = "Postavi kao naslovnu", tint = Color.White, modifier = Modifier.size(11.dp))
                                    }
                                }
                            }
                        }
                    }
                    Text(
                        text = "Savet: dodirni bilo koju sliku da je postaviš kao naslovnu.",
                        fontSize = 11.sp,
                        color = MaterialTheme.colorScheme.onSurfaceVariant,
                    )
                }

                Row(horizontalArrangement = Arrangement.spacedBy(8.dp), modifier = Modifier.fillMaxWidth()) {
                    OutlinedButton(
                        onClick = {
                            galleryPicker.launch(
                                PickVisualMediaRequest(ActivityResultContracts.PickVisualMedia.ImageOnly)
                            )
                        },
                        shape = RoundedCornerShape(10.dp),
                        border = BorderStroke(1.dp, KtGreen.copy(alpha = 0.5f)),
                        colors = ButtonDefaults.outlinedButtonColors(contentColor = KtGreenDark),
                        modifier = Modifier.weight(1f),
                    ) {
                        Icon(Icons.Filled.PhotoLibrary, contentDescription = null, modifier = Modifier.size(18.dp))
                        Spacer(Modifier.width(6.dp))
                        Text("Galerija", fontWeight = FontWeight.SemiBold)
                    }
                    OutlinedButton(
                        onClick = ::launchCamera,
                        shape = RoundedCornerShape(10.dp),
                        border = BorderStroke(1.dp, KtGreen.copy(alpha = 0.5f)),
                        colors = ButtonDefaults.outlinedButtonColors(contentColor = KtGreenDark),
                        modifier = Modifier.weight(1f),
                    ) {
                        Icon(Icons.Filled.AddAPhoto, contentDescription = null, modifier = Modifier.size(18.dp))
                        Spacer(Modifier.width(6.dp))
                        Text("Kamera", fontWeight = FontWeight.SemiBold)
                    }
                }
            }

            // =========================================================================
            // SEKCIJA 3: CENA, LOKACIJA, KONTAKT I OPIS
            // =========================================================================
            FormSectionCard(
                stepNumber = 3,
                title = "Cena, lokacija i opis",
                subtitle = "Dodaj cenu, grad i kratak opis",
                completed = step3Done,
            ) {
                FieldLabel(
                    when {
                        listingType == "buy" -> "Budžet do"
                        adType == "servis" -> "Cena usluge"
                        else -> "Cena"
                    }
                )
                KtSegmentedControl(
                    options = listOf("fixed" to "Iznos", "negotiable" to "Po dogovoru"),
                    selectedKey = if (priceOpen) "negotiable" else "fixed",
                    onSelect = { priceOpen = (it == "negotiable") },
                )

                AnimatedVisibility(visible = !priceOpen) {
                    Column(verticalArrangement = Arrangement.spacedBy(6.dp)) {
                        Row(
                            modifier = Modifier.fillMaxWidth(),
                            horizontalArrangement = Arrangement.spacedBy(8.dp),
                            verticalAlignment = Alignment.CenterVertically,
                        ) {
                            OutlinedTextField(
                                value = price,
                                onValueChange = { price = it.filter(Char::isDigit).take(7) },
                                placeholder = { Text(if (currency == "eur") "npr. 650" else "npr. 75000") },
                                suffix = {
                                    Text(
                                        text = if (currency == "eur") "€" else "din",
                                        fontWeight = FontWeight.Bold,
                                        color = KtGreen,
                                    )
                                },
                                singleLine = true,
                                keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
                                shape = RoundedCornerShape(12.dp),
                                colors = ktFieldColors(),
                                modifier = Modifier.weight(1f),
                            )
                            // EUR / RSD toggle
                            Row(
                                modifier = Modifier
                                    .clip(RoundedCornerShape(12.dp))
                                    .background(MaterialTheme.colorScheme.surfaceVariant)
                                    .padding(3.dp),
                            ) {
                                listOf("eur" to "EUR", "rsd" to "RSD").forEach { (curKey, curLbl) ->
                                    val on = currency == curKey
                                    Box(
                                        modifier = Modifier
                                            .clip(RoundedCornerShape(9.dp))
                                            .background(if (on) KtGreen else Color.Transparent)
                                            .clickable { currency = curKey }
                                            .padding(horizontal = 12.dp, vertical = 12.dp),
                                    ) {
                                        Text(
                                            text = curLbl,
                                            fontSize = 12.sp,
                                            fontWeight = FontWeight.Bold,
                                            color = if (on) Color.White else MaterialTheme.colorScheme.onSurfaceVariant,
                                        )
                                    }
                                }
                            }
                        }

                        // Live NBS konverzija EUR <-> RSD
                        val numericPrice = price.toLongOrNull() ?: 0L
                        if (numericPrice > 0L) {
                            val nf = remember { NumberFormat.getNumberInstance(Locale("sr", "RS")) }
                            val converted = if (currency == "eur") {
                                "≈ ${nf.format((numericPrice * eurRsdRate).roundToInt())} din (NBS kurs ${"%.1f".format(eurRsdRate)})"
                            } else {
                                "≈ ${nf.format((numericPrice / eurRsdRate).roundToInt())} € (NBS kurs ${"%.1f".format(eurRsdRate)})"
                            }
                            Text(
                                text = converted,
                                fontSize = 12.sp,
                                fontWeight = FontWeight.Medium,
                                color = KtGreenDark,
                                modifier = Modifier.padding(start = 4.dp),
                            )
                        }
                    }
                }

                // Kategorija u izlogu (ako korisnik ima izlog)
                if (shopCategories.isNotEmpty()) {
                    FieldLabel("Kategorija u tvom izlogu")
                    Row(
                        modifier = Modifier.horizontalScroll(rememberScrollState()),
                        horizontalArrangement = Arrangement.spacedBy(6.dp),
                    ) {
                        KtChoiceChip(
                            label = "Bez kategorije",
                            selected = selectedShopCategoryId.isBlank(),
                            compact = true,
                            onClick = { selectedShopCategoryId = "" },
                        )
                        shopCategories.forEach { sc ->
                            KtChoiceChip(
                                label = sc.label,
                                selected = selectedShopCategoryId == sc.key,
                                compact = true,
                                onClick = { selectedShopCategoryId = sc.key },
                            )
                        }
                    }
                }

                // Grad sa LIVE Autocomplete-om iz baze
                FieldLabel("Grad / Lokacija *")
                OutlinedTextField(
                    value = location,
                    onValueChange = {
                        location = it
                        showCityDropdown = true
                    },
                    placeholder = { Text("Počni da kucaš grad (npr. Beograd, Novi Pazar…)") },
                    leadingIcon = { Icon(Icons.Filled.LocationOn, contentDescription = null, tint = KtGreen) },
                    trailingIcon = {
                        if (location.isNotEmpty()) {
                            IconButton(onClick = {
                                location = ""
                                showCityDropdown = true
                            }) {
                                Icon(Icons.Filled.Close, contentDescription = "Obriši", modifier = Modifier.size(18.dp))
                            }
                        }
                    },
                    singleLine = true,
                    shape = RoundedCornerShape(12.dp),
                    colors = ktFieldColors(),
                    modifier = Modifier.fillMaxWidth(),
                )
                AnimatedVisibility(
                    visible = showCityDropdown && citySuggestions.isNotEmpty() &&
                        !(citySuggestions.size == 1 && citySuggestions.first().equals(location.trim(), ignoreCase = true))
                ) {
                    SimpleAutocompleteDropdown(
                        items = citySuggestions,
                        icon = Icons.Filled.LocationOn,
                        onSelect = {
                            location = it
                            showCityDropdown = false
                        },
                    )
                }
                Row(
                    horizontalArrangement = Arrangement.spacedBy(6.dp),
                    modifier = Modifier.horizontalScroll(rememberScrollState()),
                ) {
                    cities.take(8).forEach { c ->
                        KtChoiceChip(
                            label = c,
                            selected = location.equals(c, ignoreCase = true),
                            compact = true,
                            onClick = {
                                location = c
                                showCityDropdown = false
                            },
                        )
                    }
                }

                // Kontakt telefon
                FieldLabel("Kontakt telefon")
                OutlinedTextField(
                    value = contactPhone,
                    onValueChange = { contactPhone = it },
                    placeholder = { Text("npr. 064 123 4567") },
                    leadingIcon = { Icon(Icons.Filled.Phone, contentDescription = null, tint = KtGreen) },
                    singleLine = true,
                    keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Phone),
                    shape = RoundedCornerShape(12.dp),
                    colors = ktFieldColors(),
                    modifier = Modifier.fillMaxWidth(),
                )

                // Opis sa "Predloži opis" dugmetom
                Row(
                    modifier = Modifier.fillMaxWidth(),
                    horizontalArrangement = Arrangement.SpaceBetween,
                    verticalAlignment = Alignment.CenterVertically,
                ) {
                    FieldLabel("Opis oglasa *")
                    Surface(
                        shape = RoundedCornerShape(20.dp),
                        color = KtGreenSoft,
                        border = BorderStroke(1.dp, KtGreen.copy(alpha = 0.45f)),
                        modifier = Modifier.clickable {
                            description = generateSuggestedDescription()
                            onShowMessage("Opis je predložen — možeš ga slobodno izmeniti.")
                        },
                    ) {
                        Row(
                            modifier = Modifier.padding(horizontal = 10.dp, vertical = 5.dp),
                            verticalAlignment = Alignment.CenterVertically,
                            horizontalArrangement = Arrangement.spacedBy(4.dp),
                        ) {
                            Icon(Icons.Filled.AutoAwesome, contentDescription = null, tint = KtGreenDark, modifier = Modifier.size(14.dp))
                            Text("Predloži opis", fontSize = 12.sp, fontWeight = FontWeight.Bold, color = KtGreenDark)
                        }
                    }
                }
                OutlinedTextField(
                    value = description,
                    onValueChange = { description = it },
                    placeholder = { Text("Stanje ekrana i kućišta, da li ide kutija/punjač, preuzimanje…") },
                    minLines = 4,
                    maxLines = 8,
                    shape = RoundedCornerShape(12.dp),
                    colors = ktFieldColors(),
                    supportingText = {
                        val len = description.trim().length
                        Text(
                            text = if (len < 10) "Još ${10 - len} karaktera do minimuma" else "$len karaktera",
                            color = if (len in 1..9) MaterialTheme.colorScheme.error else MaterialTheme.colorScheme.onSurfaceVariant,
                        )
                    },
                    modifier = Modifier.fillMaxWidth(),
                )
            }

            // =========================================================================
            // GLAVNO DUGME ZA OBJAVU
            // =========================================================================
            Button(
                onClick = {
                    val effectiveTitle = title.trim().ifBlank { composeSuggestedTitle().trim() }
                    if (effectiveTitle.length < 3) {
                        onShowMessage("Izaberi model iz liste ili unesi naslov oglasa (bar 3 karaktera).")
                        return@Button
                    }
                    if (!priceOpen && adType != "servis" && (price.toIntOrNull() ?: 0) <= 0) {
                        onShowMessage("Unesi cenu ili izaberi 'Po dogovoru'.")
                        return@Button
                    }
                    if (location.isBlank()) {
                        onShowMessage("Unesi grad / lokaciju.")
                        return@Button
                    }
                    if (description.trim().length < 10) {
                        onShowMessage("Opis mora imati najmanje 10 karaktera (klikni 'Predloži opis' za brzi tekst).")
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
                            listingType = if (adType == "servis") "service" else listingType,
                            title = effectiveTitle,
                            brand = brand,
                            model = model,
                            storage = storage,
                            conditionState = condition,
                            batteryHealth = if (adType == "telefon" && !batteryUnknown) batterySlider.roundToInt() else null,
                            price = price,
                            priceOpen = priceOpen,
                            currency = currency,
                            location = location,
                            contactPhone = contactPhone,
                            description = description,
                            imageUris = selectedImages,
                            phoneModelId = phoneModelId,
                            phoneVariantId = phoneVariantId,
                            deviceType = deviceType,
                            ram = ram,
                            color = color,
                            simStatus = simStatus,
                            hasWarranty = hasWarranty,
                            warrantyMonths = warrantyMonths,
                            accessories = selectedAccessories.toList(),
                            tradeFor = tradeFor,
                            partsKind = selectedPartsKind?.key.orEmpty(),
                            categoryGroup = selectedPartsKind?.categoryGroup.orEmpty(),
                            equipmentType = selectedPartsKind?.equipmentType.orEmpty(),
                            compatibleModels = compatibleList.joinToString(", "),
                            originality = originality,
                            serviceTypes = selectedServiceTypes.toList(),
                            supportedBrands = selectedSupportedBrands.toList(),
                            serviceExtras = selectedServiceExtras.toList(),
                            hasWorkWarranty = hasWorkWarranty,
                            workWarrantyMonths = workWarrantyMonths,
                            shopCategoryId = selectedShopCategoryId,
                        ).onSuccess { res ->
                            onShowMessage("Oglas je uspešno objavljen!")
                            // Reset forme (zadrži lokaciju i telefon radi brže sledeće objave)
                            selectedCatalogModel = null
                            phoneQuery = ""
                            brand = ""
                            brandQuery = ""
                            model = ""
                            phoneModelId = ""
                            phoneVariantId = ""
                            storage = ""
                            ram = ""
                            color = ""
                            simStatus = ""
                            hasWarranty = false
                            warrantyMonths = ""
                            selectedAccessories = emptySet()
                            tradeFor = ""
                            compatibleList = emptyList()
                            title = ""
                            titleEditedManually = false
                            showTitleEditor = false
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
                colors = ButtonDefaults.buttonColors(containerColor = KtGreen, contentColor = Color.White),
                modifier = Modifier
                    .fillMaxWidth()
                    .height(54.dp),
                shape = RoundedCornerShape(14.dp),
            ) {
                if (isSubmitting) {
                    CircularProgressIndicator(modifier = Modifier.size(20.dp), color = Color.White, strokeWidth = 2.5.dp)
                    Spacer(Modifier.width(10.dp))
                    Text("Objavljivanje…", fontWeight = FontWeight.Bold, fontSize = 15.sp)
                } else {
                    Icon(Icons.Filled.CheckCircle, contentDescription = null, modifier = Modifier.size(20.dp))
                    Spacer(Modifier.width(8.dp))
                    Text("Objavi oglas besplatno", fontSize = 16.sp, fontWeight = FontWeight.ExtraBold)
                }
            }
            Text(
                text = "Oglas se odmah pojavljuje na KupiTelefon.rs i u mobilnoj aplikaciji.",
                fontSize = 11.sp,
                color = MaterialTheme.colorScheme.onSurfaceVariant,
                modifier = Modifier.align(Alignment.CenterHorizontally),
            )
            Spacer(Modifier.height(14.dp))
        }
    }
}

// =========================================================================
// REUSABLE PRO UI KOMPONENTE ZA FORMU
// =========================================================================

@Composable
private fun StepProgressStrip(
    step1Done: Boolean,
    step2Done: Boolean,
    step3Done: Boolean,
) {
    Row(
        modifier = Modifier
            .fillMaxWidth()
            .background(MaterialTheme.colorScheme.surface)
            .padding(horizontal = 14.dp, vertical = 8.dp),
        horizontalArrangement = Arrangement.spacedBy(8.dp),
        verticalAlignment = Alignment.CenterVertically,
    ) {
        StepBadgeItem(number = 1, label = "Uređaj", done = step1Done, active = !step1Done, modifier = Modifier.weight(1f))
        StepBadgeItem(number = 2, label = "Slike", done = step2Done, active = step1Done && !step2Done, modifier = Modifier.weight(1f))
        StepBadgeItem(number = 3, label = "Cena", done = step3Done, active = step1Done && step2Done && !step3Done, modifier = Modifier.weight(1f))
    }
}

@Composable
private fun StepBadgeItem(
    number: Int,
    label: String,
    done: Boolean,
    active: Boolean,
    modifier: Modifier = Modifier,
) {
    val bg = when {
        done -> KtGreenSoft
        active -> KtGreenSoft.copy(alpha = 0.45f)
        else -> MaterialTheme.colorScheme.surfaceVariant
    }
    val textColor = when {
        done || active -> KtGreenDark
        else -> MaterialTheme.colorScheme.onSurfaceVariant
    }
    Row(
        modifier = modifier
            .clip(RoundedCornerShape(10.dp))
            .background(bg)
            .padding(horizontal = 8.dp, vertical = 6.dp),
        verticalAlignment = Alignment.CenterVertically,
        horizontalArrangement = Arrangement.Center,
    ) {
        Box(
            modifier = Modifier
                .size(18.dp)
                .clip(CircleShape)
                .background(if (done || active) KtGreen else MaterialTheme.colorScheme.outline),
            contentAlignment = Alignment.Center,
        ) {
            if (done) {
                Icon(Icons.Filled.Check, contentDescription = null, tint = Color.White, modifier = Modifier.size(12.dp))
            } else {
                Text(number.toString(), color = Color.White, fontSize = 10.sp, fontWeight = FontWeight.Bold)
            }
        }
        Spacer(Modifier.width(5.dp))
        Text(
            text = label,
            fontSize = 12.sp,
            fontWeight = if (done || active) FontWeight.Bold else FontWeight.Medium,
            color = textColor,
            maxLines = 1,
        )
    }
}

@Composable
private fun FormSectionCard(
    stepNumber: Int,
    title: String,
    subtitle: String,
    completed: Boolean,
    content: @Composable () -> Unit,
) {
    Card(
        shape = RoundedCornerShape(16.dp),
        colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
        border = BorderStroke(1.dp, MaterialTheme.colorScheme.outline),
        elevation = CardDefaults.cardElevation(defaultElevation = 0.5.dp),
        modifier = Modifier.fillMaxWidth(),
    ) {
        Column(
            modifier = Modifier.padding(14.dp),
            verticalArrangement = Arrangement.spacedBy(11.dp),
        ) {
            Row(
                verticalAlignment = Alignment.CenterVertically,
                horizontalArrangement = Arrangement.spacedBy(10.dp),
            ) {
                Box(
                    modifier = Modifier
                        .size(28.dp)
                        .clip(CircleShape)
                        .background(if (completed) KtGreen else KtGreenSoft),
                    contentAlignment = Alignment.Center,
                ) {
                    if (completed) {
                        Icon(Icons.Filled.Check, contentDescription = null, tint = Color.White, modifier = Modifier.size(16.dp))
                    } else {
                        Text(
                            text = stepNumber.toString(),
                            color = KtGreenDark,
                            fontWeight = FontWeight.ExtraBold,
                            fontSize = 13.sp,
                        )
                    }
                }
                Column {
                    Text(title, fontWeight = FontWeight.ExtraBold, fontSize = 15.sp, color = MaterialTheme.colorScheme.onSurface)
                    Text(subtitle, fontSize = 11.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                }
            }
            HorizontalDivider(color = MaterialTheme.colorScheme.outline.copy(alpha = 0.6f))
            content()
        }
    }
}

@Composable
private fun CategoryTile(
    title: String,
    subtitle: String,
    icon: ImageVector,
    selected: Boolean,
    enabled: Boolean = true,
    modifier: Modifier = Modifier,
    onClick: () -> Unit,
) {
    val bg = when {
        selected -> KtGreenSoft
        !enabled -> MaterialTheme.colorScheme.surfaceVariant.copy(alpha = 0.5f)
        else -> MaterialTheme.colorScheme.surface
    }
    val borderColor = if (selected) KtGreen else MaterialTheme.colorScheme.outline
    Surface(
        shape = RoundedCornerShape(14.dp),
        color = bg,
        border = BorderStroke(if (selected) 2.dp else 1.dp, borderColor),
        modifier = modifier.clickable(onClick = onClick),
    ) {
        Column(
            modifier = Modifier.padding(horizontal = 8.dp, vertical = 12.dp),
            horizontalAlignment = Alignment.CenterHorizontally,
            verticalArrangement = Arrangement.spacedBy(5.dp),
        ) {
            Box(
                modifier = Modifier
                    .size(34.dp)
                    .clip(CircleShape)
                    .background(if (selected) KtGreen else MaterialTheme.colorScheme.surfaceVariant),
                contentAlignment = Alignment.Center,
            ) {
                Icon(
                    imageVector = icon,
                    contentDescription = null,
                    tint = if (selected) Color.White else MaterialTheme.colorScheme.onSurfaceVariant,
                    modifier = Modifier.size(18.dp),
                )
            }
            Text(
                text = title,
                fontWeight = FontWeight.Bold,
                fontSize = 13.sp,
                color = if (selected) KtGreenDark else MaterialTheme.colorScheme.onSurface,
                maxLines = 1,
                overflow = TextOverflow.Ellipsis,
            )
            Text(
                text = subtitle,
                fontSize = 10.sp,
                color = MaterialTheme.colorScheme.onSurfaceVariant,
                maxLines = 1,
                overflow = TextOverflow.Ellipsis,
            )
        }
    }
}

@Composable
private fun KtSegmentedControl(
    options: List<Pair<String, String>>,
    selectedKey: String,
    onSelect: (String) -> Unit,
) {
    Row(
        modifier = Modifier
            .fillMaxWidth()
            .clip(RoundedCornerShape(12.dp))
            .background(MaterialTheme.colorScheme.surfaceVariant)
            .padding(4.dp),
        horizontalArrangement = Arrangement.spacedBy(4.dp),
    ) {
        options.forEach { (key, label) ->
            val selected = key == selectedKey
            Surface(
                shape = RoundedCornerShape(9.dp),
                color = if (selected) KtGreen else Color.Transparent,
                shadowElevation = if (selected) 1.dp else 0.dp,
                modifier = Modifier
                    .weight(1f)
                    .clickable { onSelect(key) },
            ) {
                Box(
                    modifier = Modifier.padding(vertical = 9.dp),
                    contentAlignment = Alignment.Center,
                ) {
                    Text(
                        text = label,
                        fontSize = 13.sp,
                        fontWeight = if (selected) FontWeight.Bold else FontWeight.Medium,
                        color = if (selected) Color.White else MaterialTheme.colorScheme.onSurfaceVariant,
                        maxLines = 1,
                    )
                }
            }
        }
    }
}

@Composable
private fun KtChoiceChip(
    label: String,
    selected: Boolean,
    compact: Boolean = false,
    showCheck: Boolean = false,
    onClick: () -> Unit,
) {
    Surface(
        shape = RoundedCornerShape(10.dp),
        color = if (selected) KtGreen else MaterialTheme.colorScheme.surface,
        border = BorderStroke(1.dp, if (selected) KtGreen else MaterialTheme.colorScheme.outline),
        modifier = Modifier.clickable(onClick = onClick),
    ) {
        Row(
            modifier = Modifier.padding(
                horizontal = if (compact) 11.dp else 13.dp,
                vertical = if (compact) 7.dp else 9.dp,
            ),
            verticalAlignment = Alignment.CenterVertically,
            horizontalArrangement = Arrangement.spacedBy(5.dp),
        ) {
            if (selected && showCheck) {
                Icon(Icons.Filled.Check, contentDescription = null, tint = Color.White, modifier = Modifier.size(14.dp))
            }
            Text(
                text = label,
                fontSize = if (compact) 12.sp else 13.sp,
                fontWeight = if (selected) FontWeight.Bold else FontWeight.Medium,
                color = if (selected) Color.White else MaterialTheme.colorScheme.onSurface,
                maxLines = 1,
            )
        }
    }
}

@Composable
private fun SelectedModelBanner(
    model: CatalogModel,
    onChange: () -> Unit,
) {
    Surface(
        shape = RoundedCornerShape(12.dp),
        color = KtGreenSoft,
        border = BorderStroke(1.5.dp, KtGreen),
        modifier = Modifier.fillMaxWidth(),
    ) {
        Row(
            modifier = Modifier.padding(horizontal = 12.dp, vertical = 10.dp),
            verticalAlignment = Alignment.CenterVertically,
            horizontalArrangement = Arrangement.SpaceBetween,
        ) {
            Row(
                verticalAlignment = Alignment.CenterVertically,
                horizontalArrangement = Arrangement.spacedBy(10.dp),
                modifier = Modifier.weight(1f),
            ) {
                Icon(Icons.Filled.CheckCircle, contentDescription = null, tint = KtGreen, modifier = Modifier.size(22.dp))
                Column {
                    Text(
                        text = model.label,
                        fontWeight = FontWeight.ExtraBold,
                        fontSize = 15.sp,
                        color = KtGreenDark,
                        maxLines = 1,
                        overflow = TextOverflow.Ellipsis,
                    )
                    val meta = buildList {
                        if (model.brand.isNotBlank()) add(model.brand)
                        if (model.ram.isNotBlank()) add("${model.ram} RAM")
                        if (model.variants.isNotEmpty()) add(model.variants.joinToString(" / ") { it.storage })
                    }.joinToString(" · ")
                    if (meta.isNotBlank()) {
                        Text(
                            text = meta,
                            fontSize = 11.sp,
                            color = KtGreenDark.copy(alpha = 0.8f),
                            maxLines = 1,
                            overflow = TextOverflow.Ellipsis,
                        )
                    }
                }
            }
            TextButton(onClick = onChange) {
                Text("Promeni", fontWeight = FontWeight.Bold, color = KtGreenDark, fontSize = 12.sp)
            }
        }
    }
}

@Composable
private fun ModelAutocompleteDropdown(
    suggestions: List<CatalogModel>,
    onSelect: (CatalogModel) -> Unit,
    onDismiss: () -> Unit,
) {
    Card(
        shape = RoundedCornerShape(12.dp),
        colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
        border = BorderStroke(1.dp, KtGreen.copy(alpha = 0.4f)),
        elevation = CardDefaults.cardElevation(defaultElevation = 4.dp),
        modifier = Modifier.fillMaxWidth(),
    ) {
        Column {
            suggestions.forEachIndexed { idx, item ->
                Row(
                    modifier = Modifier
                        .fillMaxWidth()
                        .clickable { onSelect(item) }
                        .padding(horizontal = 12.dp, vertical = 10.dp),
                    verticalAlignment = Alignment.CenterVertically,
                    horizontalArrangement = Arrangement.spacedBy(10.dp),
                ) {
                    Box(
                        modifier = Modifier
                            .size(30.dp)
                            .clip(CircleShape)
                            .background(KtGreenSoft),
                        contentAlignment = Alignment.Center,
                    ) {
                        Icon(Icons.Filled.Smartphone, contentDescription = null, tint = KtGreen, modifier = Modifier.size(16.dp))
                    }
                    Column(modifier = Modifier.weight(1f)) {
                        Text(
                            text = item.label,
                            fontWeight = FontWeight.SemiBold,
                            fontSize = 14.sp,
                            color = MaterialTheme.colorScheme.onSurface,
                            maxLines = 1,
                            overflow = TextOverflow.Ellipsis,
                        )
                        val sub = buildList {
                            if (item.brand.isNotBlank()) add(item.brand)
                            if (item.variants.isNotEmpty()) add(item.variants.take(4).joinToString(" · ") { it.storage })
                        }.joinToString(" • ")
                        if (sub.isNotBlank()) {
                            Text(
                                text = sub,
                                fontSize = 11.sp,
                                color = MaterialTheme.colorScheme.onSurfaceVariant,
                                maxLines = 1,
                                overflow = TextOverflow.Ellipsis,
                            )
                        }
                    }
                    val badgeText = when {
                        item.id.isNotBlank() -> "Katalog"
                        item.source == "db" || item.source == "live" -> "Iz baze"
                        else -> "Predlog"
                    }
                    Box(
                        modifier = Modifier
                            .clip(RoundedCornerShape(6.dp))
                            .background(if (item.id.isNotBlank()) KtGreenSoft else MaterialTheme.colorScheme.surfaceVariant)
                            .padding(horizontal = 6.dp, vertical = 2.dp),
                    ) {
                        Text(
                            text = badgeText,
                            fontSize = 10.sp,
                            fontWeight = FontWeight.SemiBold,
                            color = if (item.id.isNotBlank()) KtGreenDark else MaterialTheme.colorScheme.onSurfaceVariant,
                        )
                    }
                }
                if (idx < suggestions.lastIndex) {
                    HorizontalDivider(color = MaterialTheme.colorScheme.outline.copy(alpha = 0.5f))
                }
            }
            Row(
                modifier = Modifier
                    .fillMaxWidth()
                    .background(MaterialTheme.colorScheme.surfaceVariant.copy(alpha = 0.5f))
                    .clickable(onClick = onDismiss)
                    .padding(vertical = 6.dp),
                horizontalArrangement = Arrangement.Center,
            ) {
                Text("Zatvori predloge", fontSize = 11.sp, color = MaterialTheme.colorScheme.onSurfaceVariant, fontWeight = FontWeight.Medium)
            }
        }
    }
}

@Composable
private fun SimpleAutocompleteDropdown(
    items: List<String>,
    icon: ImageVector,
    onSelect: (String) -> Unit,
) {
    Card(
        shape = RoundedCornerShape(12.dp),
        colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
        border = BorderStroke(1.dp, KtGreen.copy(alpha = 0.4f)),
        elevation = CardDefaults.cardElevation(defaultElevation = 3.dp),
        modifier = Modifier.fillMaxWidth(),
    ) {
        Column {
            items.forEachIndexed { idx, value ->
                Row(
                    modifier = Modifier
                        .fillMaxWidth()
                        .clickable { onSelect(value) }
                        .padding(horizontal = 12.dp, vertical = 10.dp),
                    verticalAlignment = Alignment.CenterVertically,
                    horizontalArrangement = Arrangement.spacedBy(8.dp),
                ) {
                    Icon(icon, contentDescription = null, tint = KtGreen, modifier = Modifier.size(16.dp))
                    Text(value, fontSize = 14.sp, fontWeight = FontWeight.Medium, color = MaterialTheme.colorScheme.onSurface)
                }
                if (idx < items.lastIndex) {
                    HorizontalDivider(color = MaterialTheme.colorScheme.outline.copy(alpha = 0.5f))
                }
            }
        }
    }
}

@OptIn(ExperimentalLayoutApi::class)
@Composable
private fun BatteryHealthCard(
    batteryUnknown: Boolean,
    batteryPct: Float,
    onSetUnknown: (Boolean) -> Unit,
    onChangePct: (Float) -> Unit,
) {
    val pctInt = batteryPct.roundToInt()
    val bhColor = when {
        batteryUnknown -> MaterialTheme.colorScheme.onSurfaceVariant
        pctInt >= 85 -> KtGreen
        pctInt >= 75 -> Color(0xFFD97706)
        else -> Color(0xFFDC2626)
    }

    Column(
        modifier = Modifier
            .fillMaxWidth()
            .clip(RoundedCornerShape(12.dp))
            .background(MaterialTheme.colorScheme.surfaceVariant.copy(alpha = 0.45f))
            .border(1.dp, MaterialTheme.colorScheme.outline, RoundedCornerShape(12.dp))
            .padding(12.dp),
        verticalArrangement = Arrangement.spacedBy(8.dp),
    ) {
        Row(
            modifier = Modifier.fillMaxWidth(),
            horizontalArrangement = Arrangement.SpaceBetween,
            verticalAlignment = Alignment.CenterVertically,
        ) {
            Row(
                verticalAlignment = Alignment.CenterVertically,
                horizontalArrangement = Arrangement.spacedBy(6.dp),
            ) {
                Icon(Icons.Filled.BatteryChargingFull, contentDescription = null, tint = bhColor, modifier = Modifier.size(18.dp))
                Text("Zdravlje baterije (BH)", fontSize = 13.sp, fontWeight = FontWeight.Bold)
            }
            Box(
                modifier = Modifier
                    .clip(RoundedCornerShape(8.dp))
                    .background(bhColor.copy(alpha = 0.14f))
                    .padding(horizontal = 10.dp, vertical = 4.dp),
            ) {
                Text(
                    text = if (batteryUnknown) "Nepoznato" else "$pctInt%",
                    fontSize = 13.sp,
                    fontWeight = FontWeight.ExtraBold,
                    color = bhColor,
                )
            }
        }

        // Brzi izbor vrednosti jednim dodirom
        FlowRow(
            horizontalArrangement = Arrangement.spacedBy(6.dp),
            verticalArrangement = Arrangement.spacedBy(6.dp),
        ) {
            KtChoiceChip(
                label = "Ne znam",
                selected = batteryUnknown,
                compact = true,
                onClick = { onSetUnknown(true) },
            )
            listOf(100, 95, 90, 85, 80).forEach { preset ->
                KtChoiceChip(
                    label = "$preset%",
                    selected = !batteryUnknown && pctInt == preset,
                    compact = true,
                    onClick = { onChangePct(preset.toFloat()) },
                )
            }
        }

        AnimatedVisibility(visible = !batteryUnknown) {
            Column {
                Slider(
                    value = batteryPct,
                    onValueChange = onChangePct,
                    valueRange = 50f..100f,
                    steps = 49,
                    colors = SliderDefaults.colors(
                        thumbColor = bhColor,
                        activeTrackColor = bhColor,
                    ),
                )
                Row(
                    modifier = Modifier.fillMaxWidth(),
                    horizontalArrangement = Arrangement.SpaceBetween,
                ) {
                    Text("50%", fontSize = 10.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                    Text("75%", fontSize = 10.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                    Text("100%", fontSize = 10.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                }
            }
        }
    }
}

@Composable
private fun TitlePreviewCard(
    title: String,
    isEditing: Boolean,
    onToggleEdit: () -> Unit,
    onTitleChange: (String) -> Unit,
    onResetAuto: () -> Unit,
) {
    Column(
        modifier = Modifier
            .fillMaxWidth()
            .clip(RoundedCornerShape(12.dp))
            .background(KtGreenSoft.copy(alpha = 0.45f))
            .border(1.dp, KtGreen.copy(alpha = 0.35f), RoundedCornerShape(12.dp))
            .padding(11.dp),
        verticalArrangement = Arrangement.spacedBy(8.dp),
    ) {
        Row(
            modifier = Modifier.fillMaxWidth(),
            verticalAlignment = Alignment.CenterVertically,
            horizontalArrangement = Arrangement.SpaceBetween,
        ) {
            Column(modifier = Modifier.weight(1f)) {
                Text(
                    text = "NASLOV OGLASA",
                    fontSize = 10.sp,
                    fontWeight = FontWeight.Bold,
                    letterSpacing = 0.6.sp,
                    color = KtGreenDark,
                )
                Text(
                    text = title.ifBlank { "Biće sastavljen automatski čim izabereš model…" },
                    fontSize = 14.sp,
                    fontWeight = if (title.isNotBlank()) FontWeight.Bold else FontWeight.Normal,
                    color = if (title.isNotBlank()) MaterialTheme.colorScheme.onSurface else MaterialTheme.colorScheme.onSurfaceVariant,
                    maxLines = 2,
                    overflow = TextOverflow.Ellipsis,
                )
            }
            IconButton(onClick = onToggleEdit) {
                Icon(Icons.Filled.Edit, contentDescription = "Izmeni naslov", tint = KtGreenDark, modifier = Modifier.size(18.dp))
            }
        }
        AnimatedVisibility(visible = isEditing) {
            Column(verticalArrangement = Arrangement.spacedBy(6.dp)) {
                OutlinedTextField(
                    value = title,
                    onValueChange = onTitleChange,
                    label = { Text("Ručni naslov oglasa *") },
                    singleLine = true,
                    shape = RoundedCornerShape(10.dp),
                    colors = ktFieldColors(),
                    modifier = Modifier.fillMaxWidth(),
                )
                Row(horizontalArrangement = Arrangement.End, modifier = Modifier.fillMaxWidth()) {
                    TextButton(onClick = onResetAuto, contentPadding = PaddingValues(horizontal = 8.dp, vertical = 0.dp)) {
                        Icon(Icons.Filled.Refresh, contentDescription = null, modifier = Modifier.size(14.dp), tint = KtGreen)
                        Spacer(Modifier.width(4.dp))
                        Text("Vrati automatski predlog", fontSize = 12.sp, color = KtGreen, fontWeight = FontWeight.SemiBold)
                    }
                }
            }
        }
    }
}

@Composable
private fun FieldLabel(text: String) {
    Text(
        text = text,
        fontSize = 13.sp,
        fontWeight = FontWeight.Bold,
        color = MaterialTheme.colorScheme.onSurface,
    )
}

@Composable
private fun ktFieldColors() = OutlinedTextFieldDefaults.colors(
    focusedBorderColor = KtGreen,
    unfocusedBorderColor = MaterialTheme.colorScheme.outline,
    focusedLabelColor = KtGreen,
    cursorColor = KtGreen,
    focusedContainerColor = MaterialTheme.colorScheme.surface,
    unfocusedContainerColor = MaterialTheme.colorScheme.surface,
)

private fun guessBrandFromText(text: String, brands: List<String>): String {
    val low = text.lowercase()
    if (low.contains("iphone") || low.contains("ipad") || low.contains("airpods") || low.contains("apple")) return "Apple"
    if (low.contains("galaxy") || low.contains("samsung")) return "Samsung"
    if (low.contains("redmi") || low.contains("poco") || low.contains("xiaomi")) return "Xiaomi"
    if (low.contains("pixel")) return "Google"
    return brands.firstOrNull { b -> b != "Ostalo" && low.contains(b.lowercase()) }.orEmpty()
}
