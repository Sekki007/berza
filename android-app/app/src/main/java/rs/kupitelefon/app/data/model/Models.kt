package rs.kupitelefon.app.data.model

import kotlinx.serialization.SerialName
import kotlinx.serialization.Serializable

@Serializable
data class AuthUser(
    val id: Int = 0,
    val username: String = "",
    val name: String = "",
    @SerialName("full_name") val fullName: String = "",
    @SerialName("shop_name") val shopName: String = "",
    @SerialName("shop_slug") val shopSlug: String = "",
    @SerialName("shop_url") val shopUrl: String = "",
    @SerialName("logo_url") val logoUrl: String? = null,
    val bio: String = "",
    val phone: String = "",
    @SerialName("phone_display") val phoneDisplay: String = "",
    val email: String = "",
    val location: String = "",
    @SerialName("is_admin") val isAdmin: Boolean = false,
    @SerialName("verified_phone") val verifiedPhone: Boolean = false,
    @SerialName("verified_seller") val verifiedSeller: Boolean = false,
    @SerialName("is_business") val isBusiness: Boolean = false,
    @SerialName("business_status") val businessStatus: String = "none",
    val credits: Int = 0,
    @SerialName("credits_label") val creditsLabel: String = "",
    @SerialName("ads_total") val adsTotal: Int = 0,
    @SerialName("ads_active") val adsActive: Int = 0,
    @SerialName("ads_sold") val adsSold: Int = 0,
    @SerialName("total_views") val totalViews: Int = 0,
    @SerialName("rating_avg") val ratingAvg: Double = 0.0,
    @SerialName("rating_count") val ratingCount: Int = 0,
    @SerialName("saved_searches_count") val savedSearchesCount: Int = 0,
    @SerialName("member_since") val memberSince: String = "",
)

@Serializable
data class AuthResponse(
    val ok: Boolean = false,
    @SerialName("logged_in") val loggedIn: Boolean = false,
    val user: AuthUser? = null,
    val csrf: String = "",
    @SerialName("favorites_count") val favoritesCount: Int = 0,
    val error: String? = null,
    val message: String? = null,
)

@Serializable
data class RegisterResponse(
    val ok: Boolean = false,
    @SerialName("logged_in") val loggedIn: Boolean = false,
    @SerialName("phone_verify_required") val phoneVerifyRequired: Boolean = false,
    @SerialName("otp_sent") val otpSent: Boolean = false,
    @SerialName("otp_channel") val otpChannel: String = "sms",
    @SerialName("user_id") val userId: Int = 0,
    val phone: String = "",
    val csrf: String = "",
    val error: String? = null,
    val message: String? = null,
)

@Serializable
data class AdCard(
    val id: Int = 0,
    val title: String = "",
    val price: String = "",
    @SerialName("price_note") val priceNote: String = "",
    @SerialName("price_open") val priceOpen: Boolean = false,
    val location: String = "",
    val brand: String = "",
    val model: String = "",
    val storage: String = "",
    @SerialName("condition_state") val conditionState: String = "",
    @SerialName("battery_health") val batteryHealth: Int? = null,
    @SerialName("photo_count") val photoCount: Int = 0,
    val image: String? = null,
    @SerialName("story_image_url") val storyImageUrl: String = "",
    @SerialName("deal_tier") val dealTier: String = "",
    @SerialName("deal_label") val dealLabel: String = "",
    @SerialName("deal_pct") val dealPct: Int = 0,
    @SerialName("deal_market_eur") val dealMarketEur: Int = 0,
    val path: String = "",
    val url: String = "",
    val type: String = "telefon",
    @SerialName("listing_type") val listingType: String = "sell",
    @SerialName("is_top") val isTop: Boolean = false,
    @SerialName("is_sold") val isSold: Boolean = false,
    @SerialName("is_active") val isActive: Boolean = true,
    val status: String = "active",
    @SerialName("status_label") val statusLabel: String = "Aktivan",
    val views: Int = 0,
    @SerialName("created_at") val createdAt: String = "",
    val relative: String = "",
    val favorite: Boolean = false,
    @SerialName("seller_id") val sellerId: Int = 0,
    @SerialName("seller_name") val sellerName: String = "",
    @SerialName("seller_shop_slug") val sellerShopSlug: String = "",
    @SerialName("seller_verified") val sellerVerified: Boolean = false,
    val description: String = "",
    @SerialName("price_raw") val priceRaw: Int = 0,
    val currency: String = "eur",
    val images: List<String> = emptyList(),
    @SerialName("images_urls") val imagesUrls: List<String> = emptyList(),
    @SerialName("contact_phone") val contactPhone: String = "",
)

