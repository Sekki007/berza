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
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.text.KeyboardActions
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.AddAPhoto
import androidx.compose.material.icons.filled.AutoAwesome
import androidx.compose.material.icons.filled.BatteryChargingFull
import androidx.compose.material.icons.filled.Bolt
import androidx.compose.material.icons.filled.Build
import androidx.compose.material.icons.filled.Check
import androidx.compose.material.icons.filled.CheckCircle
import androidx.compose.material.icons.filled.Close
import androidx.compose.material.icons.filled.ContentPaste
import androidx.compose.material.icons.filled.Delete
import androidx.compose.material.icons.filled.Edit
import androidx.compose.material.icons.filled.ExpandLess
import androidx.compose.material.icons.filled.ExpandMore
import androidx.compose.material.icons.filled.Headphones
import androidx.compose.material.icons.filled.LocationOn
import androidx.compose.material.icons.filled.Lock
import androidx.compose.material.icons.filled.Phone
import androidx.compose.material.icons.filled.PhotoLibrary
import androidx.compose.material.icons.filled.Refresh
import androidx.compose.material.icons.filled.RotateLeft
import androidx.compose.material.icons.filled.RotateRight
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
import androidx.compose.runtime.mutableIntStateOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.saveable.rememberSaveable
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
import androidx.compose.ui.platform.LocalClipboardManager
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.platform.LocalDensity
import androidx.compose.ui.platform.LocalFocusManager
import androidx.compose.ui.zIndex
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.ImeAction
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.compose.ui.window.Dialog
import androidx.compose.ui.window.DialogProperties
import androidx.core.content.FileProvider
import coil.compose.AsyncImage
import kotlinx.coroutines.delay
import kotlinx.coroutines.launch
import rs.kupitelefon.app.data.CatalogDefaults
import rs.kupitelefon.app.data.SmartAdParser
import rs.kupitelefon.app.data.SmartParsedAd
import rs.kupitelefon.app.data.model.CatalogModel
import rs.kupitelefon.app.data.model.CatalogVariant
import rs.kupitelefon.app.data.model.KeyLabelOption
import rs.kupitelefon.app.data.model.PartsKindOption
import rs.kupitelefon.app.data.model.PriceEstimateResultResponse
import rs.kupitelefon.app.data.network.ImageCompressor
import rs.kupitelefon.app.data.repository.KupiTelefonRepository
import rs.kupitelefon.app.ui.components.EmptyState
import rs.kupitelefon.app.ui.theme.KtGreen
import rs.kupitelefon.app.ui.theme.KtSemanticColors
import rs.kupitelefon.app.ui.theme.LocalIsDarkTheme
import java.io.File
import java.text.NumberFormat
import java.util.Locale
import kotlin.math.roundToInt

private val QUICK_DESC_TAGS = listOf(
    "Novo neotpakovano",
    "Fiskalni račun",
    "Garancija 2 god",
    "Kutija i kabl",
    "Bez ogrebotina",
    "Cena fiksna",
    "Moguća zamena",
)

private val SMART_EXAMPLES = listOf(
    "iPhone 15 Pro Max 256GB BH 92% 850e",
    "S24 Ultra 512GB novo 950e Beograd",
    "Xiaomi 14 256GB kao novo 520e kutija",
)

