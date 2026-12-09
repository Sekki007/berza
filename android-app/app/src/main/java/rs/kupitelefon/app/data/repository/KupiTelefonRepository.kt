package rs.kupitelefon.app.data.repository

import android.content.Context
import android.net.Uri
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.serialization.json.Json
import kotlinx.serialization.json.jsonObject
import kotlinx.serialization.json.jsonPrimitive
import okhttp3.MediaType.Companion.toMediaType
import okhttp3.RequestBody
import okhttp3.RequestBody.Companion.toRequestBody
import retrofit2.HttpException
import rs.kupitelefon.app.data.model.AdCard
import rs.kupitelefon.app.data.model.AdDetail
import rs.kupitelefon.app.data.model.AdsPageResponse
import rs.kupitelefon.app.data.model.AppNotification
import rs.kupitelefon.app.data.model.AuthUser
import rs.kupitelefon.app.data.model.ChatMessage
import rs.kupitelefon.app.data.model.CreateAdBootstrapResponse
import rs.kupitelefon.app.data.model.CreateAdResponse
import rs.kupitelefon.app.data.model.FeedFilters
import rs.kupitelefon.app.data.model.ImeiCheckResponse
import rs.kupitelefon.app.data.model.MessageThread
import rs.kupitelefon.app.data.model.MyAdsResponse
import rs.kupitelefon.app.data.model.ProfileResponse
import rs.kupitelefon.app.data.model.RegisterResponse
import rs.kupitelefon.app.data.model.SearchSuggestion
import rs.kupitelefon.app.data.model.ShopResponse
import rs.kupitelefon.app.data.model.SupportThreadResponse
import rs.kupitelefon.app.data.model.ThreadMessagesResponse
import rs.kupitelefon.app.data.model.WalletResponse
import rs.kupitelefon.app.data.network.ApiClient
import rs.kupitelefon.app.data.network.ImageCompressor
import java.io.IOException