@Serializable
data class AdsPageResponse(
    val ok: Boolean = false,
    val items: List<AdCard> = emptyList(),
    @SerialName("top_deals") val topDeals: List<AdCard> = emptyList(),
    val page: Int = 1,
    @SerialName("per_page") val perPage: Int = 24,
    val total: Int = 0,
    @SerialName("total_pages") val totalPages: Int = 1,
    @SerialName("has_more") val hasMore: Boolean = false,
    val csrf: String = "",
)

@Serializable
data class AdFact(
    val label: String = "",
    val value: String = "",
)

@Serializable
data class SellerInfo(
    val id: Int = 0,
    val name: String = "",
    val username: String = "",
    @SerialName("shop_slug") val shopSlug: String = "",
    @SerialName("shop_url") val shopUrl: String = "",
    @SerialName("logo_url") val logoUrl: String? = null,
    @SerialName("cover_url") val coverUrl: String? = null,
    val location: String = "",
    val bio: String = "",
    @SerialName("phone_display") val phoneDisplay: String = "",
    @SerialName("verified_phone") val verifiedPhone: Boolean = false,
    @SerialName("verified_seller") val verifiedSeller: Boolean = false,
    @SerialName("is_business") val isBusiness: Boolean = false,
    @SerialName("rating_avg") val ratingAvg: Double = 0.0,
    @SerialName("rating_count") val ratingCount: Int = 0,
    @SerialName("call_url") val callUrl: String? = null,
    @SerialName("viber_url") val viberUrl: String? = null,
    @SerialName("whatsapp_url") val whatsappUrl: String? = null,
)

@Serializable
data class AdDetail(
    val id: Int = 0,
    val title: String = "",
    val price: String = "",
    @SerialName("price_note") val priceNote: String = "",
    @SerialName("price_open") val priceOpen: Boolean = false,
    val location: String = "",
    val brand: String = "",
    val model: String = "",
    val storage: String = "",
    @SerialName("condition_state") val conditionState: String = "",
    @SerialName("battery_health") val batteryHealth: Int? = null,
    val image: String? = null,
    val images: List<String> = emptyList(),
    @SerialName("story_image_url") val storyImageUrl: String = "",
    @SerialName("deal_tier") val dealTier: String = "",
    @SerialName("deal_label") val dealLabel: String = "",
    @SerialName("deal_pct") val dealPct: Int = 0,
    @SerialName("deal_market_eur") val dealMarketEur: Int = 0,
    val url: String = "",
    val type: String = "telefon",
    @SerialName("listing_type") val listingType: String = "sell",
    @SerialName("is_top") val isTop: Boolean = false,
    @SerialName("is_sold") val isSold: Boolean = false,
    val views: Int = 0,
    val relative: String = "",
    val favorite: Boolean = false,
    val description: String = "",
    val facts: List<AdFact> = emptyList(),
    val chips: List<String> = emptyList(),
    val seller: SellerInfo? = null,
    @SerialName("partner_id") val partnerId: Int = 0,
    @SerialName("contact_phone") val contactPhone: String? = null,
    @SerialName("call_url") val callUrl: String? = null,
    @SerialName("viber_url") val viberUrl: String? = null,
    @SerialName("whatsapp_url") val whatsappUrl: String? = null,
    val similar: List<AdCard> = emptyList(),
)

@Serializable
data class AdDetailResponse(
    val ok: Boolean = false,
    val ad: AdDetail? = null,
    val csrf: String = "",
    val error: String? = null,
)

@Serializable
data class ShopCounts(
    val all: Int = 0,
    val telefon: Int = 0,
    val delovi: Int = 0,
    val servis: Int = 0,
)

@Serializable
data class ShopCategoryItem(
    val id: String = "",
    val slug: String = "",
    val name: String = "",
    val count: Int = 0,
)

@Serializable
data class ShopResponse(
    val ok: Boolean = false,
    val seller: SellerInfo? = null,
    val counts: ShopCounts = ShopCounts(),
    val brands: List<String> = emptyList(),
    @SerialName("shop_categories") val shopCategories: List<ShopCategoryItem> = emptyList(),
    val items: List<AdCard> = emptyList(),
    val page: Int = 1,
    val total: Int = 0,
    @SerialName("total_pages") val totalPages: Int = 1,
    @SerialName("has_more") val hasMore: Boolean = false,
    val csrf: String = "",
    val error: String? = null,
)