@OptIn(ExperimentalMaterial3Api::class, ExperimentalLayoutApi::class)
@Composable
fun CreateAdScreen(
    repository: KupiTelefonRepository,
    onRequireLogin: () -> Unit,
    onAdPublished: (Int) -> Unit,
    onShowMessage: (String) -> Unit,
) {
    val context = LocalContext.current
    val focusManager = LocalFocusManager.current
    val scope = rememberCoroutineScope()
    val currentUser by repository.currentUser.collectAsState()

    // Režim rada: 3 koraka (kao na webu) vs ⚡ Brza objava (10s)
    var quickMode by rememberSaveable { mutableStateOf(false) }
    var wizardStep by rememberSaveable { mutableIntStateOf(1) }
    val scrollState = rememberScrollState()
    var smartLineInput by remember { mutableStateOf("") }
    var showQuickContactEdit by remember { mutableStateOf(false) }

    // Podaci iz baze / bootstrap-a
    var submitToken by remember { mutableStateOf("") }
    var brands by remember { mutableStateOf(CatalogDefaults.defaultBrands) }
    var cities by remember { mutableStateOf(CatalogDefaults.defaultCities) }
    var defaultStorages by remember { mutableStateOf(listOf("64GB", "128GB", "256GB", "512GB", "1TB")) }
    var ramOptions by remember { mutableStateOf(listOf("4GB", "6GB", "8GB", "12GB", "16GB")) }
    var phoneConditions by remember { mutableStateOf(listOf("Novo", "Kao novo", "Polovno", "Oštećeno/Za delove")) }
    var partsConditions by remember { mutableStateOf(listOf("Novo", "Skinuto (Pulled)", "Reparirano", "Polovno")) }
    var opremaConditions by remember { mutableStateOf(listOf("Novo", "Polovno")) }
    var simStatuses by remember { mutableStateOf(listOf("SIM Free", "Zaključan na mrežu", "Dual SIM/eSIM")) }
    var originalityOptions by remember { mutableStateOf(listOf("Original", "Kopija/A klasa", "Univerzalno", "Ne znam")) }
    var partQualityScreen by remember { mutableStateOf(listOf("Original Service Pack", "Original (Pulled)", "Soft OLED", "Hard OLED", "Incell / LCD", "TFT")) }
    var partQualityBattery by remember { mutableStateOf(listOf("Original Service Pack", "Original (Skinuta)", "Zamenska (Zero Cycle)", "Pojačana")) }
    var partQualityGeneral by remember { mutableStateOf(listOf("Original Service Pack", "Original (Skinut)", "Zamenski (AAA)")) }
    var partFrameOptions by remember { mutableStateOf(listOf("Sa ramom", "Bez rama")) }
    var partStockOptions by remember { mutableStateOf(listOf("1 kom", "Više komada", "Po porudžbini")) }
    var partBatteryHealthOptions by remember { mutableStateOf(listOf("100% (Nova)", "90%+", "85%+")) }
    var partGlassTypes by remember { mutableStateOf(listOf("Samo zadnje staklo", "Kompletno kućište", "Srednji ram")) }
    var partBoardLocks by remember { mutableStateOf(listOf("Čista (bez iCloud/FRP)", "Zaključana / Za delove")) }
    var deviceTypes by remember { mutableStateOf(CatalogDefaults.defaultDeviceTypes) }
    var accessoryOptions by remember { mutableStateOf(CatalogDefaults.defaultAccessories) }
    var partsKinds by remember { mutableStateOf(CatalogDefaults.defaultPartsKinds) }
    var partsOnlyChips by remember {
        mutableStateOf(
            listOf(
                PartsKindOption("screen", "Ekran/LCD", "other_parts", "Displej/LCD"),
                PartsKindOption("battery", "Baterija", "other_parts", "Baterija"),
                PartsKindOption("housing", "Staklo / Kućište", "other_parts", "Kućište/Staklo"),
                PartsKindOption("board", "Matična ploča", "other_parts", "Matična ploča"),
                PartsKindOption("camera", "Kamera", "other_parts", "Kamera"),
                PartsKindOption("connector", "Konektor / Flex", "other_parts", "Konektor/Flex"),
                PartsKindOption("audio_part", "Zvučnik / Mik.", "other_parts", "Zvučnik/Mikrofon"),
                PartsKindOption("other_part", "Ostali delovi", "other_parts", "Rezervni delovi"),
            )
        )
    }
    var opremaOnlyChips by remember {
        mutableStateOf(
            listOf(
                PartsKindOption("maska", "Maska", "cases_protection", "Maska/Futrola"),
                PartsKindOption("glass", "Zaštitno staklo", "cases_protection", "Zaštitno staklo"),
                PartsKindOption("charger", "Punjač/kabl", "chargers_cables", "Punjač/Kabl"),
                PartsKindOption("audio", "Slušalice", "audio_accessories", "Slušalice"),
                PartsKindOption("powerbank", "PowerBank", "chargers_cables", "PowerBank"),
                PartsKindOption("other", "Ostalo", "other_parts", "Ostalo"),
            )
        )
    }
    var serviceTypeOptions by remember { mutableStateOf(CatalogDefaults.defaultServiceTypes) }
    var serviceExtraOptions by remember { mutableStateOf(CatalogDefaults.defaultServiceExtras) }
    var shopCategories by remember { mutableStateOf<List<KeyLabelOption>>(emptyList()) }
    var modelPool by remember { mutableStateOf(CatalogDefaults.fallbackModels) }
    var eurRsdRate by remember { mutableDoubleStateOf(117.0) }
    var canPostService by remember { mutableStateOf(true) }

    // Osnovni state forme
    var adType by remember { mutableStateOf("telefon") }
    var partsBucket by remember { mutableStateOf("parts") } // "parts" = Delovi, "oprema" = Oprema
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

    // Delovi / Oprema state (1:1 sa web formom)
    var selectedPartsKind by remember { mutableStateOf<PartsKindOption?>(null) }
    var compatQuery by remember { mutableStateOf("") }
    var showCompatDropdown by remember { mutableStateOf(false) }
    var compatibleList by remember { mutableStateOf<List<String>>(emptyList()) }
    var originality by remember { mutableStateOf("Ne znam") }
    var partQuality by remember { mutableStateOf("") }
    var partFrame by remember { mutableStateOf("") }
    var partColor by remember { mutableStateOf("") }
    var partSku by remember { mutableStateOf("") }
    var partStock by remember { mutableStateOf("1 kom") }
    var partTested by remember { mutableStateOf(false) }
    var partInstall by remember { mutableStateOf(false) }
    var partInstallPrice by remember { mutableStateOf("") }
    var partBatteryHealth by remember { mutableStateOf("") }
    var partAdhesive by remember { mutableStateOf(false) }
    var partGlassType by remember { mutableStateOf("") }
    var partBoardStorage by remember { mutableStateOf("") }
    var partBoardLock by remember { mutableStateOf("") }
    var partFaceId by remember { mutableStateOf(false) }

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
    var editingImageIndex by remember { mutableIntStateOf(-1) }
    var rotatingImageIndex by remember { mutableIntStateOf(-1) }

    var price by remember { mutableStateOf("") }
    var priceOpen by remember { mutableStateOf(false) }
    var currency by remember { mutableStateOf("eur") }
    var selectedShopCategoryId by remember { mutableStateOf("") }

    var location by remember { mutableStateOf(currentUser?.location.orEmpty()) }
    var showCityDropdown by remember { mutableStateOf(false) }
    var contactPhone by remember { mutableStateOf(currentUser?.phoneDisplay?.ifBlank { currentUser?.phone.orEmpty() }.orEmpty()) }
    var description by remember { mutableStateOf("") }
    var selectedQuickTags by remember { mutableStateOf<Set<String>>(emptySet()) }

    var isBootstrapping by remember { mutableStateOf(false) }
    var isSubmitting by remember { mutableStateOf(false) }
    var priceHint by remember { mutableStateOf<PriceEstimateResultResponse?>(null) }

    // Live parsiranje pametne 1-linije na svaki karakter!
    val smartPreview: SmartParsedAd = remember(smartLineInput, modelPool, brands, cities) {
        SmartAdParser.parse(smartLineInput, modelPool, brands, cities)
    }

    // Prosek cene sa sajta za izabrani model (diskretno ispod polja za cenu)
    LaunchedEffect(adType, phoneModelId, storage, condition, batteryUnknown, batterySlider) {
        if (adType != "telefon" || phoneModelId.isBlank()) {
            priceHint = null
            return@LaunchedEffect
        }
        delay(450)
        val condKey = when (condition) {
            "Novo" -> "novo"
            "Kao novo" -> "kao_novo"
            "Oštećeno/Za delove" -> "osteceno"
            else -> "polovno"
        }
        val batKey = if (batteryUnknown) {
            "unknown"
        } else {
            val pct = batterySlider.toInt()
            when {
                pct >= 95 -> "95_plus"
                pct >= 90 -> "90_94"
                pct >= 85 -> "85_89"
                else -> "under_85"
            }
        }
        repository.calculatePriceEstimate(
            modelId = phoneModelId,
            storage = storage,
            condition = condKey,
            battery = batKey,
            adjustments = emptyList(),
        ).onSuccess { res ->
            priceHint = if (res.ok && res.value > 0) res else null
        }.onFailure {
            priceHint = null
        }
    }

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
                    if (res.opremaConditions.isNotEmpty()) opremaConditions = res.opremaConditions
                    if (res.simStatuses.isNotEmpty()) simStatuses = res.simStatuses
                    if (res.originalityOptions.isNotEmpty()) originalityOptions = res.originalityOptions
                    if (res.partQualityScreen.isNotEmpty()) partQualityScreen = res.partQualityScreen
                    if (res.partQualityBattery.isNotEmpty()) partQualityBattery = res.partQualityBattery
                    if (res.partQualityGeneral.isNotEmpty()) partQualityGeneral = res.partQualityGeneral
                    if (res.partFrameOptions.isNotEmpty()) partFrameOptions = res.partFrameOptions
                    if (res.partStockOptions.isNotEmpty()) partStockOptions = res.partStockOptions
                    if (res.partBatteryHealthOptions.isNotEmpty()) partBatteryHealthOptions = res.partBatteryHealthOptions
                    if (res.partGlassTypes.isNotEmpty()) partGlassTypes = res.partGlassTypes
                    if (res.partBoardLocks.isNotEmpty()) partBoardLocks = res.partBoardLocks
                    if (res.deviceTypes.isNotEmpty()) deviceTypes = res.deviceTypes
                    if (res.accessories.isNotEmpty()) accessoryOptions = res.accessories
                    if (res.partsKinds.isNotEmpty()) partsKinds = res.partsKinds
                    if (res.partsOnlyChips.isNotEmpty()) partsOnlyChips = res.partsOnlyChips
                    if (res.opremaOnlyChips.isNotEmpty()) opremaOnlyChips = res.opremaOnlyChips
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

    val activeStorageVariants: List<CatalogVariant> = remember(selectedCatalogModel, defaultStorages) {
        val modelVariants = selectedCatalogModel?.variants.orEmpty()
        if (modelVariants.isNotEmpty()) modelVariants
        else defaultStorages.map { CatalogVariant(id = "", storage = it) }
    }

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
            val isRealParts = partsBucket == "parts"
            val kindLabel = selectedPartsKind?.label?.ifBlank { selectedPartsKind?.equipmentType }
                ?: if (isRealParts) "Rezervni deo" else "Oprema"
            val target = when {
                compatibleList.isNotEmpty() -> "za " + compatibleList.take(2).joinToString(" / ")
                brand.isNotBlank() -> brand
                else -> ""
            }
            var base = listOf(kindLabel, target).filter { it.isNotBlank() }.joinToString(" ")
            if (isRealParts && partQuality.isNotBlank()) {
                base += " – $partQuality"
                if (selectedPartsKind?.equipmentType == "Displej/LCD" && partFrame.isNotBlank()) {
                    base += " (${partFrame.lowercase()})"
                }
            } else if (originality.isNotBlank() && originality != "Ne znam") {
                base += " – $originality"
            }
            base.trim().take(120)
        }
        else -> {
            val svcs = serviceTypeOptions.filter { it.key in selectedServiceTypes }.map { it.label }
            val head = if (svcs.isNotEmpty()) svcs.take(2).joinToString(" i ") else "Servis mobilnih telefona"
            if (location.isNotBlank()) "$head – $location" else head
        }
    }

    LaunchedEffect(
        adType, partsBucket, listingType, brand, model, storage, condition, batteryUnknown, batterySlider,
        selectedPartsKind, compatibleList, originality, partQuality, partFrame,
        selectedServiceTypes, location, titleEditedManually,
    ) {
        if (!titleEditedManually) {
            title = composeSuggestedTitle()
        }
    }

    fun generateSuggestedDescription(extraLines: List<String> = emptyList()): String {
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
                if (!batteryUnknown) specs.add("Baterija: ${batterySlider.roundToInt()}%")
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
                val kind = selectedPartsKind?.equipmentType?.ifBlank { selectedPartsKind?.label }
                    ?: if (partsBucket == "parts") "Rezervni deo" else "Oprema"
                val compat = if (compatibleList.isNotEmpty()) " za ${compatibleList.joinToString(", ")}" else ""
                lines.add("$kind$compat, stanje: ${condition.lowercase()}.")
                if (partsBucket == "parts") {
                    val partSpecs = mutableListOf<String>()
                    if (partQuality.isNotBlank()) partSpecs.add("Klasa: $partQuality")
                    if (partFrame.isNotBlank()) partSpecs.add(partFrame)
                    if (partColor.isNotBlank()) partSpecs.add("Boja: $partColor")
                    if (partBatteryHealth.isNotBlank()) partSpecs.add("Kapacitet: $partBatteryHealth")
                    if (partAdhesive) partSpecs.add("Lepak uključen")
                    if (partGlassType.isNotBlank()) partSpecs.add(partGlassType)
                    if (partBoardStorage.isNotBlank()) partSpecs.add("Memorija: $partBoardStorage")
                    if (partBoardLock.isNotBlank()) partSpecs.add(partBoardLock)
                    if (partFaceId) partSpecs.add("Face ID / Touch ID ispravan")
                    if (partSpecs.isNotEmpty()) lines.add(partSpecs.joinToString(" · ") + ".")
                    if (partSku.isNotBlank()) lines.add("Šifra dela: $partSku.")
                    if (partTested) lines.add("Deo je testiran pre slanja.")
                    if (partInstall) {
                        val ip = partInstallPrice.trim()
                        lines.add("Moguća ugradnja u našem servisu" + (if (ip.isNotBlank()) " ($ip)" else "") + ".")
                    }
                } else if (originality.isNotBlank() && originality != "Ne znam") {
                    lines.add("Originalnost: $originality.")
                }
            }
            "servis" -> {
                val svcs = serviceTypeOptions.filter { it.key in selectedServiceTypes }.map { it.label }
                if (svcs.isNotEmpty()) lines.add("Pružamo usluge: ${svcs.joinToString(", ").lowercase()}.")
                else lines.add("Profesionalan servis mobilnih telefona i tableta.")
                if (selectedSupportedBrands.isNotEmpty()) lines.add("Podržani brendovi: ${selectedSupportedBrands.joinToString(", ")}.")
                if (hasWorkWarranty) {
                    val mTxt = workWarrantyMonths.toIntOrNull()?.let { "$it meseci" } ?: "da"
                    lines.add("Garancija na rad: $mTxt.")
                }
            }
        }
        val tagSummary = (selectedQuickTags.toList() + extraLines).distinct()
        if (tagSummary.isNotEmpty()) {
            lines.add(tagSummary.joinToString(" · ") + ".")
        }
        val locNote = if (location.isNotBlank()) "Lično preuzimanje ($location) ili slanje kurirskom službom." else "Lično preuzimanje ili slanje kurirskom službom."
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

    fun applySmartLine(parsed: SmartParsedAd) {
        if (!parsed.hasAnyResult) {
            onShowMessage("Ukucaj bar model i/ili cenu (npr. iPhone 15 Pro 256GB 750e).")
            return
        }
        adType = "telefon"
        if (parsed.catalogMatch != null) {
            applySelectedCatalogModel(parsed.catalogMatch)
        } else {
            selectedCatalogModel = null
            phoneModelId = ""
            phoneVariantId = ""
            if (parsed.brand.isNotBlank()) {
                brand = parsed.brand
                brandQuery = parsed.brand
            }
            if (parsed.model.isNotBlank()) {
                model = parsed.model
                phoneQuery = listOf(parsed.brand, parsed.model)
                    .filter { it.isNotBlank() }
                    .distinctBy { it.lowercase() }
                    .joinToString(" ")
            }
        }
        if (parsed.storage.isNotBlank()) {
            storage = parsed.storage
            val matchedVariant = selectedCatalogModel?.variants?.firstOrNull { it.storage.equals(parsed.storage, ignoreCase = true) }
            phoneVariantId = matchedVariant?.id.orEmpty()
        }
        if (parsed.ram.isNotBlank()) ram = parsed.ram
        if (parsed.batteryHealth != null) {
            batteryUnknown = false
            batterySlider = parsed.batteryHealth.toFloat().coerceIn(50f, 100f)
        }
        if (parsed.condition.isNotBlank()) condition = parsed.condition
        if (parsed.priceOpen) {
            priceOpen = true
            price = ""
        } else if (parsed.price.isNotBlank()) {
            priceOpen = false
            price = parsed.price
            currency = parsed.currency
        }
        if (parsed.location.isNotBlank()) location = parsed.location
        if (parsed.color.isNotBlank()) color = parsed.color
        if (parsed.simStatus.isNotBlank()) simStatus = parsed.simStatus
        if (parsed.hasWarranty) {
            hasWarranty = true
            if (parsed.warrantyMonths.isNotBlank()) warrantyMonths = parsed.warrantyMonths
        }
        if (parsed.accessories.isNotEmpty()) {
            selectedAccessories = selectedAccessories + parsed.accessories
        }
        titleEditedManually = false
        title = composeSuggestedTitle()
        if (description.isBlank() || parsed.extraNotes.isNotEmpty()) {
            description = generateSuggestedDescription(parsed.extraNotes)
        }
        showPhoneDropdown = false
        focusManager.clearFocus()
        onShowMessage("Forma je automatski popunjena! Dodaj slike i objavi.")
    }

    fun submitAd(addAnother: Boolean) {
        // Ako je korisnik kucao samo u Pametnu 1-liniju a nije kliknuo "Popuni", primeni automatski!
        if (model.isBlank() && brand.isBlank() && smartPreview.hasAnyResult) {
            applySmartLine(smartPreview)
        }
        val effectiveTitle = title.trim().ifBlank { composeSuggestedTitle().trim() }
        if (effectiveTitle.length < 3) {
            onShowMessage("Izaberi model iz liste ili ukucaj u Pametnu 1-liniju.")
            return
        }
        if (!priceOpen && adType != "servis" && (price.toIntOrNull() ?: 0) <= 0) {
            onShowMessage("Unesi cenu ili uključi „Po dogovoru“.")
            return
        }
        if (location.isBlank()) {
            onShowMessage("Unesi grad / lokaciju.")
            showQuickContactEdit = true
            return
        }
        // U Brzoj objavi ako je opis prazan ili kratak, automatski generiši uredan opis!
        val effectiveDescription = if (description.trim().length >= 10) {
            description.trim()
        } else {
            val autoDesc = generateSuggestedDescription()
            description = autoDesc
            autoDesc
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
                description = effectiveDescription,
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
                partsBucket = if (adType == "delovi") partsBucket else "",
                categoryGroup = selectedPartsKind?.categoryGroup.orEmpty(),
                equipmentType = selectedPartsKind?.equipmentType.orEmpty(),
                compatibleModels = compatibleList.joinToString(", "),
                originality = originality,
                partQuality = if (adType == "delovi" && partsBucket == "parts") partQuality else "",
                partFrame = if (adType == "delovi" && partsBucket == "parts") partFrame else "",
                partColor = if (adType == "delovi" && partsBucket == "parts") partColor else "",
                partSku = if (adType == "delovi" && partsBucket == "parts") partSku else "",
                partStock = if (adType == "delovi" && partsBucket == "parts") partStock else "",
                partTested = adType == "delovi" && partsBucket == "parts" && partTested,
                partInstall = adType == "delovi" && partsBucket == "parts" && partInstall,
                partInstallPrice = if (adType == "delovi" && partsBucket == "parts" && partInstall) partInstallPrice else "",
                partBatteryHealth = if (adType == "delovi" && partsBucket == "parts") partBatteryHealth else "",
                partAdhesive = adType == "delovi" && partsBucket == "parts" && partAdhesive,
                partGlassType = if (adType == "delovi" && partsBucket == "parts") partGlassType else "",
                partBoardStorage = if (adType == "delovi" && partsBucket == "parts") partBoardStorage else "",
                partBoardLock = if (adType == "delovi" && partsBucket == "parts") partBoardLock else "",
                partFaceId = adType == "delovi" && partsBucket == "parts" && partFaceId,
                serviceTypes = selectedServiceTypes.toList(),
                supportedBrands = selectedSupportedBrands.toList(),
                serviceExtras = selectedServiceExtras.toList(),
                hasWorkWarranty = hasWorkWarranty,
                workWarrantyMonths = workWarrantyMonths,
                shopCategoryId = selectedShopCategoryId,
            ).onSuccess { res ->
                // Reset samo uređaja/slika/cene — grad, telefon, stanje i tagovi ostaju za brzu sledeću objavu!
                smartLineInput = ""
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
                tradeFor = ""
                compatibleList = emptyList()
                partQuality = ""
                partFrame = ""
                partColor = ""
                partSku = ""
                partBatteryHealth = ""
                partAdhesive = false
                partGlassType = ""
                partBoardStorage = ""
                partBoardLock = ""
                partFaceId = false
                title = ""
                titleEditedManually = false
                showTitleEditor = false
                price = ""
                description = ""
                selectedImages = emptyList()
                submitToken = ""
                wizardStep = 1
                scope.launch { scrollState.animateScrollTo(0) }
                // Pripremi novi submit token odmah ako korisnik nastavlja da dodaje
                repository.getCreateAdBootstrap().onSuccess { submitToken = it.adSubmitToken }
                if (addAnother) {
                    onShowMessage("Oglas je objavljen! Možeš odmah da dodaš sledeći.")
                } else {
                    onShowMessage("Oglas je uspešno objavljen!")
                    if (res.adId > 0) onAdPublished(res.adId)
                }
            }.onFailure { err ->
                onShowMessage(repository.parseError(err))
                repository.getCreateAdBootstrap().onSuccess { submitToken = it.adSubmitToken }
            }
            isSubmitting = false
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

    fun rotateSelectedImage(index: Int, degrees: Float) {
        val current = selectedImages.getOrNull(index) ?: return
        if (rotatingImageIndex != -1) return
        scope.launch {
            rotatingImageIndex = index
            val rotatedUri = ImageCompressor.rotateImageToCache(context, current, degrees)
            if (rotatedUri != null && index in selectedImages.indices) {
                val updated = selectedImages.toMutableList()
                updated[index] = rotatedUri
                selectedImages = updated
            } else if (rotatedUri == null) {
                onShowMessage("Rotacija slike nije uspela.")
            }
            rotatingImageIndex = -1
        }
    }

    Scaffold(
        topBar = {
            Column {
                TopAppBar(
                    title = {
                        Column {
                            Text("Postavi oglas", fontWeight = FontWeight.ExtraBold, fontSize = 19.sp)
                            Text(
                                text = if (quickMode) "⚡ Brza objava za 10 sekundi" else "Postavi oglas u 3 pregledna koraka",
                                fontSize = 11.sp,
                                color = MaterialTheme.colorScheme.onSurfaceVariant,
                            )
                        }
                    },
                    colors = TopAppBarDefaults.topAppBarColors(containerColor = MaterialTheme.colorScheme.surface),
                )
                if (currentUser != null) {
                    // Prekidač režima: 3 koraka (kao na webu) | ⚡ Brza objava
                    Box(
                        modifier = Modifier
                            .fillMaxWidth()
                            .background(MaterialTheme.colorScheme.surface)
                            .padding(horizontal = 12.dp, vertical = 7.dp),
                    ) {
                        KtSegmentedControl(
                            options = listOf("full" to "3 koraka", "quick" to "⚡ Brza objava"),
                            selectedKey = if (quickMode) "quick" else "full",
                            onSelect = { quickMode = (it == "quick") },
                        )
                    }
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
                .verticalScroll(scrollState)
                .padding(horizontal = 12.dp, vertical = 12.dp),
            verticalArrangement = Arrangement.spacedBy(12.dp),
        ) {
            if (quickMode) {
                // =========================================================================
                // ✨ PAMETNA 1-LINIJA (HERO KARTICA ZA BRZU OBJAVU)
                // =========================================================================
                SmartOneLineCard(
                    input = smartLineInput,
                    parsed = smartPreview,
                    onInputChange = { smartLineInput = it },
                    onPickExample = { ex ->
                        smartLineInput = ex
                        val parsedEx = SmartAdParser.parse(ex, modelPool, brands, cities)
                        applySmartLine(parsedEx)
                    },
                    onPasteAndApply = { pasted ->
                        smartLineInput = pasted
                        val parsedPaste = SmartAdParser.parse(pasted, modelPool, brands, cities)
                        applySmartLine(parsedPaste)
                    },
                    onApply = { applySmartLine(smartPreview) },
                    onClear = { smartLineInput = "" },
                )
            }

            // =========================================================================
            // REŽIM 1: ⚡ BRZA OBJAVA (10 SEKUNDI, SVE NA JEDNOM EKRANU!)
            // =========================================================================
            if (quickMode) {
                // 1. Fotografije odmah na dohvat ruke
                PhotoPickerCard(
                    selectedImages = selectedImages,
                    compact = true,
                    rotatingIndex = rotatingImageIndex,
                    onPickGallery = {
                        galleryPicker.launch(PickVisualMediaRequest(ActivityResultContracts.PickVisualMedia.ImageOnly))
                    },
                    onLaunchCamera = ::launchCamera,
                    onRemove = { idx ->
                        selectedImages = selectedImages.filterIndexed { i, _ -> i != idx }
                        if (editingImageIndex == idx) editingImageIndex = -1
                    },
                    onRotateRight = { idx -> rotateSelectedImage(idx, 90f) },
                    onInspect = { idx -> editingImageIndex = idx },
                    onReorder = { from, to ->
                        if (from in selectedImages.indices && to in selectedImages.indices && from != to) {
                            val list = selectedImages.toMutableList()
                            val item = list.removeAt(from)
                            list.add(to, item)
                            selectedImages = list
                        }
                    },
                )

                // 2. Uređaj, memorija, stanje i cena — sve u jednoj kompaktnoj kartici
                Card(
                    shape = RoundedCornerShape(16.dp),
                    colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
                    border = BorderStroke(1.dp, MaterialTheme.colorScheme.outline),
                ) {
                    Column(
                        modifier = Modifier.padding(14.dp),
                        verticalArrangement = Arrangement.spacedBy(11.dp),
                    ) {
                        FieldLabel("Model iz baze")
                        if (selectedCatalogModel != null) {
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
                            OutlinedTextField(
                                value = phoneQuery,
                                onValueChange = { input ->
                                    phoneQuery = input
                                    showPhoneDropdown = true
                                    selectedCatalogModel = null
                                    val guessedBrand = guessBrandFromText(input, brands)
                                    if (guessedBrand.isNotBlank()) {
                                        brand = guessedBrand
                                        model = input.replaceFirst(Regex("^${Regex.escape(guessedBrand)}\\s*", RegexOption.IGNORE_CASE), "").trim()
                                    } else {
                                        model = input.trim()
                                    }
                                },
                                placeholder = { Text("npr. iPhone 15 Pro, S24 Ultra, Xiaomi 14…", fontSize = 14.sp) },
                                leadingIcon = { Icon(Icons.Filled.Search, contentDescription = null, tint = MaterialTheme.colorScheme.primary) },
                                trailingIcon = {
                                    if (isSearchingModels) {
                                        CircularProgressIndicator(modifier = Modifier.size(18.dp), strokeWidth = 2.dp, color = MaterialTheme.colorScheme.primary)
                                    } else if (phoneQuery.isNotEmpty()) {
                                        IconButton(onClick = { phoneQuery = ""; brand = ""; model = ""; showPhoneDropdown = true }) {
                                            Icon(Icons.Filled.Close, contentDescription = "Obriši", modifier = Modifier.size(18.dp))
                                        }
                                    }
                                },
                                singleLine = true,
                                shape = RoundedCornerShape(12.dp),
                                colors = ktFieldColors(),
                                modifier = Modifier.fillMaxWidth(),
                            )
                            AnimatedVisibility(visible = showPhoneDropdown && phoneSuggestions.isNotEmpty()) {
                                ModelAutocompleteDropdown(
                                    suggestions = phoneSuggestions,
                                    onSelect = ::applySelectedCatalogModel,
                                    onDismiss = { showPhoneDropdown = false },
                                )
                            }
                        }

                        // Naslov oglasa odmah ispod modela, iznad memorije (uživo se ažurira dok biraš čipove!)
                        TitlePreviewCard(
                            title = title,
                            isEditing = showTitleEditor,
                            onToggleEdit = { showTitleEditor = !showTitleEditor },
                            onTitleChange = { title = it; titleEditedManually = true },
                            onResetAuto = { titleEditedManually = false; title = composeSuggestedTitle() },
                        )

                        // Memorija (1 red čipova)
                        Row(
                            horizontalArrangement = Arrangement.spacedBy(6.dp),
                            modifier = Modifier.horizontalScroll(rememberScrollState()),
                        ) {
                            activeStorageVariants.forEach { variant ->
                                val on = storage.equals(variant.storage, ignoreCase = true)
                                KtChoiceChip(label = variant.storage, selected = on, compact = true) {
                                    if (on) { storage = ""; phoneVariantId = "" }
                                    else { storage = variant.storage; phoneVariantId = variant.id }
                                }
                            }
                        }

                        // Stanje (1 red čipova)
                        Row(
                            horizontalArrangement = Arrangement.spacedBy(6.dp),
                            modifier = Modifier.horizontalScroll(rememberScrollState()),
                        ) {
                            phoneConditions.forEach { c ->
                                KtChoiceChip(label = c, selected = condition == c, compact = true) { condition = c }
                            }
                        }

                        // Cena + EUR/RSD + Po dogovoru
                        Row(
                            modifier = Modifier.fillMaxWidth(),
                            horizontalArrangement = Arrangement.spacedBy(8.dp),
                            verticalAlignment = Alignment.CenterVertically,
                        ) {
                            if (!priceOpen) {
                                OutlinedTextField(
                                    value = price,
                                    onValueChange = { price = it.filter(Char::isDigit).take(7) },
                                    placeholder = { Text(if (currency == "eur") "Cena (€)" else "Cena (din)") },
                                    suffix = {
                                        Text(
                                            text = if (currency == "eur") "€" else "din",
                                            fontWeight = FontWeight.ExtraBold,
                                            color = MaterialTheme.colorScheme.primary,
                                        )
                                    },
                                    singleLine = true,
                                    keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
                                    shape = RoundedCornerShape(12.dp),
                                    colors = ktFieldColors(),
                                    modifier = Modifier.weight(1f),
                                )
                                Surface(
                                    onClick = { currency = if (currency == "eur") "rsd" else "eur" },
                                    shape = RoundedCornerShape(10.dp),
                                    color = MaterialTheme.colorScheme.surfaceVariant,
                                    border = BorderStroke(1.dp, MaterialTheme.colorScheme.outline),
                                ) {
                                    Text(
                                        text = currency.uppercase(),
                                        fontSize = 12.sp,
                                        fontWeight = FontWeight.ExtraBold,
                                        modifier = Modifier.padding(horizontal = 11.dp, vertical = 14.dp),
                                    )
                                }
                            } else {
                                Surface(
                                    shape = RoundedCornerShape(12.dp),
                                    color = KtSemanticColors.amberContainer(),
                                    modifier = Modifier.weight(1f),
                                ) {
                                    Text(
                                        text = "Cena po dogovoru",
                                        fontWeight = FontWeight.Bold,
                                        color = KtSemanticColors.amberContent(),
                                        modifier = Modifier.padding(horizontal = 14.dp, vertical = 14.dp),
                                    )
                                }
                            }
                            KtChoiceChip(
                                label = "Dogovor",
                                selected = priceOpen,
                                compact = true,
                                onClick = { priceOpen = !priceOpen },
                            )
                        }

                        SitePriceHintBanner(
                            hint = priceHint,
                            onUsePrice = { suggested ->
                                price = suggested.toString()
                                currency = "eur"
                                priceOpen = false
                            },
                        )

                        // 1-klik tagovi opisa (nula kucanja!)
                        FieldLabel("Brzi tagovi opisa (opciono — klikni za opis)")
                        FlowRow(
                            horizontalArrangement = Arrangement.spacedBy(6.dp),
                            verticalArrangement = Arrangement.spacedBy(6.dp),
                        ) {
                            QUICK_DESC_TAGS.forEach { tag ->
                                val on = tag in selectedQuickTags
                                KtChoiceChip(
                                    label = if (on) tag else "+ $tag",
                                    selected = on,
                                    compact = true,
                                    showCheck = true,
                                    onClick = {
                                        selectedQuickTags = if (on) selectedQuickTags - tag else selectedQuickTags + tag
                                        description = generateSuggestedDescription()
                                    },
                                )
                            }
                        }

                        // Kompaktna linija: Grad · Telefon (automatski sa profila, klik za izmenu)
                        Surface(
                            shape = RoundedCornerShape(11.dp),
                            color = MaterialTheme.colorScheme.surfaceVariant.copy(alpha = 0.6f),
                            modifier = Modifier
                                .fillMaxWidth()
                                .clickable { showQuickContactEdit = !showQuickContactEdit },
                        ) {
                            Row(
                                modifier = Modifier.padding(horizontal = 12.dp, vertical = 9.dp),
                                verticalAlignment = Alignment.CenterVertically,
                                horizontalArrangement = Arrangement.SpaceBetween,
                            ) {
                                Row(
                                    verticalAlignment = Alignment.CenterVertically,
                                    horizontalArrangement = Arrangement.spacedBy(6.dp),
                                    modifier = Modifier.weight(1f),
                                ) {
                                    Icon(Icons.Filled.LocationOn, contentDescription = null, tint = MaterialTheme.colorScheme.primary, modifier = Modifier.size(15.dp))
                                    Text(
                                        text = listOf(
                                            location.ifBlank { "Unesi grad *" },
                                            contactPhone.ifBlank { "Telefon sa profila" },
                                        ).joinToString(" · "),
                                        fontSize = 12.5.sp,
                                        fontWeight = FontWeight.SemiBold,
                                        maxLines = 1,
                                        overflow = TextOverflow.Ellipsis,
                                    )
                                }
                                Text(
                                    text = if (showQuickContactEdit) "Zatvori" else "Izmeni",
                                    fontSize = 12.sp,
                                    fontWeight = FontWeight.Bold,
                                    color = MaterialTheme.colorScheme.primary,
                                )
                            }
                        }

                        AnimatedVisibility(visible = showQuickContactEdit || location.isBlank()) {
                            Column(verticalArrangement = Arrangement.spacedBy(8.dp)) {
                                OutlinedTextField(
                                    value = location,
                                    onValueChange = { location = it; showCityDropdown = true },
                                    label = { Text("Grad *") },
                                    singleLine = true,
                                    shape = RoundedCornerShape(11.dp),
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
                                        onSelect = { location = it; showCityDropdown = false },
                                    )
                                }
                                OutlinedTextField(
                                    value = contactPhone,
                                    onValueChange = { contactPhone = it },
                                    label = { Text("Kontakt telefon") },
                                    singleLine = true,
                                    keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Phone),
                                    shape = RoundedCornerShape(11.dp),
                                    colors = ktFieldColors(),
                                    modifier = Modifier.fillMaxWidth(),
                                )
                                OutlinedTextField(
                                    value = description,
                                    onValueChange = { description = it },
                                    label = { Text("Opis oglasa (automatski ako je prazno)") },
                                    minLines = 2,
                                    maxLines = 5,
                                    shape = RoundedCornerShape(11.dp),
                                    colors = ktFieldColors(),
                                    modifier = Modifier.fillMaxWidth(),
                                )
                            }
                        }
                    }
                }
            } else {
                // =========================================================================
                // REŽIM 2: 3-KORAKA WIZARD FORMA (1:1 SA WEB FORMOM!)
                // =========================================================================
                val isRealParts = adType == "delovi" && partsBucket == "parts"
                val step1Label = when {
                    adType == "telefon" -> "Uređaj"
                    isRealParts -> "Deo i model"
                    adType == "delovi" -> "Oprema"
                    else -> "Servis"
                }
                val step2Label = if (isRealParts) "Kvalitet i slike" else "Slike"
                val step1Done = title.trim().length >= 3 && (adType == "servis" || model.isNotBlank() || brand.isNotBlank() || selectedPartsKind != null)
                val step2Done = selectedImages.isNotEmpty() || (isRealParts && partQuality.isNotBlank())
                val step3Done = location.isNotBlank() && (priceOpen || (price.toIntOrNull() ?: 0) > 0)

                fun goToStep(target: Int) {
                    wizardStep = target.coerceIn(1, 3)
                    scope.launch { scrollState.animateScrollTo(0) }
                }

                // Stepper traka (Korak 1 · Korak 2 · Korak 3)
                Surface(
                    shape = RoundedCornerShape(14.dp),
                    color = MaterialTheme.colorScheme.surface,
                    border = BorderStroke(1.dp, MaterialTheme.colorScheme.outline),
                    modifier = Modifier.fillMaxWidth(),
                ) {
                    Row(
                        modifier = Modifier.fillMaxWidth().padding(6.dp),
                        horizontalArrangement = Arrangement.spacedBy(6.dp),
                    ) {
                        listOf(
                            Triple(1, step1Label, step1Done),
                            Triple(2, step2Label, step2Done),
                            Triple(3, "Cena", step3Done),
                        ).forEach { (num, lbl, done) ->
                            val active = wizardStep == num
                            val bg = when {
                                active -> KtGreen
                                done -> MaterialTheme.colorScheme.primaryContainer
                                else -> MaterialTheme.colorScheme.surfaceVariant.copy(alpha = 0.55f)
                            }
                            val fg = when {
                                active -> Color.White
                                done -> MaterialTheme.colorScheme.onPrimaryContainer
                                else -> MaterialTheme.colorScheme.onSurfaceVariant
                            }
                            Surface(
                                shape = RoundedCornerShape(10.dp),
                                color = bg,
                                modifier = Modifier.weight(1f).clickable { goToStep(num) },
                            ) {
                                Row(
                                    modifier = Modifier.padding(horizontal = 8.dp, vertical = 9.dp),
                                    horizontalArrangement = Arrangement.Center,
                                    verticalAlignment = Alignment.CenterVertically,
                                ) {
                                    Text(
                                        text = if (done && !active) "✓" else "$num.",
                                        fontSize = 12.sp,
                                        fontWeight = FontWeight.ExtraBold,
                                        color = fg,
                                    )
                                    Spacer(Modifier.width(4.dp))
                                    Text(
                                        text = lbl,
                                        fontSize = 12.sp,
                                        fontWeight = if (active) FontWeight.Bold else FontWeight.SemiBold,
                                        color = fg,
                                        maxLines = 1,
                                        overflow = TextOverflow.Ellipsis,
                                    )
                                }
                            }
                        }
                    }
                }

                if (wizardStep == 1) {
                FormSectionCard(
                    stepNumber = 1,
                    title = "Šta postavljaš?",
                    subtitle = "Izaberi kategoriju i unesi osnovne detalje",
                    completed = step1Done,
                ) {
                    Column(verticalArrangement = Arrangement.spacedBy(8.dp)) {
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
                                subtitle = "Ekrani, baterije",
                                icon = Icons.Filled.Build,
                                selected = adType == "delovi" && partsBucket == "parts",
                                modifier = Modifier.weight(1f),
                                onClick = {
                                    adType = "delovi"
                                    partsBucket = "parts"
                                    if (listingType == "service" || listingType == "trade") listingType = "sell"
                                    if (selectedPartsKind == null || partsOnlyChips.none { it.key == selectedPartsKind?.key }) {
                                        selectedPartsKind = partsOnlyChips.firstOrNull()
                                    }
                                    if (condition !in partsConditions) condition = "Novo"
                                },
                            )
                        }
                        Row(
                            modifier = Modifier.fillMaxWidth(),
                            horizontalArrangement = Arrangement.spacedBy(8.dp),
                        ) {
                            CategoryTile(
                                title = "Oprema",
                                subtitle = "Maske, punjači",
                                icon = Icons.Filled.Headphones,
                                selected = adType == "delovi" && partsBucket == "oprema",
                                modifier = Modifier.weight(1f),
                                onClick = {
                                    adType = "delovi"
                                    partsBucket = "oprema"
                                    if (listingType == "service" || listingType == "trade") listingType = "sell"
                                    if (selectedPartsKind == null || opremaOnlyChips.none { it.key == selectedPartsKind?.key }) {
                                        selectedPartsKind = opremaOnlyChips.firstOrNull()
                                    }
                                    if (condition !in opremaConditions) condition = "Novo"
                                },
                            )
                            CategoryTile(
                                title = "Servis",
                                subtitle = if (canPostService) "Popravke" else "PIB firma",
                                icon = Icons.Filled.Star,
                                selected = adType == "servis",
                                enabled = canPostService,
                                modifier = Modifier.weight(1f),
                                onClick = {
                                    if (canPostService) {
                                        adType = "servis"
                                        listingType = "service"
                                    } else {
                                        onShowMessage("Servisne usluge objavljuju firme sa potvrđenim PIB-om.")
                                    }
                                },
                            )
                        }
                    }

                    if (adType != "servis") {
                        FieldLabel("Šta želiš?")
                        val intentOptions = if (adType == "telefon") {
                            listOf("sell" to "Prodajem", "buy" to "Tražim", "trade" to "Zamena")
                        } else {
                            listOf("sell" to "Prodajem", "buy" to "Tražim")
                        }
                        KtSegmentedControl(options = intentOptions, selectedKey = listingType, onSelect = { listingType = it })
                    }

                    if (adType == "telefon") {
                        FieldLabel(
                            when (listingType) {
                                "buy" -> "Koji telefon tražiš?"
                                "trade" -> "Koji telefon menjaš?"
                                else -> "Koji telefon prodaješ?"
                            }
                        )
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
                            OutlinedTextField(
                                value = phoneQuery,
                                onValueChange = { input ->
                                    phoneQuery = input
                                    showPhoneDropdown = true
                                    selectedCatalogModel = null
                                    phoneModelId = ""
                                    phoneVariantId = ""
                                    val guessedBrand = guessBrandFromText(input, brands)
                                    if (guessedBrand.isNotBlank()) {
                                        brand = guessedBrand
                                        model = input.replaceFirst(Regex("^${Regex.escape(guessedBrand)}\\s*", RegexOption.IGNORE_CASE), "").trim()
                                    } else {
                                        model = input.trim()
                                    }
                                },
                                placeholder = { Text("npr. iPhone 15 Pro, S24 Ultra, Xiaomi 14…", fontSize = 14.sp) },
                                leadingIcon = { Icon(Icons.Filled.Search, contentDescription = null, tint = MaterialTheme.colorScheme.primary) },
                                trailingIcon = {
                                    when {
                                        isSearchingModels -> CircularProgressIndicator(modifier = Modifier.size(18.dp), strokeWidth = 2.dp, color = MaterialTheme.colorScheme.primary)
                                        phoneQuery.isNotEmpty() -> IconButton(onClick = { phoneQuery = ""; brand = ""; model = ""; selectedCatalogModel = null; showPhoneDropdown = true }) {
                                            Icon(Icons.Filled.Close, contentDescription = "Obriši", modifier = Modifier.size(18.dp))
                                        }
                                    }
                                },
                                singleLine = true,
                                shape = RoundedCornerShape(12.dp),
                                colors = ktFieldColors(),
                                modifier = Modifier.fillMaxWidth(),
                            )
                            AnimatedVisibility(visible = showPhoneDropdown && phoneSuggestions.isNotEmpty()) {
                                ModelAutocompleteDropdown(
                                    suggestions = phoneSuggestions,
                                    onSelect = ::applySelectedCatalogModel,
                                    onDismiss = { showPhoneDropdown = false },
                                )
                            }
                            Row(
                                modifier = Modifier.horizontalScroll(rememberScrollState()),
                                horizontalArrangement = Arrangement.spacedBy(6.dp),
                            ) {
                                brands.take(8).forEach { b ->
                                    KtChoiceChip(label = b, selected = brand.equals(b, ignoreCase = true), compact = true) {
                                        if (brand.equals(b, ignoreCase = true)) { brand = ""; phoneQuery = "" }
                                        else { brand = b; phoneQuery = "$b "; showPhoneDropdown = true }
                                    }
                                }
                            }
                        }

                        Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.End) {
                            TextButton(
                                onClick = { manualPhoneOpen = !manualPhoneOpen; if (manualPhoneOpen) { showPhoneDropdown = false; brandQuery = brand } },
                                contentPadding = PaddingValues(horizontal = 8.dp, vertical = 0.dp),
                            ) {
                                Text(
                                    text = if (manualPhoneOpen) "Sakrij ručni unos" else "Ne vidiš model? Unesi ručno",
                                    fontSize = 12.sp,
                                    fontWeight = FontWeight.SemiBold,
                                    color = MaterialTheme.colorScheme.primary,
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
                                OutlinedTextField(
                                    value = brandQuery,
                                    onValueChange = { brandQuery = it; brand = it.trim(); showBrandDropdown = true },
                                    label = { Text("Brend (pretraga)") },
                                    singleLine = true,
                                    shape = RoundedCornerShape(10.dp),
                                    colors = ktFieldColors(),
                                    modifier = Modifier.fillMaxWidth(),
                                )
                                AnimatedVisibility(visible = showBrandDropdown && brandSuggestions.isNotEmpty()) {
                                    SimpleAutocompleteDropdown(brandSuggestions, Icons.Filled.Smartphone) {
                                        brand = it; brandQuery = it; showBrandDropdown = false
                                    }
                                }
                                OutlinedTextField(
                                    value = model,
                                    onValueChange = { model = it },
                                    label = { Text("Tačan naziv modela") },
                                    singleLine = true,
                                    shape = RoundedCornerShape(10.dp),
                                    colors = ktFieldColors(),
                                    modifier = Modifier.fillMaxWidth(),
                                )
                            }
                        }

                        TitlePreviewCard(
                            title = title,
                            isEditing = showTitleEditor,
                            onToggleEdit = { showTitleEditor = !showTitleEditor },
                            onTitleChange = { title = it; titleEditedManually = true },
                            onResetAuto = { titleEditedManually = false; title = composeSuggestedTitle() },
                        )

                        FieldLabel("Memorija")
                        FlowRow(horizontalArrangement = Arrangement.spacedBy(8.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                            activeStorageVariants.forEach { variant ->
                                val on = storage.equals(variant.storage, ignoreCase = true)
                                KtChoiceChip(label = variant.storage, selected = on) {
                                    if (on) { storage = ""; phoneVariantId = "" }
                                    else { storage = variant.storage; phoneVariantId = variant.id }
                                }
                            }
                        }

                        FieldLabel("Stanje uređaja")
                        FlowRow(horizontalArrangement = Arrangement.spacedBy(8.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                            phoneConditions.forEach { c -> KtChoiceChip(label = c, selected = condition == c) { condition = c } }
                        }

                        BatteryHealthCard(
                            batteryUnknown = batteryUnknown,
                            batteryPct = batterySlider,
                            onSetUnknown = { batteryUnknown = it },
                            onChangePct = { pct -> batteryUnknown = false; batterySlider = pct },
                        )

                        AnimatedVisibility(visible = listingType == "trade") {
                            Column(verticalArrangement = Arrangement.spacedBy(6.dp)) {
                                FieldLabel("Menjam za…")
                                OutlinedTextField(
                                    value = tradeFor,
                                    onValueChange = { tradeFor = it; showTradeDropdown = true },
                                    placeholder = { Text("npr. iPhone 16 Pro ili Galaxy S24 Ultra") },
                                    leadingIcon = { Icon(Icons.Filled.SwapHoriz, contentDescription = null, tint = MaterialTheme.colorScheme.primary) },
                                    singleLine = true,
                                    shape = RoundedCornerShape(12.dp),
                                    colors = ktFieldColors(),
                                    modifier = Modifier.fillMaxWidth(),
                                )
                                AnimatedVisibility(visible = showTradeDropdown && tradeSuggestions.isNotEmpty()) {
                                    ModelAutocompleteDropdown(
                                        suggestions = tradeSuggestions,
                                        onSelect = { tradeFor = it.label; showTradeDropdown = false },
                                        onDismiss = { showTradeDropdown = false },
                                    )
                                }
                            }
                        }

                        val filledExtrasCount = listOf(deviceType != "phone", ram.isNotBlank(), color.isNotBlank(), simStatus.isNotBlank(), hasWarranty, selectedAccessories.isNotEmpty()).count { it }
                        Surface(
                            shape = RoundedCornerShape(12.dp),
                            color = MaterialTheme.colorScheme.surfaceVariant.copy(alpha = 0.55f),
                            border = BorderStroke(1.dp, MaterialTheme.colorScheme.outline),
                            modifier = Modifier.fillMaxWidth().clickable { moreDetailsOpen = !moreDetailsOpen },
                        ) {
                            Row(
                                modifier = Modifier.padding(horizontal = 12.dp, vertical = 11.dp),
                                verticalAlignment = Alignment.CenterVertically,
                                horizontalArrangement = Arrangement.SpaceBetween,
                            ) {
                                Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                                    Text("Više detalja (RAM, boja, SIM, garancija, oprema)", fontSize = 13.sp, fontWeight = FontWeight.SemiBold)
                                    if (filledExtrasCount > 0) {
                                        Box(modifier = Modifier.clip(CircleShape).background(KtGreen).padding(horizontal = 7.dp, vertical = 2.dp)) {
                                            Text(filledExtrasCount.toString(), color = Color.White, fontSize = 11.sp, fontWeight = FontWeight.Bold)
                                        }
                                    }
                                }
                                Icon(if (moreDetailsOpen) Icons.Filled.ExpandLess else Icons.Filled.ExpandMore, contentDescription = null, tint = MaterialTheme.colorScheme.primary)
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
                                FlowRow(horizontalArrangement = Arrangement.spacedBy(7.dp), verticalArrangement = Arrangement.spacedBy(7.dp)) {
                                    deviceTypes.forEach { dt -> KtChoiceChip(dt.label, deviceType == dt.key, compact = true) { deviceType = dt.key } }
                                }
                                FieldLabel("RAM memorija")
                                FlowRow(horizontalArrangement = Arrangement.spacedBy(7.dp), verticalArrangement = Arrangement.spacedBy(7.dp)) {
                                    ramOptions.forEach { r -> KtChoiceChip(r, ram == r, compact = true) { ram = if (ram == r) "" else r } }
                                }
                                FieldLabel("Boja")
                                val catalogColors = selectedCatalogModel?.colors.orEmpty()
                                if (catalogColors.isNotEmpty()) {
                                    FlowRow(horizontalArrangement = Arrangement.spacedBy(7.dp), verticalArrangement = Arrangement.spacedBy(7.dp)) {
                                        catalogColors.forEach { c ->
                                            KtChoiceChip(c, !customColorMode && color.equals(c, ignoreCase = true), compact = true) {
                                                customColorMode = false; color = if (color.equals(c, ignoreCase = true)) "" else c
                                            }
                                        }
                                        KtChoiceChip("Druga boja", customColorMode, compact = true) { customColorMode = !customColorMode }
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
                                FlowRow(horizontalArrangement = Arrangement.spacedBy(7.dp), verticalArrangement = Arrangement.spacedBy(7.dp)) {
                                    simStatuses.forEach { sim -> KtChoiceChip(sim, simStatus == sim, compact = true) { simStatus = if (simStatus == sim) "" else sim } }
                                }
                                Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                                    Text("Ima garanciju", fontSize = 13.sp, fontWeight = FontWeight.SemiBold)
                                    Switch(checked = hasWarranty, onCheckedChange = { hasWarranty = it }, colors = SwitchDefaults.colors(checkedTrackColor = KtGreen))
                                }
                                AnimatedVisibility(visible = hasWarranty) {
                                    OutlinedTextField(
                                        value = warrantyMonths,
                                        onValueChange = { warrantyMonths = it.filter(Char::isDigit).take(2) },
                                        label = { Text("Trajanje garancije (meseci)") },
                                        singleLine = true,
                                        keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
                                        shape = RoundedCornerShape(10.dp),
                                        colors = ktFieldColors(),
                                        modifier = Modifier.fillMaxWidth(),
                                    )
                                }
                                FieldLabel("Prateća oprema")
                                FlowRow(horizontalArrangement = Arrangement.spacedBy(7.dp), verticalArrangement = Arrangement.spacedBy(7.dp)) {
                                    accessoryOptions.forEach { acc ->
                                        val on = acc.key in selectedAccessories
                                        KtChoiceChip(acc.label, on, compact = true, showCheck = true) {
                                            selectedAccessories = if (on) selectedAccessories - acc.key else selectedAccessories + acc.key
                                        }
                                    }
                                }
                            }
                        }
                    }

                    if (adType == "delovi") {
                        val activeKindChips = if (isRealParts) partsOnlyChips else opremaOnlyChips
                        FieldLabel(if (isRealParts) "Vrsta rezervnog dela" else "Vrsta opreme")
                        FlowRow(horizontalArrangement = Arrangement.spacedBy(8.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                            activeKindChips.forEach { kind ->
                                KtChoiceChip(kind.label, selectedPartsKind?.key == kind.key) {
                                    selectedPartsKind = kind
                                    if (isRealParts) {
                                        partQuality = ""
                                        partFrame = ""
                                    }
                                }
                            }
                        }
                        FieldLabel("Kompatibilni modeli (iz baze ili ručno)")
                        Row(
                            modifier = Modifier.fillMaxWidth(),
                            horizontalArrangement = Arrangement.spacedBy(8.dp),
                            verticalAlignment = Alignment.CenterVertically,
                        ) {
                            OutlinedTextField(
                                value = compatQuery,
                                onValueChange = { compatQuery = it; showCompatDropdown = true },
                                placeholder = { Text("npr. iPhone 14 Pro, Galaxy S23…") },
                                leadingIcon = { Icon(Icons.Filled.Search, contentDescription = null, tint = MaterialTheme.colorScheme.primary) },
                                singleLine = true,
                                shape = RoundedCornerShape(12.dp),
                                colors = ktFieldColors(),
                                modifier = Modifier.weight(1f),
                            )
                            if (compatQuery.trim().length >= 2) {
                                OutlinedButton(
                                    onClick = {
                                        val clean = compatQuery.trim()
                                        if (clean.isNotBlank() && clean !in compatibleList) {
                                            compatibleList = compatibleList + clean
                                        }
                                        compatQuery = ""
                                        showCompatDropdown = false
                                    },
                                    shape = RoundedCornerShape(12.dp),
                                    contentPadding = PaddingValues(horizontal = 12.dp, vertical = 14.dp),
                                ) {
                                    Text("+ Dodaj", fontSize = 12.sp, fontWeight = FontWeight.Bold)
                                }
                            }
                        }
                        AnimatedVisibility(visible = showCompatDropdown && compatSuggestions.isNotEmpty()) {
                            ModelAutocompleteDropdown(
                                suggestions = compatSuggestions,
                                onSelect = { chosen ->
                                    if (chosen.label !in compatibleList) compatibleList = compatibleList + chosen.label
                                    if (brand.isBlank() && chosen.brand.isNotBlank()) brand = chosen.brand
                                    compatQuery = ""; showCompatDropdown = false
                                },
                                onDismiss = { showCompatDropdown = false },
                            )
                        }
                        if (compatibleList.isNotEmpty()) {
                            FlowRow(horizontalArrangement = Arrangement.spacedBy(6.dp), verticalArrangement = Arrangement.spacedBy(6.dp)) {
                                compatibleList.forEach { item ->
                                    Surface(
                                        shape = RoundedCornerShape(20.dp),
                                        color = MaterialTheme.colorScheme.primaryContainer,
                                        border = BorderStroke(1.dp, MaterialTheme.colorScheme.primary),
                                    ) {
                                        Row(modifier = Modifier.padding(start = 10.dp, end = 6.dp, top = 5.dp, bottom = 5.dp), verticalAlignment = Alignment.CenterVertically) {
                                            Text(item, fontSize = 12.sp, fontWeight = FontWeight.SemiBold, color = MaterialTheme.colorScheme.onPrimaryContainer)
                                            Spacer(Modifier.width(4.dp))
                                            Icon(Icons.Filled.Close, contentDescription = "Ukloni", tint = MaterialTheme.colorScheme.onPrimaryContainer, modifier = Modifier.size(16.dp).clickable { compatibleList = compatibleList - item })
                                        }
                                    }
                                }
                            }
                        }
                        if (isRealParts) {
                            FieldLabel("Šifra dela / OEM kod (opciono)")
                            OutlinedTextField(
                                value = partSku,
                                onValueChange = { partSku = it.take(60) },
                                placeholder = { Text("npr. GH82-30464A ili A2482") },
                                singleLine = true,
                                shape = RoundedCornerShape(12.dp),
                                colors = ktFieldColors(),
                                modifier = Modifier.fillMaxWidth(),
                            )
                            FieldLabel("Dostupnost")
                            FlowRow(horizontalArrangement = Arrangement.spacedBy(8.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                                partStockOptions.forEach { st ->
                                    KtChoiceChip(st, partStock == st, compact = true) { partStock = st }
                                }
                            }
                        } else {
                            FieldLabel("Originalnost")
                            FlowRow(horizontalArrangement = Arrangement.spacedBy(8.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                                originalityOptions.forEach { orig -> KtChoiceChip(orig, originality == orig, compact = true) { originality = orig } }
                            }
                            FieldLabel("Stanje")
                            Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                                opremaConditions.forEach { c -> KtChoiceChip(c, condition == c) { condition = c } }
                            }
                        }
                    }

                    if (adType == "servis") {
                        FieldLabel("Vrste usluga")
                        FlowRow(horizontalArrangement = Arrangement.spacedBy(7.dp), verticalArrangement = Arrangement.spacedBy(7.dp)) {
                            serviceTypeOptions.forEach { svc ->
                                val on = svc.key in selectedServiceTypes
                                KtChoiceChip(svc.label, on, compact = true, showCheck = true) {
                                    selectedServiceTypes = if (on) selectedServiceTypes - svc.key else selectedServiceTypes + svc.key
                                }
                            }
                        }
                        FieldLabel("Brendovi koje servisirate")
                        FlowRow(horizontalArrangement = Arrangement.spacedBy(7.dp), verticalArrangement = Arrangement.spacedBy(7.dp)) {
                            brands.take(12).forEach { b ->
                                val on = b in selectedSupportedBrands
                                KtChoiceChip(b, on, compact = true, showCheck = true) {
                                    selectedSupportedBrands = if (on) selectedSupportedBrands - b else selectedSupportedBrands + b
                                }
                            }
                        }
                        Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                            Text("Garancija na rad", fontSize = 13.sp, fontWeight = FontWeight.SemiBold)
                            Switch(checked = hasWorkWarranty, onCheckedChange = { hasWorkWarranty = it }, colors = SwitchDefaults.colors(checkedTrackColor = KtGreen))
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
                        FlowRow(horizontalArrangement = Arrangement.spacedBy(7.dp), verticalArrangement = Arrangement.spacedBy(7.dp)) {
                            serviceExtraOptions.forEach { ext ->
                                val on = ext.key in selectedServiceExtras
                                KtChoiceChip(ext.label, on, compact = true, showCheck = true) {
                                    selectedServiceExtras = if (on) selectedServiceExtras - ext.key else selectedServiceExtras + ext.key
                                }
                            }
                        }
                    }

                    if (adType != "telefon") {
                        TitlePreviewCard(
                            title = title,
                            isEditing = showTitleEditor,
                            onToggleEdit = { showTitleEditor = !showTitleEditor },
                            onTitleChange = { title = it; titleEditedManually = true },
                            onResetAuto = { titleEditedManually = false; title = composeSuggestedTitle() },
                        )
                    }
                }

                Button(
                    onClick = { goToStep(2) },
                    colors = ButtonDefaults.buttonColors(containerColor = KtGreen, contentColor = Color.White),
                    modifier = Modifier.fillMaxWidth().height(50.dp),
                    shape = RoundedCornerShape(14.dp),
                ) {
                    Text(
                        text = if (isRealParts) "Dalje: Kvalitet i slike →" else "Dalje: Fotografije →",
                        fontSize = 15.sp,
                        fontWeight = FontWeight.Bold,
                    )
                }
                } // kraj Korak 1

                if (wizardStep == 2) {
                // Dinamičke specifikacije dela (samo za Delovi — identično webu!)
                if (isRealParts) {
                    val eqNow = selectedPartsKind?.equipmentType.orEmpty()
                    FormSectionCard(
                        stepNumber = 2,
                        title = "Kvalitet i specifikacije dela",
                        subtitle = eqNow.ifBlank { "Rezervni deo" },
                        completed = partQuality.isNotBlank() || condition.isNotBlank(),
                    ) {
                        FieldLabel("Stanje dela")
                        FlowRow(horizontalArrangement = Arrangement.spacedBy(8.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                            partsConditions.forEach { c -> KtChoiceChip(c, condition == c, compact = true) { condition = c } }
                        }

                        when (eqNow) {
                            "Displej/LCD" -> {
                                FieldLabel("Klasa ekrana")
                                FlowRow(horizontalArrangement = Arrangement.spacedBy(8.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                                    partQualityScreen.forEach { q ->
                                        KtChoiceChip(q, partQuality == q, compact = true) { partQuality = if (partQuality == q) "" else q }
                                    }
                                }
                                FieldLabel("Ram")
                                Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                                    partFrameOptions.forEach { f ->
                                        KtChoiceChip(f, partFrame == f, compact = true) { partFrame = if (partFrame == f) "" else f }
                                    }
                                }
                                FieldLabel("Boja (opciono)")
                                OutlinedTextField(
                                    value = partColor,
                                    onValueChange = { partColor = it.take(40) },
                                    placeholder = { Text("npr. Crna, Bela, Plava") },
                                    singleLine = true,
                                    shape = RoundedCornerShape(12.dp),
                                    colors = ktFieldColors(),
                                    modifier = Modifier.fillMaxWidth(),
                                )
                            }
                            "Baterija" -> {
                                FieldLabel("Klasa baterije")
                                FlowRow(horizontalArrangement = Arrangement.spacedBy(8.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                                    partQualityBattery.forEach { q ->
                                        KtChoiceChip(q, partQuality == q, compact = true) { partQuality = if (partQuality == q) "" else q }
                                    }
                                }
                                FieldLabel("Kapacitet baterije")
                                FlowRow(horizontalArrangement = Arrangement.spacedBy(8.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                                    partBatteryHealthOptions.forEach { bh ->
                                        KtChoiceChip(bh, partBatteryHealth == bh, compact = true) { partBatteryHealth = if (partBatteryHealth == bh) "" else bh }
                                    }
                                }
                                Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                                    Text("Lepak / traka uključena", fontSize = 13.sp, fontWeight = FontWeight.SemiBold)
                                    Switch(checked = partAdhesive, onCheckedChange = { partAdhesive = it }, colors = SwitchDefaults.colors(checkedTrackColor = KtGreen))
                                }
                            }
                            "Kućište/Staklo" -> {
                                FieldLabel("Tip kućišta")
                                FlowRow(horizontalArrangement = Arrangement.spacedBy(8.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                                    partGlassTypes.forEach { g ->
                                        KtChoiceChip(g, partGlassType == g, compact = true) { partGlassType = if (partGlassType == g) "" else g }
                                    }
                                }
                                FieldLabel("Klasa")
                                FlowRow(horizontalArrangement = Arrangement.spacedBy(8.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                                    partQualityGeneral.forEach { q ->
                                        KtChoiceChip(q, partQuality == q, compact = true) { partQuality = if (partQuality == q) "" else q }
                                    }
                                }
                                FieldLabel("Boja (opciono)")
                                OutlinedTextField(
                                    value = partColor,
                                    onValueChange = { partColor = it.take(40) },
                                    placeholder = { Text("npr. Midnight, Graphite, Zelena") },
                                    singleLine = true,
                                    shape = RoundedCornerShape(12.dp),
                                    colors = ktFieldColors(),
                                    modifier = Modifier.fillMaxWidth(),
                                )
                            }
                            "Matična ploča" -> {
                                FieldLabel("Memorija ploče")
                                FlowRow(horizontalArrangement = Arrangement.spacedBy(8.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                                    defaultStorages.forEach { st ->
                                        KtChoiceChip(st, partBoardStorage == st, compact = true) { partBoardStorage = if (partBoardStorage == st) "" else st }
                                    }
                                }
                                FieldLabel("Status naloga (iCloud / FRP)")
                                FlowRow(horizontalArrangement = Arrangement.spacedBy(8.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                                    partBoardLocks.forEach { lk ->
                                        KtChoiceChip(lk, partBoardLock == lk, compact = true) { partBoardLock = if (partBoardLock == lk) "" else lk }
                                    }
                                }
                                Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                                    Text("Face ID / Touch ID ispravan", fontSize = 13.sp, fontWeight = FontWeight.SemiBold)
                                    Switch(checked = partFaceId, onCheckedChange = { partFaceId = it }, colors = SwitchDefaults.colors(checkedTrackColor = KtGreen))
                                }
                            }
                            else -> {
                                FieldLabel("Klasa dela")
                                FlowRow(horizontalArrangement = Arrangement.spacedBy(8.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                                    partQualityGeneral.forEach { q ->
                                        KtChoiceChip(q, partQuality == q, compact = true) { partQuality = if (partQuality == q) "" else q }
                                    }
                                }
                            }
                        }

                        Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                            Text("Testiran pre slanja", fontSize = 13.sp, fontWeight = FontWeight.SemiBold)
                            Switch(checked = partTested, onCheckedChange = { partTested = it }, colors = SwitchDefaults.colors(checkedTrackColor = KtGreen))
                        }
                    }
                }

                // Sekcija 2: Fotografije
                PhotoPickerCard(
                    selectedImages = selectedImages,
                    compact = false,
                    rotatingIndex = rotatingImageIndex,
                    onPickGallery = { galleryPicker.launch(PickVisualMediaRequest(ActivityResultContracts.PickVisualMedia.ImageOnly)) },
                    onLaunchCamera = ::launchCamera,
                    onRemove = { idx ->
                        selectedImages = selectedImages.filterIndexed { i, _ -> i != idx }
                        if (editingImageIndex == idx) editingImageIndex = -1
                    },
                    onRotateRight = { idx -> rotateSelectedImage(idx, 90f) },
                    onInspect = { idx -> editingImageIndex = idx },
                    onReorder = { from, to ->
                        if (from in selectedImages.indices && to in selectedImages.indices && from != to) {
                            val list = selectedImages.toMutableList()
                            val item = list.removeAt(from)
                            list.add(to, item)
                            selectedImages = list
                        }
                    },
                )

                Row(
                    modifier = Modifier.fillMaxWidth(),
                    horizontalArrangement = Arrangement.spacedBy(10.dp),
                ) {
                    OutlinedButton(
                        onClick = { goToStep(1) },
                        modifier = Modifier.weight(0.4f).height(50.dp),
                        shape = RoundedCornerShape(14.dp),
                    ) {
                        Text("← Nazad", fontWeight = FontWeight.Bold)
                    }
                    Button(
                        onClick = {
                            if (adType == "telefon" && listingType != "buy" && selectedImages.isEmpty()) {
                                onShowMessage("Za prodaju telefona dodaj bar jednu fotografiju pre nastavka.")
                            } else {
                                goToStep(3)
                            }
                        },
                        colors = ButtonDefaults.buttonColors(containerColor = KtGreen, contentColor = Color.White),
                        modifier = Modifier.weight(0.6f).height(50.dp),
                        shape = RoundedCornerShape(14.dp),
                    ) {
                        Text("Dalje: Cena i objava →", fontWeight = FontWeight.Bold)
                    }
                }
                } // kraj Korak 2

                if (wizardStep == 3) {
                // Sekcija 3: Cena, lokacija, kontakt, opis
                FormSectionCard(
                    stepNumber = 3,
                    title = "Cena, lokacija i opis",
                    subtitle = "Dodaj cenu, grad i opis",
                    completed = step3Done,
                ) {
                    KtSegmentedControl(
                        options = listOf("fixed" to "Iznos", "negotiable" to "Po dogovoru"),
                        selectedKey = if (priceOpen) "negotiable" else "fixed",
                        onSelect = { priceOpen = (it == "negotiable") },
                    )
                    AnimatedVisibility(visible = !priceOpen) {
                        Column(verticalArrangement = Arrangement.spacedBy(6.dp)) {
                            Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(8.dp), verticalAlignment = Alignment.CenterVertically) {
                                OutlinedTextField(
                                    value = price,
                                    onValueChange = { price = it.filter(Char::isDigit).take(7) },
                                    placeholder = { Text(if (currency == "eur") "npr. 650" else "npr. 75000") },
                                    suffix = { Text(if (currency == "eur") "€" else "din", fontWeight = FontWeight.Bold, color = MaterialTheme.colorScheme.primary) },
                                    singleLine = true,
                                    keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
                                    shape = RoundedCornerShape(12.dp),
                                    colors = ktFieldColors(),
                                    modifier = Modifier.weight(1f),
                                )
                                Row(modifier = Modifier.clip(RoundedCornerShape(12.dp)).background(MaterialTheme.colorScheme.surfaceVariant).padding(3.dp)) {
                                    listOf("eur" to "EUR", "rsd" to "RSD").forEach { (curKey, curLbl) ->
                                        val on = currency == curKey
                                        Box(
                                            modifier = Modifier
                                                .clip(RoundedCornerShape(9.dp))
                                                .background(if (on) KtGreen else Color.Transparent)
                                                .clickable { currency = curKey }
                                                .padding(horizontal = 12.dp, vertical = 12.dp),
                                        ) {
                                            Text(curLbl, fontSize = 12.sp, fontWeight = FontWeight.Bold, color = if (on) Color.White else MaterialTheme.colorScheme.onSurfaceVariant)
                                        }
                                    }
                                }
                            }
                            val numericPrice = price.toLongOrNull() ?: 0L
                            if (numericPrice > 0L) {
                                val nf = remember { NumberFormat.getNumberInstance(Locale("sr", "RS")) }
                                val converted = if (currency == "eur") {
                                    "≈ ${nf.format((numericPrice * eurRsdRate).roundToInt())} din (NBS kurs ${"%.1f".format(eurRsdRate)})"
                                } else {
                                    "≈ ${nf.format((numericPrice / eurRsdRate).roundToInt())} € (NBS kurs ${"%.1f".format(eurRsdRate)})"
                                }
                                Text(converted, fontSize = 12.sp, fontWeight = FontWeight.Medium, color = MaterialTheme.colorScheme.primary, modifier = Modifier.padding(start = 4.dp))
                            }
                        }
                    }

                    if (adType == "telefon") {
                        SitePriceHintBanner(
                            hint = priceHint,
                            onUsePrice = { suggested ->
                                price = suggested.toString()
                                currency = "eur"
                                priceOpen = false
                            },
                        )
                    }

                    if (isRealParts) {
                        Row(
                            modifier = Modifier.fillMaxWidth(),
                            horizontalArrangement = Arrangement.SpaceBetween,
                            verticalAlignment = Alignment.CenterVertically,
                        ) {
                            Text("Moguća ugradnja u servisu", fontSize = 13.sp, fontWeight = FontWeight.SemiBold)
                            Switch(
                                checked = partInstall,
                                onCheckedChange = { partInstall = it },
                                colors = SwitchDefaults.colors(checkedTrackColor = KtGreen),
                            )
                        }
                        AnimatedVisibility(visible = partInstall) {
                            OutlinedTextField(
                                value = partInstallPrice,
                                onValueChange = { partInstallPrice = it.take(40) },
                                label = { Text("Cena ugradnje (opciono)") },
                                placeholder = { Text("npr. +20€ ugradnja") },
                                singleLine = true,
                                shape = RoundedCornerShape(12.dp),
                                colors = ktFieldColors(),
                                modifier = Modifier.fillMaxWidth(),
                            )
                        }
                    }

                    TitlePreviewCard(
                        title = title,
                        isEditing = showTitleEditor,
                        onToggleEdit = { showTitleEditor = !showTitleEditor },
                        onTitleChange = { title = it; titleEditedManually = true },
                        onResetAuto = { titleEditedManually = false; title = composeSuggestedTitle() },
                    )

                    if (shopCategories.isNotEmpty()) {
                        FieldLabel("Kategorija u tvom izlogu")
                        Row(modifier = Modifier.horizontalScroll(rememberScrollState()), horizontalArrangement = Arrangement.spacedBy(6.dp)) {
                            KtChoiceChip("Bez kategorije", selectedShopCategoryId.isBlank(), compact = true) { selectedShopCategoryId = "" }
                            shopCategories.forEach { sc ->
                                KtChoiceChip(sc.label, selectedShopCategoryId == sc.key, compact = true) { selectedShopCategoryId = sc.key }
                            }
                        }
                    }

                    FieldLabel("Grad / Lokacija *")
                    OutlinedTextField(
                        value = location,
                        onValueChange = { location = it; showCityDropdown = true },
                        placeholder = { Text("Počni da kucaš grad (npr. Beograd, Novi Pazar…)") },
                        leadingIcon = { Icon(Icons.Filled.LocationOn, contentDescription = null, tint = MaterialTheme.colorScheme.primary) },
                        trailingIcon = {
                            if (location.isNotEmpty()) {
                                IconButton(onClick = { location = ""; showCityDropdown = true }) {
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
                        SimpleAutocompleteDropdown(citySuggestions, Icons.Filled.LocationOn) { location = it; showCityDropdown = false }
                    }
                    Row(horizontalArrangement = Arrangement.spacedBy(6.dp), modifier = Modifier.horizontalScroll(rememberScrollState())) {
                        cities.take(8).forEach { c ->
                            KtChoiceChip(c, location.equals(c, ignoreCase = true), compact = true) { location = c; showCityDropdown = false }
                        }
                    }

                    FieldLabel("Kontakt telefon")
                    OutlinedTextField(
                        value = contactPhone,
                        onValueChange = { contactPhone = it },
                        placeholder = { Text("npr. 064 123 4567") },
                        leadingIcon = { Icon(Icons.Filled.Phone, contentDescription = null, tint = MaterialTheme.colorScheme.primary) },
                        singleLine = true,
                        keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Phone),
                        shape = RoundedCornerShape(12.dp),
                        colors = ktFieldColors(),
                        modifier = Modifier.fillMaxWidth(),
                    )

                    Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                        FieldLabel("Opis oglasa")
                        Surface(
                            shape = RoundedCornerShape(20.dp),
                            color = MaterialTheme.colorScheme.primaryContainer,
                            border = BorderStroke(1.dp, MaterialTheme.colorScheme.primary.copy(alpha = 0.45f)),
                            modifier = Modifier.clickable {
                                description = generateSuggestedDescription()
                                onShowMessage("Opis je predložen — možeš ga slobodno izmeniti.")
                            },
                        ) {
                            Row(modifier = Modifier.padding(horizontal = 10.dp, vertical = 5.dp), verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(4.dp)) {
                                Icon(Icons.Filled.AutoAwesome, contentDescription = null, tint = MaterialTheme.colorScheme.onPrimaryContainer, modifier = Modifier.size(14.dp))
                                Text("Predloži opis", fontSize = 12.sp, fontWeight = FontWeight.Bold, color = MaterialTheme.colorScheme.onPrimaryContainer)
                            }
                        }
                    }
                    FlowRow(horizontalArrangement = Arrangement.spacedBy(6.dp), verticalArrangement = Arrangement.spacedBy(6.dp)) {
                        QUICK_DESC_TAGS.forEach { tag ->
                            val on = tag in selectedQuickTags
                            KtChoiceChip(if (on) tag else "+ $tag", on, compact = true, showCheck = true) {
                                selectedQuickTags = if (on) selectedQuickTags - tag else selectedQuickTags + tag
                                description = generateSuggestedDescription()
                            }
                        }
                    }
                    OutlinedTextField(
                        value = description,
                        onValueChange = { description = it },
                        placeholder = { Text("Stanje ekrana i kućišta, kutija/punjač, preuzimanje… (automatski ako je prazno)") },
                        minLines = 4,
                        maxLines = 8,
                        shape = RoundedCornerShape(12.dp),
                        colors = ktFieldColors(),
                        modifier = Modifier.fillMaxWidth(),
                    )
                }

                // Pregled oglasa uživo (kao na webu!)
                val previewChips = remember(adType, partsBucket, condition, storage, batteryUnknown, batterySlider, partQuality, partFrame, partTested, originality) {
                    buildList {
                        if (condition.isNotBlank() && adType != "servis") add(condition)
                        if (adType == "telefon") {
                            if (storage.isNotBlank()) add(storage)
                            if (!batteryUnknown) add("BH ${batterySlider.roundToInt()}%")
                        } else if (isRealParts) {
                            if (partQuality.isNotBlank()) add(partQuality)
                            if (partFrame.isNotBlank()) add(partFrame)
                            if (partTested) add("Testiran")
                        } else if (adType == "delovi") {
                            if (originality.isNotBlank() && originality != "Ne znam") add(originality)
                        }
                    }
                }
                val previewIntent = when {
                    adType == "servis" -> "USLUGA"
                    listingType == "buy" -> "TRAŽIM"
                    listingType == "trade" -> "MENJAM"
                    else -> "PRODAJEM"
                }
                val previewPriceText = if (priceOpen || (price.toLongOrNull() ?: 0L) <= 0L) {
                    "Po dogovoru"
                } else {
                    "${price.trim()} ${if (currency == "rsd") "RSD" else "€"}"
                }
                Card(
                    shape = RoundedCornerShape(16.dp),
                    colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
                    border = BorderStroke(1.dp, MaterialTheme.colorScheme.outline),
                    modifier = Modifier.fillMaxWidth(),
                ) {
                    Column(modifier = Modifier.padding(12.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                        Text(
                            text = "PREGLED OGLASA UŽIVO",
                            fontSize = 11.sp,
                            fontWeight = FontWeight.ExtraBold,
                            color = MaterialTheme.colorScheme.primary,
                        )
                        Row(
                            modifier = Modifier.fillMaxWidth(),
                            horizontalArrangement = Arrangement.spacedBy(12.dp),
                            verticalAlignment = Alignment.CenterVertically,
                        ) {
                            Box(
                                modifier = Modifier
                                    .size(78.dp)
                                    .clip(RoundedCornerShape(12.dp))
                                    .background(MaterialTheme.colorScheme.surfaceVariant),
                                contentAlignment = Alignment.Center,
                            ) {
                                if (selectedImages.isNotEmpty()) {
                                    AsyncImage(
                                        model = selectedImages.first(),
                                        contentDescription = "Naslovna slika",
                                        contentScale = ContentScale.Crop,
                                        modifier = Modifier.fillMaxSize(),
                                    )
                                } else {
                                    Icon(
                                        imageVector = Icons.Filled.PhotoLibrary,
                                        contentDescription = null,
                                        tint = MaterialTheme.colorScheme.onSurfaceVariant,
                                        modifier = Modifier.size(28.dp),
                                    )
                                }
                            }
                            Column(modifier = Modifier.weight(1f), verticalArrangement = Arrangement.spacedBy(4.dp)) {
                                Surface(
                                    shape = RoundedCornerShape(6.dp),
                                    color = KtGreen.copy(alpha = 0.14f),
                                ) {
                                    Text(
                                        text = previewIntent,
                                        fontSize = 10.sp,
                                        fontWeight = FontWeight.ExtraBold,
                                        color = KtGreen,
                                        modifier = Modifier.padding(horizontal = 6.dp, vertical = 2.dp),
                                    )
                                }
                                Text(
                                    text = title.ifBlank { composeSuggestedTitle().ifBlank { "Naslov oglasa" } },
                                    fontSize = 14.sp,
                                    fontWeight = FontWeight.Bold,
                                    maxLines = 2,
                                    overflow = TextOverflow.Ellipsis,
                                )
                                Text(
                                    text = previewPriceText,
                                    fontSize = 15.sp,
                                    fontWeight = FontWeight.ExtraBold,
                                    color = KtGreen,
                                )
                                if (previewChips.isNotEmpty()) {
                                    FlowRow(horizontalArrangement = Arrangement.spacedBy(4.dp), verticalArrangement = Arrangement.spacedBy(4.dp)) {
                                        previewChips.take(4).forEach { chip ->
                                            Surface(
                                                shape = RoundedCornerShape(8.dp),
                                                color = MaterialTheme.colorScheme.surfaceVariant,
                                            ) {
                                                Text(
                                                    text = chip,
                                                    fontSize = 10.sp,
                                                    fontWeight = FontWeight.SemiBold,
                                                    color = MaterialTheme.colorScheme.onSurfaceVariant,
                                                    modifier = Modifier.padding(horizontal = 6.dp, vertical = 2.dp),
                                                )
                                            }
                                        }
                                    }
                                }
                                if (location.isNotBlank()) {
                                    Text(
                                        text = "📍 $location",
                                        fontSize = 11.sp,
                                        color = MaterialTheme.colorScheme.onSurfaceVariant,
                                    )
                                }
                            }
                        }
                    }
                }

                OutlinedButton(
                    onClick = { goToStep(2) },
                    modifier = Modifier.fillMaxWidth().height(44.dp),
                    shape = RoundedCornerShape(14.dp),
                ) {
                    Text("← Nazad na slike i specifikacije", fontWeight = FontWeight.Bold)
                }
                } // kraj Korak 3
            }

            // =========================================================================
            // DUGMAD ZA OBJAVU (OBJAVI + OBJAVI I DODAJ SLEDEĆI ⚡)
            // =========================================================================
            if (quickMode || wizardStep == 3) {
            Button(
                onClick = { submitAd(addAnother = false) },
                enabled = !isSubmitting && !isBootstrapping,
                colors = ButtonDefaults.buttonColors(containerColor = KtGreen, contentColor = Color.White),
                modifier = Modifier.fillMaxWidth().height(52.dp),
                shape = RoundedCornerShape(14.dp),
            ) {
                if (isSubmitting) {
                    CircularProgressIndicator(modifier = Modifier.size(20.dp), color = Color.White, strokeWidth = 2.5.dp)
                    Spacer(Modifier.width(10.dp))
                    Text("Objavljivanje…", fontWeight = FontWeight.Bold, fontSize = 15.sp)
                } else {
                    Icon(Icons.Filled.CheckCircle, contentDescription = null, modifier = Modifier.size(20.dp))
                    Spacer(Modifier.width(8.dp))
                    Text("Objavi oglas besplatno", fontSize = 15.5.sp, fontWeight = FontWeight.ExtraBold)
                }
            }

            OutlinedButton(
                onClick = { submitAd(addAnother = true) },
                enabled = !isSubmitting && !isBootstrapping,
                border = BorderStroke(1.dp, MaterialTheme.colorScheme.primary.copy(alpha = 0.6f)),
                colors = ButtonDefaults.outlinedButtonColors(contentColor = MaterialTheme.colorScheme.primary),
                modifier = Modifier.fillMaxWidth().height(46.dp),
                shape = RoundedCornerShape(14.dp),
            ) {
                Icon(Icons.Filled.Bolt, contentDescription = null, modifier = Modifier.size(18.dp))
                Spacer(Modifier.width(6.dp))
                Text("Objavi i dodaj sledeći", fontSize = 14.sp, fontWeight = FontWeight.Bold)
            }
            }

            Spacer(Modifier.height(14.dp))
        }

        val editIdx = editingImageIndex
        if (editIdx in selectedImages.indices) {
            PhotoEditorDialog(
                uri = selectedImages[editIdx],
                index = editIdx,
                total = selectedImages.size,
                isCover = editIdx == 0,
                isRotating = rotatingImageIndex == editIdx,
                onRotate = { deg -> rotateSelectedImage(editIdx, deg) },
                onSetCover = {
                    if (editIdx > 0) {
                        val list = selectedImages.toMutableList()
                        val picked = list.removeAt(editIdx)
                        list.add(0, picked)
                        selectedImages = list
                        editingImageIndex = 0
                        onShowMessage("Slika je postavljena kao naslovna.")
                    }
                },
                onRemove = {
                    selectedImages = selectedImages.filterIndexed { i, _ -> i != editIdx }
                    editingImageIndex = -1
                },
                onDismiss = { editingImageIndex = -1 },
            )
        }
    }
}

// =========================================================================
// ✨ PAMETNA 1-LINIJA HERO KARTICA
// =========================================================================

@Composable
private fun SitePriceHintBanner(
    hint: PriceEstimateResultResponse?,
    onUsePrice: (Int) -> Unit,
) {
    if (hint == null || !hint.ok || hint.value <= 0) return
    Surface(
        shape = RoundedCornerShape(10.dp),
        color = MaterialTheme.colorScheme.primaryContainer.copy(alpha = 0.55f),
        border = BorderStroke(1.dp, MaterialTheme.colorScheme.primary.copy(alpha = 0.35f)),
        modifier = Modifier
            .fillMaxWidth()
            .clickable { onUsePrice(hint.value) },
    ) {
        Row(
            modifier = Modifier.padding(horizontal = 11.dp, vertical = 8.dp),
            horizontalArrangement = Arrangement.SpaceBetween,
            verticalAlignment = Alignment.CenterVertically,
        ) {
            Text(
                text = "💡 Prosek na sajtu: ${hint.value} €" + if (hint.low > 0 && hint.high > 0) " (${hint.low}–${hint.high} €)" else "",
                fontSize = 12.sp,
                fontWeight = FontWeight.SemiBold,
                color = MaterialTheme.colorScheme.onPrimaryContainer,
                modifier = Modifier.weight(1f),
            )
            Surface(
                shape = RoundedCornerShape(99.dp),
                color = KtGreen,
            ) {
                Text(
                    text = "Ubaci ${hint.value} €",
                    fontSize = 11.sp,
                    fontWeight = FontWeight.Bold,
                    color = Color.White,
                    modifier = Modifier.padding(horizontal = 9.dp, vertical = 4.dp),
                )
            }
        }
    }
}

@OptIn(ExperimentalLayoutApi::class)
@Composable
private fun SmartOneLineCard(
    input: String,
    parsed: SmartParsedAd,
    onInputChange: (String) -> Unit,
    onPickExample: (String) -> Unit,
    onPasteAndApply: (String) -> Unit,
    onApply: () -> Unit,
    onClear: () -> Unit,
) {
    val isDark = LocalIsDarkTheme.current
    val clipboard = LocalClipboardManager.current
    Card(
        shape = RoundedCornerShape(16.dp),
        colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
        border = BorderStroke(1.5.dp, MaterialTheme.colorScheme.primary.copy(alpha = 0.6f)),
        elevation = CardDefaults.cardElevation(defaultElevation = if (isDark) 0.dp else 2.dp),
        modifier = Modifier.fillMaxWidth(),
    ) {
        Column {
            // Suptilni gornji header sa iskricom
            Row(
                modifier = Modifier
                    .fillMaxWidth()
                    .background(
                        Brush.horizontalGradient(
                            if (isDark) listOf(Color(0xFF102A1E), Color(0xFF163828))
                            else listOf(Color(0xFFE8F5E9), Color(0xFFDCFCE7))
                        )
                    )
                    .padding(horizontal = 14.dp, vertical = 10.dp),
                verticalAlignment = Alignment.CenterVertically,
                horizontalArrangement = Arrangement.spacedBy(8.dp),
            ) {
                Box(
                    modifier = Modifier
                        .size(28.dp)
                        .clip(CircleShape)
                        .background(KtGreen),
                    contentAlignment = Alignment.Center,
                ) {
                    Icon(Icons.Filled.AutoAwesome, contentDescription = null, tint = Color.White, modifier = Modifier.size(16.dp))
                }
                Column(modifier = Modifier.weight(1f)) {
                    Text(
                        text = "Pametna 1-linija",
                        fontWeight = FontWeight.ExtraBold,
                        fontSize = 14.5.sp,
                        color = MaterialTheme.colorScheme.onPrimaryContainer,
                    )
                    Text(
                        text = "Ukucaj ili nalepi u jednom redu — sama popuni sve!",
                        fontSize = 11.sp,
                        color = MaterialTheme.colorScheme.onPrimaryContainer.copy(alpha = 0.8f),
                    )
                }
            }

            Column(
                modifier = Modifier.padding(12.dp),
                verticalArrangement = Arrangement.spacedBy(9.dp),
            ) {
                OutlinedTextField(
                    value = input,
                    onValueChange = onInputChange,
                    placeholder = { Text("npr. iPhone 15 Pro 256GB BH 94% 750e novo", fontSize = 13.5.sp) },
                    trailingIcon = {
                        if (input.isNotEmpty()) {
                            IconButton(onClick = onClear) {
                                Icon(Icons.Filled.Close, contentDescription = "Obriši", modifier = Modifier.size(18.dp))
                            }
                        } else {
                            Surface(
                                shape = RoundedCornerShape(8.dp),
                                color = MaterialTheme.colorScheme.primaryContainer,
                                modifier = Modifier
                                    .padding(end = 6.dp)
                                    .clickable {
                                        val clip = clipboard.getText()?.text?.trim().orEmpty()
                                        if (clip.isNotBlank()) {
                                            onPasteAndApply(clip)
                                        }
                                    },
                            ) {
                                Row(
                                    modifier = Modifier.padding(horizontal = 8.dp, vertical = 5.dp),
                                    verticalAlignment = Alignment.CenterVertically,
                                    horizontalArrangement = Arrangement.spacedBy(4.dp),
                                ) {
                                    Icon(Icons.Filled.ContentPaste, contentDescription = "Nalepi", tint = KtGreen, modifier = Modifier.size(14.dp))
                                    Text("Nalepi", fontSize = 11.5.sp, fontWeight = FontWeight.Bold, color = KtGreen)
                                }
                            }
                        }
                    },
                    singleLine = true,
                    keyboardOptions = KeyboardOptions(imeAction = ImeAction.Done),
                    keyboardActions = KeyboardActions(onDone = { onApply() }),
                    shape = RoundedCornerShape(12.dp),
                    colors = ktFieldColors(),
                    modifier = Modifier.fillMaxWidth(),
                )

                // Primeri za 1-klik probu kada je polje prazno
                AnimatedVisibility(visible = input.isBlank()) {
                    Column(verticalArrangement = Arrangement.spacedBy(5.dp)) {
                        Text("Probaj jednim klikom:", fontSize = 11.sp, color = MaterialTheme.colorScheme.onSurfaceVariant, fontWeight = FontWeight.Medium)
                        Row(
                            horizontalArrangement = Arrangement.spacedBy(6.dp),
                            modifier = Modifier.horizontalScroll(rememberScrollState()),
                        ) {
                            SMART_EXAMPLES.forEach { ex ->
                                Surface(
                                    shape = RoundedCornerShape(9.dp),
                                    color = MaterialTheme.colorScheme.surfaceVariant,
                                    border = BorderStroke(1.dp, MaterialTheme.colorScheme.outline),
                                    modifier = Modifier.clickable { onPickExample(ex) },
                                ) {
                                    Text(
                                        text = ex,
                                        fontSize = 11.sp,
                                        color = MaterialTheme.colorScheme.onSurfaceVariant,
                                        modifier = Modifier.padding(horizontal = 9.dp, vertical = 5.dp),
                                    )
                                }
                            }
                        }
                    }
                }

                // Live prepoznati čipovi + dugme "Popuni formu ✨"
                AnimatedVisibility(visible = parsed.hasAnyResult) {
                    Column(verticalArrangement = Arrangement.spacedBy(8.dp)) {
                        FlowRow(
                            horizontalArrangement = Arrangement.spacedBy(6.dp),
                            verticalArrangement = Arrangement.spacedBy(6.dp),
                        ) {
                            val deviceTxt = listOf(parsed.brand, parsed.model)
                                .filter { it.isNotBlank() }
                                .distinctBy { it.lowercase() }
                                .joinToString(" ")
                            if (deviceTxt.isNotBlank()) SmartBadge("📱 $deviceTxt")
                            if (parsed.storage.isNotBlank()) SmartBadge("💾 ${parsed.storage}")
                            if (parsed.ram.isNotBlank()) SmartBadge("⚡ ${parsed.ram}")
                            if (parsed.batteryHealth != null) SmartBadge("🔋 BH ${parsed.batteryHealth}%")
                            if (parsed.condition.isNotBlank()) SmartBadge("✨ ${parsed.condition}")
                            if (parsed.priceOpen) SmartBadge("💶 Po dogovoru")
                            else if (parsed.price.isNotBlank()) SmartBadge("💶 ${parsed.price} ${if (parsed.currency == "eur") "€" else "din"}")
                            if (parsed.location.isNotBlank()) SmartBadge("📍 ${parsed.location}")
                            if (parsed.color.isNotBlank()) SmartBadge("🎨 ${parsed.color}")
                            if (parsed.hasWarranty) SmartBadge("🛡️ Garancija${if (parsed.warrantyMonths.isNotBlank()) " ${parsed.warrantyMonths}m" else ""}")
                        }

                        Button(
                            onClick = onApply,
                            colors = ButtonDefaults.buttonColors(containerColor = KtGreen, contentColor = Color.White),
                            shape = RoundedCornerShape(11.dp),
                            contentPadding = PaddingValues(vertical = 9.dp),
                            modifier = Modifier.fillMaxWidth(),
                        ) {
                            Icon(Icons.Filled.AutoAwesome, contentDescription = null, modifier = Modifier.size(16.dp))
                            Spacer(Modifier.width(6.dp))
                            Text("Popuni celu formu automatski", fontWeight = FontWeight.ExtraBold, fontSize = 13.5.sp)
                        }
                    }
                }
            }
        }
    }
}

@Composable
private fun SmartBadge(text: String) {
    Surface(
        shape = RoundedCornerShape(8.dp),
        color = MaterialTheme.colorScheme.primaryContainer,
    ) {
        Text(
            text = text,
            fontSize = 11.5.sp,
            fontWeight = FontWeight.Bold,
            color = MaterialTheme.colorScheme.onPrimaryContainer,
            modifier = Modifier.padding(horizontal = 8.dp, vertical = 4.dp),
        )
    }
}

// =========================================================================
// REUSABLE KOMPONENTE ZA FORMU (100% DARK & LIGHT MODE READY)
// =========================================================================

@Composable
private fun PhotoPickerCard(
    selectedImages: List<Uri>,
    compact: Boolean,
    rotatingIndex: Int = -1,
    onPickGallery: () -> Unit,
    onLaunchCamera: () -> Unit,
    onRemove: (Int) -> Unit,
    onRotateRight: (Int) -> Unit,
    onInspect: (Int) -> Unit,
    onReorder: (from: Int, to: Int) -> Unit,
) {
    val density = LocalDensity.current
    val itemStepPx = remember(density) { with(density) { 104.dp.toPx() } }
    var draggingIndex by remember { mutableIntStateOf(-1) }
    var dragOffsetX by remember { mutableFloatStateOf(0f) }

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
                modifier = Modifier.fillMaxWidth(),
                horizontalArrangement = Arrangement.SpaceBetween,
                verticalAlignment = Alignment.CenterVertically,
            ) {
                Text("Fotografije (${selectedImages.size}/8)", fontWeight = FontWeight.ExtraBold, fontSize = 14.5.sp)
                Text("Drži i prevuci za naslovnu", fontSize = 11.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
            }

            if (selectedImages.isEmpty() && !compact) {
                Box(
                    modifier = Modifier
                        .fillMaxWidth()
                        .clip(RoundedCornerShape(14.dp))
                        .background(MaterialTheme.colorScheme.primaryContainer.copy(alpha = 0.55f))
                        .border(1.5.dp, MaterialTheme.colorScheme.primary.copy(alpha = 0.35f), RoundedCornerShape(14.dp))
                        .clickable(onClick = onPickGallery)
                        .padding(vertical = 18.dp, horizontal = 14.dp),
                    contentAlignment = Alignment.Center,
                ) {
                    Column(horizontalAlignment = Alignment.CenterHorizontally, verticalArrangement = Arrangement.spacedBy(5.dp)) {
                        Box(modifier = Modifier.size(44.dp).clip(CircleShape).background(KtGreen), contentAlignment = Alignment.Center) {
                            Icon(Icons.Filled.AddAPhoto, contentDescription = null, tint = Color.White, modifier = Modifier.size(21.dp))
                        }
                        Text("Dodaj fotografije uređaja", fontWeight = FontWeight.Bold, fontSize = 14.sp, color = MaterialTheme.colorScheme.onPrimaryContainer)
                        Text("Automatska kompresija · rotacija 360° · do 8 slika", fontSize = 11.5.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                    }
                }
            }

            if (selectedImages.isNotEmpty()) {
                Row(
                    horizontalArrangement = Arrangement.spacedBy(10.dp),
                    modifier = Modifier.horizontalScroll(rememberScrollState(), enabled = draggingIndex == -1),
                ) {
                    selectedImages.forEachIndexed { idx, uri ->
                        val isDragging = draggingIndex == idx
                        Box(
                            modifier = Modifier
                                .size(94.dp)
                                .zIndex(if (isDragging) 2f else 0f)
                                .graphicsLayer {
                                    translationX = if (isDragging) dragOffsetX else 0f
                                    scaleX = if (isDragging) 1.07f else 1f
                                    scaleY = if (isDragging) 1.07f else 1f
                                }
                                .clip(RoundedCornerShape(12.dp))
                                .border(
                                    width = if (isDragging || idx == 0) 2.dp else 1.dp,
                                    color = if (isDragging || idx == 0) MaterialTheme.colorScheme.primary else MaterialTheme.colorScheme.outline,
                                    shape = RoundedCornerShape(12.dp),
                                )
                                .pointerInput(selectedImages.size, idx) {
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
                                            if (dragOffsetX > itemStepPx * 0.55f && draggingIndex < selectedImages.lastIndex) {
                                                val from = draggingIndex
                                                val to = from + 1
                                                onReorder(from, to)
                                                draggingIndex = to
                                                dragOffsetX -= itemStepPx
                                            } else if (dragOffsetX < -itemStepPx * 0.55f && draggingIndex > 0) {
                                                val from = draggingIndex
                                                val to = from - 1
                                                onReorder(from, to)
                                                draggingIndex = to
                                                dragOffsetX += itemStepPx
                                            }
                                        },
                                    )
                                }
                                .clickable { onInspect(idx) },
                        ) {
                            AsyncImage(model = uri, contentDescription = null, contentScale = ContentScale.Crop, modifier = Modifier.fillMaxSize())
                            if (rotatingIndex == idx) {
                                Box(
                                    modifier = Modifier.fillMaxSize().background(Color(0x88000000)),
                                    contentAlignment = Alignment.Center,
                                ) {
                                    CircularProgressIndicator(modifier = Modifier.size(22.dp), strokeWidth = 2.dp, color = Color.White)
                                }
                            }
                            // 1-klik rotacija za +90° (360° u krug)
                            Box(
                                modifier = Modifier
                                    .align(Alignment.TopStart)
                                    .padding(4.dp)
                                    .size(24.dp)
                                    .clip(CircleShape)
                                    .background(Color(0xCC000000))
                                    .clickable { onRotateRight(idx) },
                                contentAlignment = Alignment.Center,
                            ) {
                                Icon(Icons.Filled.RotateRight, contentDescription = "Rotiraj 90°", tint = Color.White, modifier = Modifier.size(14.dp))
                            }
                            Box(
                                modifier = Modifier
                                    .align(Alignment.TopEnd)
                                    .padding(4.dp)
                                    .size(24.dp)
                                    .clip(CircleShape)
                                    .background(Color(0xCC000000))
                                    .clickable { onRemove(idx) },
                                contentAlignment = Alignment.Center,
                            ) {
                                Icon(Icons.Filled.Close, contentDescription = "Ukloni", tint = Color.White, modifier = Modifier.size(13.dp))
                            }
                            if (idx == 0) {
                                Box(
                                    modifier = Modifier.align(Alignment.BottomCenter).fillMaxWidth().background(KtGreen.copy(alpha = 0.92f)).padding(vertical = 2.5.dp),
                                    contentAlignment = Alignment.Center,
                                ) {
                                    Text("NASLOVNA", color = Color.White, fontSize = 9.sp, fontWeight = FontWeight.ExtraBold)
                                }
                            } else {
                                Box(
                                    modifier = Modifier.align(Alignment.BottomStart).padding(4.dp).clip(RoundedCornerShape(6.dp)).background(Color(0x99000000)).padding(horizontal = 5.dp, vertical = 2.dp),
                                ) {
                                    Icon(Icons.Filled.Star, contentDescription = "Naslovna", tint = Color.White, modifier = Modifier.size(11.dp))
                                }
                            }
                        }
                    }
                }
            }

            Row(horizontalArrangement = Arrangement.spacedBy(8.dp), modifier = Modifier.fillMaxWidth()) {
                OutlinedButton(
                    onClick = onPickGallery,
                    shape = RoundedCornerShape(10.dp),
                    border = BorderStroke(1.dp, MaterialTheme.colorScheme.primary.copy(alpha = 0.5f)),
                    colors = ButtonDefaults.outlinedButtonColors(contentColor = MaterialTheme.colorScheme.primary),
                    modifier = Modifier.weight(1f),
                ) {
                    Icon(Icons.Filled.PhotoLibrary, contentDescription = null, modifier = Modifier.size(18.dp))
                    Spacer(Modifier.width(6.dp))
                    Text("Galerija", fontWeight = FontWeight.SemiBold)
                }
                OutlinedButton(
                    onClick = onLaunchCamera,
                    shape = RoundedCornerShape(10.dp),
                    border = BorderStroke(1.dp, MaterialTheme.colorScheme.primary.copy(alpha = 0.5f)),
                    colors = ButtonDefaults.outlinedButtonColors(contentColor = MaterialTheme.colorScheme.primary),
                    modifier = Modifier.weight(1f),
                ) {
                    Icon(Icons.Filled.AddAPhoto, contentDescription = null, modifier = Modifier.size(18.dp))
                    Spacer(Modifier.width(6.dp))
                    Text("Kamera", fontWeight = FontWeight.SemiBold)
                }
            }
        }
    }
}

@Composable
private fun PhotoEditorDialog(
    uri: Uri,
    index: Int,
    total: Int,
    isCover: Boolean,
    isRotating: Boolean,
    onRotate: (Float) -> Unit,
    onSetCover: () -> Unit,
    onRemove: () -> Unit,
    onDismiss: () -> Unit,
) {
    Dialog(
        onDismissRequest = onDismiss,
        properties = DialogProperties(usePlatformDefaultWidth = false),
    ) {
        Surface(
            color = Color(0xFF0A0D10),
            modifier = Modifier.fillMaxSize(),
        ) {
            Column(
                modifier = Modifier
                    .fillMaxSize()
                    .padding(14.dp),
                verticalArrangement = Arrangement.SpaceBetween,
            ) {
                Row(
                    modifier = Modifier.fillMaxWidth(),
                    horizontalArrangement = Arrangement.SpaceBetween,
                    verticalAlignment = Alignment.CenterVertically,
                ) {
                    Text(
                        text = "Fotografija ${index + 1} / $total",
                        color = Color.White,
                        fontWeight = FontWeight.Bold,
                        fontSize = 15.sp,
                    )
                    IconButton(onClick = onDismiss) {
                        Icon(Icons.Filled.Close, contentDescription = "Zatvori", tint = Color.White)
                    }
                }

                Box(
                    modifier = Modifier
                        .weight(1f)
                        .fillMaxWidth()
                        .padding(vertical = 8.dp),
                    contentAlignment = Alignment.Center,
                ) {
                    AsyncImage(
                        model = uri,
                        contentDescription = null,
                        contentScale = ContentScale.Fit,
                        modifier = Modifier.fillMaxSize(),
                    )
                    if (isRotating) {
                        Box(
                            modifier = Modifier
                                .clip(RoundedCornerShape(12.dp))
                                .background(Color(0xBB000000))
                                .padding(16.dp),
                        ) {
                            CircularProgressIndicator(color = KtGreen, strokeWidth = 3.dp)
                        }
                    }
                }

                Column(verticalArrangement = Arrangement.spacedBy(10.dp)) {
                    Row(
                        modifier = Modifier.fillMaxWidth(),
                        horizontalArrangement = Arrangement.spacedBy(8.dp),
                    ) {
                        OutlinedButton(
                            onClick = { onRotate(-90f) },
                            enabled = !isRotating,
                            border = BorderStroke(1.dp, Color(0x44FFFFFF)),
                            colors = ButtonDefaults.outlinedButtonColors(contentColor = Color.White),
                            modifier = Modifier.weight(1f),
                        ) {
                            Icon(Icons.Filled.RotateLeft, contentDescription = null, modifier = Modifier.size(18.dp))
                            Spacer(Modifier.width(4.dp))
                            Text("-90°", fontWeight = FontWeight.Bold)
                        }
                        OutlinedButton(
                            onClick = { onRotate(90f) },
                            enabled = !isRotating,
                            border = BorderStroke(1.dp, Color(0x44FFFFFF)),
                            colors = ButtonDefaults.outlinedButtonColors(contentColor = Color.White),
                            modifier = Modifier.weight(1f),
                        ) {
                            Icon(Icons.Filled.RotateRight, contentDescription = null, modifier = Modifier.size(18.dp))
                            Spacer(Modifier.width(4.dp))
                            Text("+90°", fontWeight = FontWeight.Bold)
                        }
                        OutlinedButton(
                            onClick = { onRotate(180f) },
                            enabled = !isRotating,
                            border = BorderStroke(1.dp, Color(0x44FFFFFF)),
                            colors = ButtonDefaults.outlinedButtonColors(contentColor = Color.White),
                            modifier = Modifier.weight(1f),
                        ) {
                            Icon(Icons.Filled.Refresh, contentDescription = null, modifier = Modifier.size(18.dp))
                            Spacer(Modifier.width(4.dp))
                            Text("180°", fontWeight = FontWeight.Bold)
                        }
                    }

                    Row(
                        modifier = Modifier.fillMaxWidth(),
                        horizontalArrangement = Arrangement.spacedBy(8.dp),
                    ) {
                        if (!isCover) {
                            OutlinedButton(
                                onClick = onSetCover,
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
                            onClick = onRemove,
                            border = BorderStroke(1.dp, Color(0xFFEF4444)),
                            colors = ButtonDefaults.outlinedButtonColors(contentColor = Color(0xFFFCA5A5)),
                            modifier = Modifier.weight(1f),
                        ) {
                            Icon(Icons.Filled.Delete, contentDescription = null, modifier = Modifier.size(17.dp))
                            Spacer(Modifier.width(4.dp))
                            Text("Ukloni", fontWeight = FontWeight.Bold)
                        }
                        Button(
                            onClick = onDismiss,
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
        modifier = Modifier.fillMaxWidth(),
    ) {
        Column(modifier = Modifier.padding(14.dp), verticalArrangement = Arrangement.spacedBy(11.dp)) {
            Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                Box(
                    modifier = Modifier
                        .size(28.dp)
                        .clip(CircleShape)
                        .background(if (completed) KtGreen else MaterialTheme.colorScheme.primaryContainer),
                    contentAlignment = Alignment.Center,
                ) {
                    if (completed) {
                        Icon(Icons.Filled.Check, contentDescription = null, tint = Color.White, modifier = Modifier.size(16.dp))
                    } else {
                        Text(stepNumber.toString(), color = MaterialTheme.colorScheme.onPrimaryContainer, fontWeight = FontWeight.ExtraBold, fontSize = 13.sp)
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
        selected -> MaterialTheme.colorScheme.primaryContainer
        !enabled -> MaterialTheme.colorScheme.surfaceVariant.copy(alpha = 0.5f)
        else -> MaterialTheme.colorScheme.surface
    }
    Surface(
        shape = RoundedCornerShape(14.dp),
        color = bg,
        border = BorderStroke(if (selected) 2.dp else 1.dp, if (selected) MaterialTheme.colorScheme.primary else MaterialTheme.colorScheme.outline),
        modifier = modifier.clickable(onClick = onClick),
    ) {
        Column(
            modifier = Modifier.padding(horizontal = 8.dp, vertical = 12.dp),
            horizontalAlignment = Alignment.CenterHorizontally,
            verticalArrangement = Arrangement.spacedBy(5.dp),
        ) {
            Box(
                modifier = Modifier.size(34.dp).clip(CircleShape).background(if (selected) KtGreen else MaterialTheme.colorScheme.surfaceVariant),
                contentAlignment = Alignment.Center,
            ) {
                Icon(icon, contentDescription = null, tint = if (selected) Color.White else MaterialTheme.colorScheme.onSurfaceVariant, modifier = Modifier.size(18.dp))
            }
            Text(title, fontWeight = FontWeight.Bold, fontSize = 13.sp, color = if (selected) MaterialTheme.colorScheme.onPrimaryContainer else MaterialTheme.colorScheme.onSurface, maxLines = 1, overflow = TextOverflow.Ellipsis)
            Text(subtitle, fontSize = 10.sp, color = MaterialTheme.colorScheme.onSurfaceVariant, maxLines = 1, overflow = TextOverflow.Ellipsis)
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
                modifier = Modifier.weight(1f).clickable { onSelect(key) },
            ) {
                Box(modifier = Modifier.padding(vertical = 8.dp), contentAlignment = Alignment.Center) {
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
            modifier = Modifier.padding(horizontal = if (compact) 11.dp else 13.dp, vertical = if (compact) 7.dp else 9.dp),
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
        color = MaterialTheme.colorScheme.primaryContainer,
        border = BorderStroke(1.5.dp, MaterialTheme.colorScheme.primary),
        modifier = Modifier.fillMaxWidth(),
    ) {
        Row(
            modifier = Modifier.padding(horizontal = 12.dp, vertical = 10.dp),
            verticalAlignment = Alignment.CenterVertically,
            horizontalArrangement = Arrangement.SpaceBetween,
        ) {
            Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(10.dp), modifier = Modifier.weight(1f)) {
                Icon(Icons.Filled.CheckCircle, contentDescription = null, tint = MaterialTheme.colorScheme.primary, modifier = Modifier.size(22.dp))
                Column {
                    Text(model.label, fontWeight = FontWeight.ExtraBold, fontSize = 15.sp, color = MaterialTheme.colorScheme.onPrimaryContainer, maxLines = 1, overflow = TextOverflow.Ellipsis)
                    val meta = buildList {
                        if (model.brand.isNotBlank()) add(model.brand)
                        if (model.ram.isNotBlank()) add("${model.ram} RAM")
                        if (model.variants.isNotEmpty()) add(model.variants.joinToString(" / ") { it.storage })
                    }.joinToString(" · ")
                    if (meta.isNotBlank()) {
                        Text(meta, fontSize = 11.sp, color = MaterialTheme.colorScheme.onPrimaryContainer.copy(alpha = 0.8f), maxLines = 1, overflow = TextOverflow.Ellipsis)
                    }
                }
            }
            TextButton(onClick = onChange) {
                Text("Promeni", fontWeight = FontWeight.Bold, color = MaterialTheme.colorScheme.onPrimaryContainer, fontSize = 12.sp)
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
        border = BorderStroke(1.dp, MaterialTheme.colorScheme.primary.copy(alpha = 0.45f)),
        elevation = CardDefaults.cardElevation(defaultElevation = 4.dp),
        modifier = Modifier.fillMaxWidth(),
    ) {
        Column {
            suggestions.forEachIndexed { idx, item ->
                Row(
                    modifier = Modifier.fillMaxWidth().clickable { onSelect(item) }.padding(horizontal = 12.dp, vertical = 10.dp),
                    verticalAlignment = Alignment.CenterVertically,
                    horizontalArrangement = Arrangement.spacedBy(10.dp),
                ) {
                    Box(modifier = Modifier.size(30.dp).clip(CircleShape).background(MaterialTheme.colorScheme.primaryContainer), contentAlignment = Alignment.Center) {
                        Icon(Icons.Filled.Smartphone, contentDescription = null, tint = MaterialTheme.colorScheme.primary, modifier = Modifier.size(16.dp))
                    }
                    Column(modifier = Modifier.weight(1f)) {
                        Text(item.label, fontWeight = FontWeight.SemiBold, fontSize = 14.sp, maxLines = 1, overflow = TextOverflow.Ellipsis)
                        val sub = buildList {
                            if (item.brand.isNotBlank()) add(item.brand)
                            if (item.variants.isNotEmpty()) add(item.variants.take(4).joinToString(" · ") { it.storage })
                        }.joinToString(" • ")
                        if (sub.isNotBlank()) {
                            Text(sub, fontSize = 11.sp, color = MaterialTheme.colorScheme.onSurfaceVariant, maxLines = 1, overflow = TextOverflow.Ellipsis)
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
                            .background(if (item.id.isNotBlank()) MaterialTheme.colorScheme.primaryContainer else MaterialTheme.colorScheme.surfaceVariant)
                            .padding(horizontal = 6.dp, vertical = 2.dp),
                    ) {
                        Text(badgeText, fontSize = 10.sp, fontWeight = FontWeight.SemiBold, color = if (item.id.isNotBlank()) MaterialTheme.colorScheme.onPrimaryContainer else MaterialTheme.colorScheme.onSurfaceVariant)
                    }
                }
                if (idx < suggestions.lastIndex) HorizontalDivider(color = MaterialTheme.colorScheme.outline.copy(alpha = 0.5f))
            }
            Row(
                modifier = Modifier.fillMaxWidth().background(MaterialTheme.colorScheme.surfaceVariant.copy(alpha = 0.5f)).clickable(onClick = onDismiss).padding(vertical = 6.dp),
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
        border = BorderStroke(1.dp, MaterialTheme.colorScheme.primary.copy(alpha = 0.45f)),
        elevation = CardDefaults.cardElevation(defaultElevation = 3.dp),
        modifier = Modifier.fillMaxWidth(),
    ) {
        Column {
            items.forEachIndexed { idx, value ->
                Row(
                    modifier = Modifier.fillMaxWidth().clickable { onSelect(value) }.padding(horizontal = 12.dp, vertical = 10.dp),
                    verticalAlignment = Alignment.CenterVertically,
                    horizontalArrangement = Arrangement.spacedBy(8.dp),
                ) {
                    Icon(icon, contentDescription = null, tint = MaterialTheme.colorScheme.primary, modifier = Modifier.size(16.dp))
                    Text(value, fontSize = 14.sp, fontWeight = FontWeight.Medium)
                }
                if (idx < items.lastIndex) HorizontalDivider(color = MaterialTheme.colorScheme.outline.copy(alpha = 0.5f))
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
        pctInt >= 85 -> MaterialTheme.colorScheme.primary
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
        Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
            Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(6.dp)) {
                Icon(Icons.Filled.BatteryChargingFull, contentDescription = null, tint = bhColor, modifier = Modifier.size(18.dp))
                Text("Zdravlje baterije (BH)", fontSize = 13.sp, fontWeight = FontWeight.Bold)
            }
            Box(modifier = Modifier.clip(RoundedCornerShape(8.dp)).background(bhColor.copy(alpha = 0.14f)).padding(horizontal = 10.dp, vertical = 4.dp)) {
                Text(if (batteryUnknown) "Nepoznato" else "$pctInt%", fontSize = 13.sp, fontWeight = FontWeight.ExtraBold, color = bhColor)
            }
        }
        FlowRow(horizontalArrangement = Arrangement.spacedBy(6.dp), verticalArrangement = Arrangement.spacedBy(6.dp)) {
            KtChoiceChip("Ne znam", batteryUnknown, compact = true) { onSetUnknown(true) }
            listOf(100, 95, 90, 85, 80).forEach { preset ->
                KtChoiceChip("$preset%", !batteryUnknown && pctInt == preset, compact = true) { onChangePct(preset.toFloat()) }
            }
        }
        AnimatedVisibility(visible = !batteryUnknown) {
            Slider(
                value = batteryPct,
                onValueChange = onChangePct,
                valueRange = 50f..100f,
                steps = 49,
                colors = SliderDefaults.colors(thumbColor = bhColor, activeTrackColor = bhColor),
            )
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
            .background(MaterialTheme.colorScheme.primaryContainer.copy(alpha = 0.55f))
            .border(1.dp, MaterialTheme.colorScheme.primary.copy(alpha = 0.35f), RoundedCornerShape(12.dp))
            .padding(11.dp),
        verticalArrangement = Arrangement.spacedBy(8.dp),
    ) {
        Row(modifier = Modifier.fillMaxWidth(), verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.SpaceBetween) {
            Column(modifier = Modifier.weight(1f)) {
                Text("NASLOV OGLASA", fontSize = 10.sp, fontWeight = FontWeight.Bold, letterSpacing = 0.6.sp, color = MaterialTheme.colorScheme.onPrimaryContainer)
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
                Icon(Icons.Filled.Edit, contentDescription = "Izmeni naslov", tint = MaterialTheme.colorScheme.onPrimaryContainer, modifier = Modifier.size(18.dp))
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
                        Icon(Icons.Filled.Refresh, contentDescription = null, modifier = Modifier.size(14.dp), tint = MaterialTheme.colorScheme.primary)
                        Spacer(Modifier.width(4.dp))
                        Text("Vrati automatski predlog", fontSize = 12.sp, color = MaterialTheme.colorScheme.primary, fontWeight = FontWeight.SemiBold)
                    }
                }
            }
        }
    }
}

@Composable
private fun FieldLabel(text: String) {
    Text(text = text, fontSize = 13.sp, fontWeight = FontWeight.Bold, color = MaterialTheme.colorScheme.onSurface)
}

@Composable
private fun ktFieldColors() = OutlinedTextFieldDefaults.colors(
    focusedBorderColor = MaterialTheme.colorScheme.primary,
    unfocusedBorderColor = MaterialTheme.colorScheme.outline,
    focusedLabelColor = MaterialTheme.colorScheme.primary,
    cursorColor = MaterialTheme.colorScheme.primary,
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