class KupiTelefonRepository(
    private val context: Context,
    private val client: ApiClient,
) {
    private val api = client.api
    private val json: Json = client.json

    @Volatile
    private var csrfToken: String = ""

    private val _currentUser = MutableStateFlow<AuthUser?>(null)
    val currentUser: StateFlow<AuthUser?> = _currentUser.asStateFlow()

    private val _favoriteIds = MutableStateFlow<Set<Int>>(emptySet())
    val favoriteIds: StateFlow<Set<Int>> = _favoriteIds.asStateFlow()

    private val _unreadMessages = MutableStateFlow(0)
    val unreadMessages: StateFlow<Int> = _unreadMessages.asStateFlow()

    private val _unreadNotifications = MutableStateFlow(0)
    val unreadNotifications: StateFlow<Int> = _unreadNotifications.asStateFlow()

    private fun updateCsrf(token: String?) {
        if (!token.isNullOrBlank()) {
            csrfToken = token
        }
    }

    private suspend fun ensureCsrf(): String {
        if (csrfToken.isBlank()) {
            runCatching {
                val res = api.getAuthStatus()
                updateCsrf(res.csrf)
                _currentUser.value = if (res.loggedIn) res.user else null
            }
        }
        return csrfToken
    }

    fun parseError(t: Throwable): String {
        return when (t) {
            is HttpException -> {
                val raw = runCatching { t.response()?.errorBody()?.string() }.getOrNull().orEmpty()
                val parsed = runCatching {
                    val obj = json.parseToJsonElement(raw).jsonObject
                    obj["message"]?.jsonPrimitive?.content
                        ?: obj["error"]?.jsonPrimitive?.content
                }.getOrNull()
                when (parsed) {
                    "invalid_credentials" -> "Pogrešno korisničko ime, telefon ili lozinka."
                    "missing_credentials" -> "Unesi korisničko ime i lozinku."
                    "auth_required", "login_required" -> "Potrebna je prijava na nalog."
                    "not_found" -> "Traženi sadržaj nije pronađen."
                    "csrf" -> "Sesija je osvežena — pokušaj ponovo."
                    null, "" -> "Greška sa servera (${t.code()}). Pokušaj ponovo."
                    else -> parsed
                }
            }
            is IOException -> "Nema internet konekcije ili server ne odgovara."
            else -> t.message ?: "Došlo je do neočekivane greške."
        }
    }

    suspend fun bootstrapSession(): Result<AuthUser?> = runCatching {
        val auth = api.getAuthStatus()
        updateCsrf(auth.csrf)
        _currentUser.value = if (auth.loggedIn) auth.user else null
        runCatching {
            val favs = api.getFavorites()
            updateCsrf(favs.csrf)
            _favoriteIds.value = favs.ids.toSet()
        }
        if (auth.loggedIn) {
            refreshUnreadCounts()
        } else {
            _unreadMessages.value = 0
            _unreadNotifications.value = 0
        }
        _currentUser.value
    }

    suspend fun refreshUnreadCounts() {
        if (_currentUser.value == null) return
        runCatching {
            val res = api.getUnreadCounts()
            if (res.ok) {
                _unreadMessages.value = res.unread
                _unreadNotifications.value = res.unreadNotifications
            }
        }
    }

    suspend fun getAds(filters: FeedFilters, page: Int): Result<AdsPageResponse> = runCatching {
        val (typeParam, equipGroup) = when (filters.category) {
            "telefon" -> "telefon" to null
            "delovi" -> "delovi" to "parts"
            "oprema" -> "delovi" to "oprema"
            "servis" -> "servis" to null
            else -> null to null
        }
        val res = api.getAds(
            page = page,
            perPage = 24,
            query = filters.query.ifBlank { null },
            type = typeParam,
            equipmentGroup = equipGroup,
            listingType = filters.listingType.ifBlank { null },
            brand = filters.brand.ifBlank { null },
            location = filters.location.ifBlank { null },
            condition = filters.condition.ifBlank { null },
            minPrice = filters.minPrice.ifBlank { null },
            maxPrice = filters.maxPrice.ifBlank { null },
            minBattery = filters.minBattery.ifBlank { null },
            sort = filters.sort,
        )
        updateCsrf(res.csrf)
        val serverFavs = res.items.filter { it.favorite }.map { it.id }.toSet()
        if (serverFavs.isNotEmpty()) {
            _favoriteIds.value = _favoriteIds.value + serverFavs
        }
        res
    }

    suspend fun getAdDetail(id: Int): Result<AdDetail> = runCatching {
        val res = api.getAdDetail(id)
        updateCsrf(res.csrf)
        res.ad ?: throw IllegalStateException("Oglas nije pronađen.")
    }

    suspend fun getShop(
        slug: String?,
        sellerId: Int?,
        type: String = "",
        query: String = "",
        brand: String = "",
        cat: String = "",
        sort: String = "newest",
        page: Int = 1,
    ): Result<ShopResponse> = runCatching {
        val res = api.getShop(
            slug = slug?.ifBlank { null },
            sellerId = sellerId?.takeIf { it > 0 },
            type = type.ifBlank { null },
            query = query.ifBlank { null },
            brand = brand.ifBlank { null },
            cat = cat.ifBlank { null },
            sort = sort.ifBlank { null },
            page = page,
        )
        updateCsrf(res.csrf)
        res
    }

    suspend fun getSearchSuggestions(query: String): List<SearchSuggestion> {
        if (query.trim().length < 2) return emptyList()
        return runCatching { api.getSearchSuggestions(query.trim()).suggestions }.getOrDefault(emptyList())
    }

    suspend fun getFavorites(): Result<List<AdCard>> = runCatching {
        val res = api.getFavorites()
        updateCsrf(res.csrf)
        _favoriteIds.value = res.ids.toSet()
        res.items
    }

    suspend fun toggleFavorite(adId: Int): Result<Boolean> = runCatching {
        val token = ensureCsrf()
        val res = try {
            api.toggleFavorite(csrfHeader = token, csrf = token, adId = adId)
        } catch (e: HttpException) {
            if (e.code() == 403) {
                csrfToken = ""
                val fresh = ensureCsrf()
                api.toggleFavorite(csrfHeader = fresh, csrf = fresh, adId = adId)
            } else throw e
        }
        updateCsrf(res.csrf)
        _favoriteIds.value = res.ids.toSet()
        res.favorited
    }

    suspend fun login(identifier: String, password: String): Result<AuthUser> = runCatching {
        val token = ensureCsrf()
        val res = try {
            api.login(csrfHeader = token, csrf = token, username = identifier.trim(), password = password)
        } catch (e: HttpException) {
            if (e.code() == 403) {
                csrfToken = ""
                val fresh = ensureCsrf()
                api.login(csrfHeader = fresh, csrf = fresh, username = identifier.trim(), password = password)
            } else throw e
        }
        updateCsrf(res.csrf)
        if (!res.ok || !res.loggedIn || res.user == null) {
            throw IllegalStateException(res.message ?: "Prijava nije uspela.")
        }
        _currentUser.value = res.user
        refreshUnreadCounts()
        res.user
    }

    suspend fun logout(): Result<Unit> = runCatching {
        val token = ensureCsrf()
        runCatching { api.unregisterPushToken(csrfHeader = token, csrf = token) }
        val res = api.logout(csrfHeader = token, csrf = token)
        updateCsrf(res.csrf)
        _currentUser.value = null
        _unreadMessages.value = 0
        _unreadNotifications.value = 0
        client.cookieJar.clear()
        csrfToken = ""
    }

    suspend fun updateProfile(
        fullName: String,
        shopName: String,
        location: String,
        phone: String,
        shopBio: String,
    ): Result<AuthUser> = runCatching {
        val token = ensureCsrf()
        val res = api.updateProfile(
            csrfHeader = token,
            csrf = token,
            fullName = fullName.trim(),
            shopName = shopName.trim(),
            location = location.trim(),
            phone = phone.trim(),
            shopBio = shopBio.trim(),
        )
        updateCsrf(res.csrf)
        if (!res.ok || res.user == null) {
            throw IllegalStateException(res.message ?: "Čuvanje profila nije uspelo (ažuriraj server sa git pull).")
        }
        _currentUser.value = res.user
        res.user
    }

    suspend fun register(
        fullName: String,
        username: String,
        phone: String,
        email: String,
        password: String,
    ): Result<RegisterResponse> = runCatching {
        val token = ensureCsrf()
        val res = api.register(
            csrfHeader = token,
            csrf = token,
            fullName = fullName.trim(),
            username = username.trim(),
            phone = phone.trim(),
            email = email.trim(),
            password = password,
        )
        updateCsrf(res.csrf)
        if (res.loggedIn) {
            bootstrapSession()
        }
        res
    }

    suspend fun verifyRegistrationCode(userId: Int, code: String): Result<RegisterResponse> = runCatching {
        val token = ensureCsrf()
        val res = api.verifyRegistrationCode(
            csrfHeader = token,
            csrf = token,
            userId = userId,
            code = code.trim(),
        )
        updateCsrf(res.csrf)
        if (res.loggedIn || res.ok) {
            bootstrapSession()
        }
        res
    }

    suspend fun resendRegistrationCode(userId: Int): Result<RegisterResponse> = runCatching {
        val token = ensureCsrf()
        val res = api.resendRegistrationCode(csrfHeader = token, csrf = token, userId = userId)
        updateCsrf(res.csrf)
        res
    }

    suspend fun getMessageThreads(): Result<List<MessageThread>> = runCatching {
        val res = api.getMessageThreads()
        _unreadMessages.value = res.unread
        _unreadNotifications.value = res.unreadNotifications
        res.threads
    }

    suspend fun getThreadMessages(adId: Int, withUserId: Int, afterId: Int = 0): Result<ThreadMessagesResponse> =
        runCatching {
            val res = api.getThreadMessages(adId = adId, withUserId = withUserId, afterId = afterId)
            _unreadMessages.value = res.unread
            _unreadNotifications.value = res.unreadNotifications
            res
        }

    suspend fun sendMessage(adId: Int, toUserId: Int, body: String): Result<ChatMessage> = runCatching {
        val token = ensureCsrf()
        val res = api.sendMessage(
            csrfHeader = token,
            csrf = token,
            adId = adId,
            toUserId = toUserId,
            message = body.trim(),
        )
        _unreadMessages.value = res.unread
        res.message ?: throw IllegalStateException("Poruka nije poslata.")
    }

    suspend fun deleteThread(adId: Int, partnerId: Int): Result<Unit> = runCatching {
        val token = ensureCsrf()
        val apiAttempt = runCatching {
            api.deleteThread(
                csrfHeader = token,
                csrf = token,
                adId = adId,
                partnerId = partnerId,
            )
        }
        val res = apiAttempt.getOrNull()
        if (res != null && res.ok) {
            _unreadMessages.value = res.unread
            _unreadNotifications.value = res.unreadNotifications
            return@runCatching
        }
        // Fallback na postojeći /poruke.php POST ako server još nije povukao novi api/messages.php
        val fallback = api.deleteThreadWebFallback(
            csrfHeader = token,
            csrf = token,
            adId = adId,
            withUserId = partnerId,
        )
        if (!fallback.isSuccessful) {
            throw IllegalStateException("Brisanje razgovora nije uspelo.")
        }
        refreshUnreadCounts()
    }

    suspend fun deleteMessage(messageId: Int): Result<Unit> = runCatching {
        val token = ensureCsrf()
        val res = api.deleteMessage(
            csrfHeader = token,
            csrf = token,
            messageId = messageId,
        )
        if (!res.ok) {
            throw IllegalStateException("Brisanje pojedinačne poruke zahteva ažuriranje servera (git pull).")
        }
        _unreadMessages.value = res.unread
        _unreadNotifications.value = res.unreadNotifications
    }

    suspend fun getMyAds(filter: String = "all"): Result<MyAdsResponse> = runCatching {
        val res = api.getMyAds(filter)
        updateCsrf(res.csrf)
        res
    }

    suspend fun toggleAdSold(adId: Int): Result<Boolean> = runCatching {
        val token = ensureCsrf()
        val res = api.toggleAdSold(csrfHeader = token, csrf = token, adId = adId)
        updateCsrf(res.csrf)
        res.sold
    }

    suspend fun toggleAdActive(adId: Int): Result<Boolean> = runCatching {
        val token = ensureCsrf()
        val res = api.toggleAdActive(csrfHeader = token, csrf = token, adId = adId)
        updateCsrf(res.csrf)
        if (!res.ok) throw IllegalStateException(res.message ?: "Promena statusa nije uspela (ažuriraj server sa git pull).")
        res.active
    }

    suspend fun quickEditAd(
        adId: Int,
        title: String,
        price: String,
        priceOpen: Boolean,
        currency: String,
        conditionState: String,
        description: String,
    ): Result<String> = runCatching {
        val token = ensureCsrf()
        val res = api.quickEditAd(
            csrfHeader = token,
            csrf = token,
            adId = adId,
            title = title.trim(),
            price = if (priceOpen) "" else price.trim(),
            priceType = if (priceOpen) "negotiable" else "fixed",
            currency = currency.lowercase(),
            conditionState = conditionState.trim(),
            description = description.trim(),
        )
        updateCsrf(res.csrf)
        if (!res.ok) throw IllegalStateException(res.message ?: "Izmena oglasa nije uspela.")
        res.message ?: "Oglas je uspešno izmenjen!"
    }

    data class EditablePhoto(
        val existingPath: String? = null,
        val existingUrl: String? = null,
        val localUri: Uri? = null,
    )

    suspend fun fullEditAd(
        adId: Int,
        title: String,
        price: String,
        priceOpen: Boolean,
        currency: String,
        conditionState: String,
        storage: String,
        batteryHealth: String,
        location: String,
        contactPhone: String,
        description: String,
        photos: List<EditablePhoto>,
    ): Result<String> = runCatching {
        val token = ensureCsrf()
        val textPlain = "text/plain".toMediaType()
        fun part(v: String): RequestBody = v.toRequestBody(textPlain)

        val newParts = mutableListOf<okhttp3.MultipartBody.Part>()
        val orderArray = org.json.JSONArray()

        photos.take(8).forEach { p ->
            when {
                p.localUri != null -> {
                    val compressed = ImageCompressor.toMultipartPart(context, p.localUri, newParts.size)
                    if (compressed != null) {
                        val idx = newParts.size
                        newParts.add(compressed)
                        orderArray.put(org.json.JSONObject().apply {
                            put("kind", "new")
                            put("index", idx)
                        })
                    }
                }
                !p.existingPath.isNullOrBlank() -> {
                    orderArray.put(org.json.JSONObject().apply {
                        put("kind", "existing")
                        put("path", p.existingPath)
                    })
                }
            }
        }

        val fields = linkedMapOf<String, RequestBody>(
            "_csrf" to part(token),
            "action" to part("full_edit"),
            "ad_id" to part(adId.toString()),
            "title" to part(title.trim()),
            "price" to part(if (priceOpen) "" else price.trim()),
            "price_type" to part(if (priceOpen) "negotiable" else "fixed"),
            "currency" to part(currency.lowercase()),
            "condition_state" to part(conditionState.trim()),
            "storage" to part(storage.trim()),
            "battery_health" to part(batteryHealth.filter(Char::isDigit)),
            "location" to part(location.trim()),
            "contact_phone" to part(contactPhone.trim()),
            "description" to part(description.trim()),
            "images_order_json" to part(orderArray.toString()),
        )

        val res = api.fullEditAd(csrfHeader = token, fields = fields, images = newParts)
        updateCsrf(res.csrf)
        if (!res.ok) throw IllegalStateException(res.message ?: "Izmena oglasa nije uspela.")
        res.message ?: "Oglas je uspešno izmenjen!"
    }

    suspend fun renewAd(adId: Int): Result<String> = runCatching {
        val token = ensureCsrf()
        val res = api.renewAd(csrfHeader = token, csrf = token, adId = adId)
        updateCsrf(res.csrf)
        if (!res.ok) throw IllegalStateException(res.message ?: "Obnova nije uspela.")
        res.message ?: "Oglas je obnovljen!"
    }

    suspend fun deleteMyAd(adId: Int): Result<Unit> = runCatching {
        val token = ensureCsrf()
        val res = api.deleteMyAd(csrfHeader = token, csrf = token, adId = adId)
        updateCsrf(res.csrf)
        if (!res.ok) throw IllegalStateException(res.message ?: "Brisanje oglasa nije uspelo.")
    }

    suspend fun getSavedSearches(): Result<List<rs.kupitelefon.app.data.model.SavedSearchItem>> = runCatching {
        val res = api.getSavedSearches()
        updateCsrf(res.csrf)
        res.items
    }

    suspend fun createSavedSearch(filters: FeedFilters, name: String = ""): Result<String> = runCatching {
        val token = ensureCsrf()
        val res = api.createSavedSearch(
            csrfHeader = token,
            csrf = token,
            name = name.trim(),
            query = filters.query.trim(),
            type = filters.category,
            listingType = filters.listingType,
            brand = filters.brand,
            location = filters.location,
            condition = filters.condition,
            minPrice = filters.minPrice,
            maxPrice = filters.maxPrice,
            minBattery = filters.minBattery,
        )
        updateCsrf(res.csrf)
        if (!res.ok) throw IllegalStateException(res.message ?: "Čuvanje pretrage nije uspelo.")
        res.message ?: "Pretraga je sačuvana!"
    }

    suspend fun toggleSavedSearchAlert(id: Int, enabled: Boolean): Result<Boolean> = runCatching {
        val token = ensureCsrf()
        val res = api.toggleSavedSearchAlert(
            csrfHeader = token,
            csrf = token,
            id = id,
            alertEnabled = if (enabled) "1" else "0",
        )
        updateCsrf(res.csrf)
        res.alertEnabled
    }

    suspend fun deleteSavedSearch(id: Int): Result<Unit> = runCatching {
        val token = ensureCsrf()
        val res = api.deleteSavedSearch(csrfHeader = token, csrf = token, id = id)
        updateCsrf(res.csrf)
        if (!res.ok) throw IllegalStateException("Brisanje nije uspelo.")
    }

    suspend fun getPriceEstimateBootstrap(): Result<rs.kupitelefon.app.data.model.PriceEstimateBootstrapResponse> = runCatching {
        api.getPriceEstimateBootstrap()
    }

    suspend fun calculatePriceEstimate(
        modelId: String,
        storage: String,
        condition: String,
        battery: String,
        adjustments: List<String>,
    ): Result<rs.kupitelefon.app.data.model.PriceEstimateResultResponse> = runCatching {
        api.calculatePriceEstimate(
            modelId = modelId,
            storage = storage.ifBlank { null },
            condition = condition,
            battery = battery,
            adj = adjustments.takeIf { it.isNotEmpty() }?.joinToString(","),
        )
    }

    suspend fun getNotifications(): Result<List<AppNotification>> = runCatching {
        val res = api.getNotifications()
        updateCsrf(res.csrf)
        _unreadNotifications.value = res.unread
        res.items
    }

    suspend fun getNotificationsPage(): Result<rs.kupitelefon.app.data.model.NotificationsResponse> = runCatching {
        val res = api.getNotifications()
        updateCsrf(res.csrf)
        _unreadNotifications.value = res.unread
        res
    }

    suspend fun saveNotificationPrefs(
        newAdAlertsEnabled: Boolean,
        priceDropAlertsEnabled: Boolean,
        alertBrands: List<String>,
        alertCity: String,
    ): Result<rs.kupitelefon.app.data.model.NotificationsResponse> = runCatching {
        val token = ensureCsrf()
        val res = api.saveNotificationPrefs(
            csrfHeader = token,
            csrf = token,
            newAdAlertsEnabled = if (newAdAlertsEnabled) "1" else "0",
            priceDropAlertsEnabled = if (priceDropAlertsEnabled) "1" else "0",
            alertBrands = alertBrands.joinToString(","),
            alertCity = alertCity.trim(),
        )
        updateCsrf(res.csrf)
        if (!res.ok) throw IllegalStateException(res.message ?: "Čuvanje podešavanja nije uspelo.")
        res
    }

    suspend fun markAllNotificationsRead(): Result<Unit> = runCatching {
        val token = ensureCsrf()
        val res = api.markAllNotificationsRead(csrfHeader = token, csrf = token)
        updateCsrf(res.csrf)
        _unreadNotifications.value = res.unread
    }

    suspend fun getCreateAdBootstrap(): Result<CreateAdBootstrapResponse> = runCatching {
        val res = api.getCreateAdBootstrap()
        updateCsrf(res.csrf)
        res
    }

    suspend fun createAd(
        submitToken: String,
        adType: String,
        listingType: String,
        title: String,
        brand: String,
        model: String,
        storage: String,
        conditionState: String,
        batteryHealth: Int?,
        price: String,
        priceOpen: Boolean,
        currency: String = "eur",
        location: String,
        contactPhone: String,
        description: String,
        imageUris: List<Uri>,
        phoneModelId: String = "",
        phoneVariantId: String = "",
        deviceType: String = "phone",
        ram: String = "",
        color: String = "",
        simStatus: String = "",
        hasWarranty: Boolean = false,
        warrantyMonths: String = "",
        accessories: List<String> = emptyList(),
        tradeFor: String = "",
        partsKind: String = "",
        partsBucket: String = "",
        categoryGroup: String = "",
        equipmentType: String = "",
        compatibleModels: String = "",
        originality: String = "",
        partQuality: String = "",
        partFrame: String = "",
        partColor: String = "",
        partSku: String = "",
        partStock: String = "",
        partTested: Boolean = false,
        partInstall: Boolean = false,
        partInstallPrice: String = "",
        partBatteryHealth: String = "",
        partAdhesive: Boolean = false,
        partGlassType: String = "",
        partBoardStorage: String = "",
        partBoardLock: String = "",
        partFaceId: Boolean = false,
        serviceTypes: List<String> = emptyList(),
        supportedBrands: List<String> = emptyList(),
        serviceExtras: List<String> = emptyList(),
        hasWorkWarranty: Boolean = false,
        workWarrantyMonths: String = "",
        shopCategoryId: String = "",
    ): Result<CreateAdResponse> = runCatching {
        val token = ensureCsrf()
        fun part(v: String): RequestBody = v.toRequestBody("text/plain".toMediaType())

        val fields = LinkedHashMap<String, RequestBody>().apply {
            put("_csrf", part(token))
            put("ad_submit_token", part(submitToken))
            put("ad_type", part(adType))
            put("listing_type", part(listingType))
            put("title", part(title.trim()))
            put("brand", part(brand.trim()))
            put("model", part(model.trim()))
            put("storage", part(storage.trim()))
            put("condition_state", part(conditionState.trim()))
            if (batteryHealth != null) put("battery_health", part(batteryHealth.toString()))
            put("price", part(if (priceOpen) "" else price.trim()))
            put("price_type", part(if (priceOpen) "negotiable" else "fixed"))
            put("currency", part(currency.lowercase()))
            put("location", part(location.trim()))
            put("contact_phone", part(contactPhone.trim()))
            put("description", part(description.trim()))
            put("device_type", part(deviceType.ifBlank { "phone" }))

            if (phoneModelId.isNotBlank()) put("phone_model_id", part(phoneModelId))
            if (phoneVariantId.isNotBlank()) put("phone_variant_id", part(phoneVariantId))
            if (ram.isNotBlank()) put("ram", part(ram))
            if (color.isNotBlank()) put("color", part(color.trim()))
            if (simStatus.isNotBlank()) put("sim_status", part(simStatus))
            if (hasWarranty) {
                put("has_warranty", part("1"))
                if (warrantyMonths.isNotBlank()) put("warranty_months", part(warrantyMonths.trim()))
            }
            if (accessories.isNotEmpty()) put("accessories", part(accessories.joinToString(",")))
            if (tradeFor.isNotBlank()) put("trade_for", part(tradeFor.trim()))

            if (partsKind.isNotBlank()) put("parts_kind", part(partsKind))
            if (partsBucket.isNotBlank()) put("parts_bucket", part(partsBucket))
            if (categoryGroup.isNotBlank()) put("category_group", part(categoryGroup))
            if (equipmentType.isNotBlank()) put("equipment_type", part(equipmentType))
            if (compatibleModels.isNotBlank()) put("compatible_models", part(compatibleModels.trim()))
            if (originality.isNotBlank()) put("originality", part(originality))
            if (partQuality.isNotBlank()) put("part_quality", part(partQuality))
            if (partFrame.isNotBlank()) put("part_frame", part(partFrame))
            if (partColor.isNotBlank()) put("part_color", part(partColor.trim()))
            if (partSku.isNotBlank()) put("part_sku", part(partSku.trim()))
            if (partStock.isNotBlank()) put("part_stock", part(partStock))
            if (partTested) put("part_tested", part("1"))
            if (partInstall) {
                put("part_install", part("1"))
                if (partInstallPrice.isNotBlank()) put("part_install_price", part(partInstallPrice.trim()))
            }
            if (partBatteryHealth.isNotBlank()) put("part_battery_health", part(partBatteryHealth))
            if (partAdhesive) put("part_adhesive", part("1"))
            if (partGlassType.isNotBlank()) put("part_glass_type", part(partGlassType))
            if (partBoardStorage.isNotBlank()) put("part_board_storage", part(partBoardStorage))
            if (partBoardLock.isNotBlank()) put("part_board_lock", part(partBoardLock))
            if (partFaceId) put("part_face_id", part("1"))

            if (serviceTypes.isNotEmpty()) put("service_types", part(serviceTypes.joinToString(",")))
            if (supportedBrands.isNotEmpty()) put("supported_brands", part(supportedBrands.joinToString(",")))
            if (serviceExtras.isNotEmpty()) put("service_extras", part(serviceExtras.joinToString(",")))
            if (hasWorkWarranty) {
                put("has_work_warranty", part("1"))
                if (workWarrantyMonths.isNotBlank()) put("work_warranty_months", part(workWarrantyMonths.trim()))
            }
            if (shopCategoryId.isNotBlank()) put("shop_category_id", part(shopCategoryId))
        }

        val parts = imageUris.mapIndexedNotNull { idx, uri ->
            ImageCompressor.toMultipartPart(context, uri, idx)
        }

        val res = api.createAd(csrfHeader = token, fields = fields, images = parts)
        updateCsrf(res.csrf)
        if (!res.ok) {
            throw IllegalStateException(res.message ?: "Objava oglasa nije uspela.")
        }
        res
    }

    suspend fun registerPushToken(fcmToken: String) {
        if (_currentUser.value == null || fcmToken.isBlank()) return
        runCatching {
            val token = ensureCsrf()
            api.registerPushToken(csrfHeader = token, csrf = token, token = fcmToken)
        }
    }

    private fun analyticsClientId(): String {
        val prefs = context.getSharedPreferences("kt_analytics", Context.MODE_PRIVATE)
        val existing = prefs.getString("client_id", null)
        if (!existing.isNullOrBlank()) return existing
        val created = java.util.UUID.randomUUID().toString()
        prefs.edit().putString("client_id", created).apply()
        return created
    }

    suspend fun trackScreen(screen: String, screenTitle: String, event: String = "screen_view") {
        runCatching {
            api.trackAnalytics(
                clientId = analyticsClientId(),
                screen = screen,
                screenTitle = screenTitle,
                event = event,
                appVersion = rs.kupitelefon.app.BuildConfig.VERSION_NAME,
            )
        }
    }

    suspend fun getSupportThread(markRead: Int = 1): Result<SupportThreadResponse> = runCatching {
        val res = api.getSupportThread(markRead)
        updateCsrf(res.csrf)
        if (!res.ok) throw IllegalStateException(res.error ?: "Greška pri učitavanju podrške.")
        res
    }

    suspend fun sendSupportMessage(text: String, topic: String = ""): Result<SupportThreadResponse> = runCatching {
        val token = ensureCsrf()
        val res = api.sendSupportMessage(csrfHeader = token, csrf = token, text = text, topic = topic)
        updateCsrf(res.csrf)
        if (!res.ok) throw IllegalStateException(res.error ?: "Slanje poruke nije uspelo.")
        res
    }

    suspend fun getImeiConfig(): Result<ImeiCheckResponse> = runCatching {
        val res = api.getImeiConfig()
        updateCsrf(res.csrf)
        res
    }

    suspend fun checkImei(imei: String, services: List<String> = emptyList()): Result<ImeiCheckResponse> = runCatching {
        val token = ensureCsrf()
        val res = api.checkImei(
            csrfHeader = token,
            csrf = token,
            imei = imei,
            services = services.joinToString(","),
        )
        updateCsrf(res.csrf)
        if (!res.ok) throw IllegalStateException(res.error ?: "IMEI provera nije uspela.")
        res
    }

    suspend fun getProfile(): Result<ProfileResponse> = runCatching {
        val res = api.getProfile()
        updateCsrf(res.csrf)
        if (!res.ok) throw IllegalStateException(res.error ?: "Učitavanje profila nije uspelo.")
        res
    }

    suspend fun saveProfileSettings(
        fullName: String,
        phone: String,
        location: String,
        shopName: String,
        shopBio: String,
    ): Result<ProfileResponse> = runCatching {
        val token = ensureCsrf()
        val res = api.saveProfileSettings(
            csrfHeader = token,
            csrf = token,
            fullName = fullName,
            phone = phone,
            location = location,
            shopName = shopName,
            shopBio = shopBio,
        )
        updateCsrf(res.csrf)
        if (!res.ok) throw IllegalStateException(res.error ?: "Čuvanje profila nije uspelo.")
        bootstrapSession()
        res
    }

    suspend fun changePassword(
        currentPassword: String,
        newPassword: String,
        newPasswordConfirm: String,
    ): Result<ProfileResponse> = runCatching {
        val token = ensureCsrf()
        val res = api.changePassword(
            csrfHeader = token,
            csrf = token,
            currentPassword = currentPassword,
            newPassword = newPassword,
            newPasswordConfirm = newPasswordConfirm,
        )
        updateCsrf(res.csrf)
        if (!res.ok) throw IllegalStateException(res.error ?: "Promena lozinke nije uspela.")
        res
    }

    suspend fun getWallet(): Result<WalletResponse> = runCatching {
        val res = api.getWallet()
        updateCsrf(res.csrf)
        if (!res.ok) throw IllegalStateException(res.error ?: "Učitavanje novčanika nije uspelo.")
        res
    }

    suspend fun requestCreditDeposit(amount: Int): Result<WalletResponse> = runCatching {
        val token = ensureCsrf()
        val res = api.requestCreditDeposit(csrfHeader = token, csrf = token, amount = amount)
        updateCsrf(res.csrf)
        if (!res.ok) throw IllegalStateException(res.error ?: "Zahtev nije uspeo.")
        bootstrapSession()
        res
    }
}