@Serializable
data class FavoritesResponse(
    val ok: Boolean = false,
    val items: List<AdCard> = emptyList(),
    val ids: List<Int> = emptyList(),
    val csrf: String = "",
)

@Serializable
data class FavoriteToggleResponse(
    val ok: Boolean = false,
    @SerialName("ad_id") val adId: Int = 0,
    val favorited: Boolean = false,
    val ids: List<Int> = emptyList(),
    val csrf: String = "",
)

@Serializable
data class SearchSuggestion(
    val type: String = "",
    val label: String = "",
    val sub: String = "",
    val url: String = "",
)

@Serializable
data class SearchSuggestResponse(
    val suggestions: List<SearchSuggestion> = emptyList(),
)

@Serializable
data class MessageThread(
    val key: String = "",
    @SerialName("ad_id") val adId: Int = 0,
    @SerialName("partner_id") val partnerId: Int = 0,
    @SerialName("partner_name") val partnerName: String = "",
    @SerialName("ad_title") val adTitle: String = "",
    @SerialName("last_body") val lastBody: String = "",
    @SerialName("last_at") val lastAt: String = "",
    val relative: String = "",
    val unread: Int = 0,
    val total: Int = 0,
)

@Serializable
data class ThreadsResponse(
    val ok: Boolean = false,
    val unread: Int = 0,
    @SerialName("unread_notifications") val unreadNotifications: Int = 0,
    val threads: List<MessageThread> = emptyList(),
    val error: String? = null,
)

@Serializable
data class ChatMessage(
    val id: Int = 0,
    @SerialName("ad_id") val adId: Int = 0,
    @SerialName("from_user_id") val fromUserId: Int = 0,
    @SerialName("to_user_id") val toUserId: Int = 0,
    val body: String = "",
    @SerialName("created_at") val createdAt: String = "",
    val relative: String = "",
    val mine: Boolean = false,
)

@Serializable
data class ThreadMessagesResponse(
    val ok: Boolean = false,
    val messages: List<ChatMessage> = emptyList(),
    val unread: Int = 0,
    @SerialName("unread_notifications") val unreadNotifications: Int = 0,
    @SerialName("last_id") val lastId: Int = 0,
    val error: String? = null,
)

@Serializable
data class SendMessageResponse(
    val ok: Boolean = false,
    val message: ChatMessage? = null,
    val unread: Int = 0,
    val error: String? = null,
)

@Serializable
data class DeleteMessageResponse(
    val ok: Boolean = false,
    val deleted: Int = 0,
    val unread: Int = 0,
    @SerialName("unread_notifications") val unreadNotifications: Int = 0,
    val error: String? = null,
)

@Serializable
data class UnreadResponse(
    val ok: Boolean = false,
    val unread: Int = 0,
    @SerialName("unread_notifications") val unreadNotifications: Int = 0,
)

@Serializable
data class MyAdsCounts(
    val all: Int = 0,
    val active: Int = 0,
    val sold: Int = 0,
    val inactive: Int = 0,
    @SerialName("total_views") val totalViews: Int = 0,
)

@Serializable
data class MyAdsResponse(
    val ok: Boolean = false,
    val items: List<AdCard> = emptyList(),
    val counts: MyAdsCounts = MyAdsCounts(),
    val brands: List<String> = emptyList(),
    @SerialName("renewal_credits") val renewalCredits: Int = 0,
    @SerialName("user_credits") val userCredits: Int = 0,
    val csrf: String = "",
    val error: String? = null,
)

@Serializable
data class ToggleSoldResponse(
    val ok: Boolean = false,
    val sold: Boolean = false,
    val ad: AdCard? = null,
    val csrf: String = "",
)

@Serializable
data class ToggleActiveResponse(
    val ok: Boolean = false,
    val active: Boolean = true,
    val ad: AdCard? = null,
    val csrf: String = "",
    val message: String? = null,
)

@Serializable
data class QuickEditAdResponse(
    val ok: Boolean = false,
    val ad: AdCard? = null,
    val csrf: String = "",
    val message: String? = null,
    val error: String? = null,
)

@Serializable
data class RenewAdResponse(
    val ok: Boolean = false,
    val cost: Int = 0,
    val ad: AdCard? = null,
    @SerialName("user_credits") val userCredits: Int = 0,
    val csrf: String = "",
    val message: String? = null,
    val error: String? = null,
)

@Serializable
data class DeleteAdResponse(
    val ok: Boolean = false,
    val deleted: Boolean = false,
    val csrf: String = "",
    val message: String? = null,
)

@Serializable
data class SavedSearchItem(
    val id: Int = 0,
    val name: String = "",
    val summary: String = "",
    @SerialName("alert_enabled") val alertEnabled: Boolean = true,
    @SerialName("match_count") val matchCount: Int = 0,
    val q: String = "",
    val type: String = "",
    val brand: String = "",
    val location: String = "",
    val condition: String = "",
    @SerialName("min_price") val minPrice: String = "",
    @SerialName("max_price") val maxPrice: String = "",
    @SerialName("min_battery") val minBattery: String = "",
    @SerialName("created_at") val createdAt: String = "",
    val relative: String = "",
)

@Serializable
data class SavedSearchesResponse(
    val ok: Boolean = false,
    val items: List<SavedSearchItem> = emptyList(),
    val csrf: String = "",
    val error: String? = null,
)

@Serializable
data class SavedSearchMutationResponse(
    val ok: Boolean = false,
    val item: SavedSearchItem? = null,
    @SerialName("alert_enabled") val alertEnabled: Boolean = true,
    val deleted: Boolean = false,
    val csrf: String = "",
    val message: String? = null,
    val error: String? = null,
)

@Serializable
data class PriceEstimateModelOption(
    val id: String = "",
    val brand: String = "",
    val name: String = "",
    val label: String = "",
    val count: Int = 0,
    val storages: List<String> = emptyList(),
)

@Serializable
data class PriceEstimateAdjustment(
    val key: String = "",
    val label: String = "",
    val group: String = "extra",
    val pct: Int = 0,
)

@Serializable
data class PriceEstimateBootstrapResponse(
    val ok: Boolean = false,
    val models: List<PriceEstimateModelOption> = emptyList(),
    val conditions: List<KeyLabelOption> = emptyList(),
    @SerialName("battery_bands") val batteryBands: List<KeyLabelOption> = emptyList(),
    val adjustments: List<PriceEstimateAdjustment> = emptyList(),
    @SerialName("eur_rsd_rate") val eurRsdRate: Double = 117.0,
)

@Serializable
data class PriceEstimateLine(
    val label: String = "",
    val value: String = "",
)

@Serializable
data class PriceEstimateResultResponse(
    val ok: Boolean = false,
    @SerialName("model_label") val modelLabel: String = "",
    val storage: String = "",
    @SerialName("mixed_storage") val mixedStorage: Boolean = false,
    val value: Int = 0,
    val low: Int = 0,
    val high: Int = 0,
    @SerialName("quick_sale") val quickSale: Int = 0,
    val count: Int = 0,
    val confidence: String = "",
    @SerialName("eur_rsd_rate") val eurRsdRate: Double = 117.0,
    val lines: List<PriceEstimateLine> = emptyList(),
    val similar: List<AdCard> = emptyList(),
    val reason: String? = null,
    val message: String? = null,
)

@Serializable
data class AppNotification(
    val id: Int = 0,
    val type: String = "",
    val title: String = "",
    val body: String = "",
    val link: String = "",
    @SerialName("is_read") val isRead: Boolean = false,
    @SerialName("created_at") val createdAt: String = "",
    val relative: String = "",
)

@Serializable
data class NotificationPrefs(
    @SerialName("new_ad_alerts_enabled") val newAdAlertsEnabled: Boolean = false,
    @SerialName("price_drop_alerts_enabled") val priceDropAlertsEnabled: Boolean = true,
    @SerialName("alert_brands") val alertBrands: List<String> = emptyList(),
    @SerialName("alert_city") val alertCity: String = "",
)

@Serializable
data class NotificationsResponse(
    val ok: Boolean = false,
    val items: List<AppNotification> = emptyList(),
    val unread: Int = 0,
    val prefs: NotificationPrefs? = null,
    @SerialName("available_brands") val availableBrands: List<String> = emptyList(),
    val message: String? = null,
    val csrf: String = "",
    val error: String? = null,
)

@Serializable
data class CatalogVariant(
    val id: String = "",
    val storage: String = "",
)

@Serializable
data class CatalogModel(
    val id: String = "",
    val brand: String = "",
    val name: String = "",
    val label: String = "",
    val variants: List<CatalogVariant> = emptyList(),
    val colors: List<String> = emptyList(),
    val ram: String = "",
    @SerialName("device_type") val deviceType: String = "phone",
    val source: String = "catalog",
)

@Serializable
data class KeyLabelOption(
    val key: String = "",
    val label: String = "",
)

@Serializable
data class PartsKindOption(
    val key: String = "",
    val label: String = "",
    @SerialName("category_group") val categoryGroup: String = "other_parts",
    @SerialName("equipment_type") val equipmentType: String = "",
)

@Serializable
data class CreateAdBootstrapResponse(
    val ok: Boolean = false,
    val csrf: String = "",
    @SerialName("ad_submit_token") val adSubmitToken: String = "",
    val brands: List<String> = emptyList(),
    val cities: List<String> = emptyList(),
    val storages: List<String> = listOf("64GB", "128GB", "256GB", "512GB", "1TB"),
    @SerialName("ram_options") val ramOptions: List<String> = listOf("4GB", "6GB", "8GB", "12GB", "16GB"),
    val conditions: List<String> = listOf("Novo", "Kao novo", "Polovno", "Oštećeno/Za delove"),
    @SerialName("parts_conditions") val partsConditions: List<String> = listOf("Novo", "Skinuto (Pulled)", "Reparirano", "Polovno"),
    @SerialName("oprema_conditions") val opremaConditions: List<String> = listOf("Novo", "Polovno"),
    @SerialName("sim_statuses") val simStatuses: List<String> = listOf("SIM Free", "Zaključan na mrežu", "Dual SIM/eSIM"),
    @SerialName("originality_options") val originalityOptions: List<String> = listOf("Original", "Kopija/A klasa", "Univerzalno", "Ne znam"),
    @SerialName("part_quality_screen") val partQualityScreen: List<String> = listOf("Original Service Pack", "Original (Pulled)", "Soft OLED", "Hard OLED", "Incell / LCD", "TFT"),
    @SerialName("part_quality_battery") val partQualityBattery: List<String> = listOf("Original Service Pack", "Original (Skinuta)", "Zamenska (Zero Cycle)", "Pojačana"),
    @SerialName("part_quality_general") val partQualityGeneral: List<String> = listOf("Original Service Pack", "Original (Skinut)", "Zamenski (AAA)"),
    @SerialName("part_frame_options") val partFrameOptions: List<String> = listOf("Sa ramom", "Bez rama"),
    @SerialName("part_stock_options") val partStockOptions: List<String> = listOf("1 kom", "Više komada", "Po porudžbini"),
    @SerialName("part_battery_health_options") val partBatteryHealthOptions: List<String> = listOf("100% (Nova)", "90%+", "85%+"),
    @SerialName("part_glass_types") val partGlassTypes: List<String> = listOf("Samo zadnje staklo", "Kompletno kućište", "Srednji ram"),
    @SerialName("part_board_locks") val partBoardLocks: List<String> = listOf("Čista (bez iCloud/FRP)", "Zaključana / Za delove"),
    @SerialName("device_types") val deviceTypes: List<KeyLabelOption> = emptyList(),
    val accessories: List<KeyLabelOption> = emptyList(),
    @SerialName("parts_kinds") val partsKinds: List<PartsKindOption> = emptyList(),
    @SerialName("parts_only_chips") val partsOnlyChips: List<PartsKindOption> = emptyList(),
    @SerialName("oprema_only_chips") val opremaOnlyChips: List<PartsKindOption> = emptyList(),
    @SerialName("service_types") val serviceTypes: List<KeyLabelOption> = emptyList(),
    @SerialName("service_extras") val serviceExtras: List<KeyLabelOption> = emptyList(),
    val catalog: List<CatalogModel> = emptyList(),
    @SerialName("db_models") val dbModels: List<CatalogModel> = emptyList(),
    @SerialName("eur_rsd_rate") val eurRsdRate: Double = 117.0,
    @SerialName("user_phone") val userPhone: String = "",
    @SerialName("user_location") val userLocation: String = "",
    @SerialName("can_post_service") val canPostService: Boolean = true,
    @SerialName("shop_categories") val shopCategories: List<KeyLabelOption> = emptyList(),
    val error: String? = null,
)

@Serializable
data class CreateAdResponse(
    val ok: Boolean = false,
    @SerialName("ad_id") val adId: Int = 0,
    val ad: AdCard? = null,
    val csrf: String = "",
    @SerialName("ad_submit_token") val adSubmitToken: String? = null,
    val error: String? = null,
    val message: String? = null,
    val note: String? = null,
)

@Serializable
data class PushTokenResponse(
    val ok: Boolean = false,
    val registered: Boolean = false,
)

data class FeedFilters(
    val query: String = "",
    val category: String = "", // "", "telefon", "delovi", "oprema", "servis"
    val listingType: String = "", // "", "sell", "buy", "trade"
    val brand: String = "",
    val location: String = "",
    val condition: String = "",
    val minPrice: String = "",
    val maxPrice: String = "",
    val minBattery: String = "",
    val sort: String = "newest",
) {
    val activeFilterCount: Int
        get() = listOf(
            category, listingType, brand, location, condition, minBattery
        ).count { it.isNotBlank() } + (if (minPrice.isNotBlank() || maxPrice.isNotBlank()) 1 else 0)
}

@Serializable
data class SupportMessage(
    val id: Int = 0,
    val sender: String = "user",
    val text: String = "",
    @SerialName("created_at") val createdAt: String = "",
)

@Serializable
data class SupportThread(
    @SerialName("user_id") val userId: Int = 0,
    @SerialName("user_name") val userName: String = "",
    val topic: String = "Opšta podrška",
    val status: String = "open",
    @SerialName("unread_for_user") val unreadForUser: Int = 0,
    @SerialName("updated_at") val updatedAt: String = "",
    val messages: List<SupportMessage> = emptyList(),
)

@Serializable
data class SupportThreadResponse(
    val ok: Boolean = false,
    val thread: SupportThread? = null,
    val csrf: String = "",
    val error: String? = null,
)

@Serializable
data class ImeiServiceItem(
    val key: String = "",
    val label: String = "",
    val credits: Int = 0,
    val din: Int = 0,
)

@Serializable
data class ImeiBasicResult(
    val brand: String = "",
    val name: String = "",
    val model: String = "",
    val tac: String = "",
)

@Serializable
data class ImeiCheckResponse(
    val ok: Boolean = false,
    val imei: String = "",
    val services: List<ImeiServiceItem> = emptyList(),
    @SerialName("free_remaining") val freeRemaining: Int = 0,
    @SerialName("user_credits") val userCredits: Int = 0,
    @SerialName("dhru_ready") val dhruReady: Boolean = false,
    val result: ImeiBasicResult? = null,
    val extended: Map<String, String>? = null,
    @SerialName("extended_error") val extendedError: String? = null,
    @SerialName("billing_info") val billingInfo: String? = null,
    val csrf: String = "",
    val error: String? = null,
)

@Serializable
data class UserProfileData(
    val id: Int = 0,
    val username: String = "",
    @SerialName("full_name") val fullName: String = "",
    val email: String = "",
    val phone: String = "",
    val location: String = "",
    @SerialName("account_type") val accountType: String = "private",
    @SerialName("shop_name") val shopName: String = "",
    @SerialName("shop_bio") val shopBio: String = "",
    @SerialName("shop_slug") val shopSlug: String = "",
)

@Serializable
data class ProfileResponse(
    val ok: Boolean = false,
    val profile: UserProfileData? = null,
    val cities: List<String> = emptyList(),
    val message: String? = null,
    val csrf: String = "",
    val error: String? = null,
)

@Serializable
data class WalletTransaction(
    val id: Int = 0,
    val amount: Int = 0,
    @SerialName("balance_after") val balanceAfter: Int = 0,
    val type: String = "",
    val note: String = "",
    @SerialName("created_at") val createdAt: String = "",
)

@Serializable
data class WalletDeposit(
    val id: Int = 0,
    val amount: Int = 0,
    val status: String = "pending",
    val reference: String = "",
    @SerialName("created_at") val createdAt: String = "",
)

@Serializable
data class WalletResponse(
    val ok: Boolean = false,
    @SerialName("credits_enabled") val creditsEnabled: Boolean = false,
    val balance: Int = 0,
    @SerialName("currency_label") val currencyLabel: String = "din",
    @SerialName("topup_amounts") val topupAmounts: List<Int> = emptyList(),
    @SerialName("payment_info") val paymentInfo: String = "",
    val transactions: List<WalletTransaction> = emptyList(),
    val deposits: List<WalletDeposit> = emptyList(),
    val message: String? = null,
    val csrf: String = "",
    val error: String? = null,
)

