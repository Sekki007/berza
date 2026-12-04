package rs.kupitelefon.app.data.network

import okhttp3.MultipartBody
import okhttp3.RequestBody
import retrofit2.http.Field
import retrofit2.http.FormUrlEncoded
import retrofit2.http.GET
import retrofit2.http.Header
import retrofit2.http.Multipart
import retrofit2.http.POST
import retrofit2.http.Part
import retrofit2.http.PartMap
import retrofit2.http.Query
import rs.kupitelefon.app.data.model.AdDetailResponse
import rs.kupitelefon.app.data.model.AdsPageResponse
import rs.kupitelefon.app.data.model.AuthResponse
import rs.kupitelefon.app.data.model.CreateAdBootstrapResponse
import rs.kupitelefon.app.data.model.CreateAdResponse
import rs.kupitelefon.app.data.model.FavoriteToggleResponse
import rs.kupitelefon.app.data.model.FavoritesResponse
import rs.kupitelefon.app.data.model.MyAdsResponse
import rs.kupitelefon.app.data.model.NotificationsResponse
import rs.kupitelefon.app.data.model.PushTokenResponse
import rs.kupitelefon.app.data.model.RegisterResponse
import rs.kupitelefon.app.data.model.SearchSuggestResponse
import rs.kupitelefon.app.data.model.SendMessageResponse
import rs.kupitelefon.app.data.model.ShopResponse
import rs.kupitelefon.app.data.model.ThreadMessagesResponse
import rs.kupitelefon.app.data.model.ThreadsResponse
import rs.kupitelefon.app.data.model.ToggleSoldResponse
import rs.kupitelefon.app.data.model.ImeiCheckResponse
import rs.kupitelefon.app.data.model.ProfileResponse
import rs.kupitelefon.app.data.model.SupportThreadResponse
import rs.kupitelefon.app.data.model.UnreadResponse
import rs.kupitelefon.app.data.model.WalletResponse

interface KupiTelefonApi {

    @GET("api/mobile_ads.php")
    suspend fun getAds(
        @Query("page") page: Int = 1,
        @Query("per_page") perPage: Int = 24,
        @Query("q") query: String? = null,
        @Query("type") type: String? = null,
        @Query("equipment_group") equipmentGroup: String? = null,
        @Query("listing_type") listingType: String? = null,
        @Query("brand") brand: String? = null,
        @Query("location") location: String? = null,
        @Query("condition") condition: String? = null,
        @Query("min_price") minPrice: String? = null,
        @Query("max_price") maxPrice: String? = null,
        @Query("min_battery") minBattery: String? = null,
        @Query("sort") sort: String = "newest",
    ): AdsPageResponse

    @GET("api/mobile_ads.php")
    suspend fun getAdDetail(
        @Query("id") id: Int,
    ): AdDetailResponse

    @GET("api/mobile_shop.php")
    suspend fun getShop(
        @Query("u") slug: String? = null,
        @Query("seller_id") sellerId: Int? = null,
        @Query("type") type: String? = null,
        @Query("q") query: String? = null,
        @Query("brand") brand: String? = null,
        @Query("cat") cat: String? = null,
        @Query("sort") sort: String? = null,
        @Query("page") page: Int = 1,
    ): ShopResponse

    @GET("api/search.php")
    suspend fun getSearchSuggestions(
        @Query("q") query: String,
        @Query("limit") limit: Int = 8,
    ): SearchSuggestResponse

    @GET("api/mobile_auth.php")
    suspend fun getAuthStatus(
        @Query("action") action: String = "status",
    ): AuthResponse

    @FormUrlEncoded
    @POST("api/mobile_auth.php")
    suspend fun login(
        @Header("X-CSRF-Token") csrfHeader: String,
        @Field("_csrf") csrf: String,
        @Field("action") action: String = "login",
        @Field("username") username: String,
        @Field("password") password: String,
        @Field("remember_me") rememberMe: String = "1",
    ): AuthResponse

    @FormUrlEncoded
    @POST("api/mobile_auth.php")
    suspend fun logout(
        @Header("X-CSRF-Token") csrfHeader: String,
        @Field("_csrf") csrf: String,
        @Field("action") action: String = "logout",
    ): AuthResponse

    @FormUrlEncoded
    @POST("api/mobile_auth.php")
    suspend fun updateProfile(
        @Header("X-CSRF-Token") csrfHeader: String,
        @Field("_csrf") csrf: String,
        @Field("action") action: String = "update_profile",
        @Field("full_name") fullName: String,
        @Field("shop_name") shopName: String,
        @Field("location") location: String,
        @Field("phone") phone: String,
        @Field("shop_bio") shopBio: String,
    ): AuthResponse

    @FormUrlEncoded
    @POST("api/mobile_register.php")
    suspend fun register(
        @Header("X-CSRF-Token") csrfHeader: String,
        @Field("_csrf") csrf: String,
        @Field("action") action: String = "register",
        @Field("full_name") fullName: String,
        @Field("username") username: String,
        @Field("phone") phone: String,
        @Field("email") email: String,
        @Field("password") password: String,
        @Field("accept_terms") acceptTerms: String = "1",
    ): RegisterResponse

    @FormUrlEncoded
    @POST("api/mobile_register.php")
    suspend fun verifyRegistrationCode(
        @Header("X-CSRF-Token") csrfHeader: String,
        @Field("_csrf") csrf: String,
        @Field("action") action: String = "verify",
        @Field("user_id") userId: Int,
        @Field("code") code: String,
    ): RegisterResponse

    @FormUrlEncoded
    @POST("api/mobile_register.php")
    suspend fun resendRegistrationCode(
        @Header("X-CSRF-Token") csrfHeader: String,
        @Field("_csrf") csrf: String,
        @Field("action") action: String = "resend",
        @Field("user_id") userId: Int,
    ): RegisterResponse

    @GET("api/mobile_favorites.php")
    suspend fun getFavorites(): FavoritesResponse

    @FormUrlEncoded
    @POST("api/mobile_favorites.php")
    suspend fun toggleFavorite(
        @Header("X-CSRF-Token") csrfHeader: String,
        @Field("_csrf") csrf: String,
        @Field("ad_id") adId: Int,
    ): FavoriteToggleResponse

    @GET("api/messages.php")
    suspend fun getMessageThreads(
        @Query("action") action: String = "threads",
    ): ThreadsResponse

    @GET("api/messages.php")
    suspend fun getThreadMessages(
        @Query("action") action: String = "thread",
        @Query("ad") adId: Int,
        @Query("with") withUserId: Int,
        @Query("after_id") afterId: Int = 0,
    ): ThreadMessagesResponse

    @FormUrlEncoded
    @POST("api/messages.php")
    suspend fun sendMessage(
        @Header("X-CSRF-Token") csrfHeader: String,
        @Field("_csrf") csrf: String,
        @Field("action") action: String = "send",
        @Field("ad_id") adId: Int,
        @Field("to_user_id") toUserId: Int,
        @Field("message") message: String,
    ): SendMessageResponse

    @FormUrlEncoded
    @POST("api/messages.php")
    suspend fun deleteThread(
        @Header("X-CSRF-Token") csrfHeader: String,
        @Field("_csrf") csrf: String,
        @Field("action") action: String = "delete_thread",
        @Field("ad_id") adId: Int,
        @Field("partner_id") partnerId: Int,
    ): rs.kupitelefon.app.data.model.DeleteMessageResponse

    @FormUrlEncoded
    @POST("poruke.php")
    suspend fun deleteThreadWebFallback(
        @Header("X-CSRF-Token") csrfHeader: String,
        @Field("_csrf") csrf: String,
        @Field("action") action: String = "delete_thread",
        @Field("ad_id") adId: Int,
        @Field("with_user_id") withUserId: Int,
    ): retrofit2.Response<okhttp3.ResponseBody>

    @FormUrlEncoded
    @POST("api/messages.php")
    suspend fun deleteMessage(
        @Header("X-CSRF-Token") csrfHeader: String,
        @Field("_csrf") csrf: String,
        @Field("action") action: String = "delete_message",
        @Field("message_id") messageId: Int,
    ): rs.kupitelefon.app.data.model.DeleteMessageResponse

    @GET("api/messages.php")
    suspend fun getUnreadCounts(
        @Query("action") action: String = "unread",
    ): UnreadResponse

    @GET("api/mobile_my_ads.php")
    suspend fun getMyAds(
        @Query("filter") filter: String = "all",
    ): MyAdsResponse

    @FormUrlEncoded
    @POST("api/mobile_my_ads.php")
    suspend fun toggleAdSold(
        @Header("X-CSRF-Token") csrfHeader: String,
        @Field("_csrf") csrf: String,
        @Field("action") action: String = "toggle_sold",
        @Field("ad_id") adId: Int,
    ): ToggleSoldResponse

    @FormUrlEncoded
    @POST("api/mobile_my_ads.php")
    suspend fun toggleAdActive(
        @Header("X-CSRF-Token") csrfHeader: String,
        @Field("_csrf") csrf: String,
        @Field("action") action: String = "toggle_active",
        @Field("ad_id") adId: Int,
    ): rs.kupitelefon.app.data.model.ToggleActiveResponse

    @FormUrlEncoded
    @POST("api/mobile_my_ads.php")
    suspend fun quickEditAd(
        @Header("X-CSRF-Token") csrfHeader: String,
        @Field("_csrf") csrf: String,
        @Field("action") action: String = "quick_edit",
        @Field("ad_id") adId: Int,
        @Field("title") title: String,
        @Field("price") price: String,
        @Field("price_type") priceType: String,
        @Field("currency") currency: String,
        @Field("condition_state") conditionState: String,
        @Field("description") description: String,
    ): rs.kupitelefon.app.data.model.QuickEditAdResponse

    @Multipart
    @POST("api/mobile_my_ads.php")
    suspend fun fullEditAd(
        @Header("X-CSRF-Token") csrfHeader: String,
        @PartMap fields: Map<String, @JvmSuppressWildcards RequestBody>,
        @Part images: List<MultipartBody.Part>,
    ): rs.kupitelefon.app.data.model.QuickEditAdResponse

    @FormUrlEncoded
    @POST("api/mobile_my_ads.php")
    suspend fun renewAd(
        @Header("X-CSRF-Token") csrfHeader: String,
        @Field("_csrf") csrf: String,
        @Field("action") action: String = "renew",
        @Field("ad_id") adId: Int,
    ): rs.kupitelefon.app.data.model.RenewAdResponse

    @FormUrlEncoded
    @POST("api/mobile_my_ads.php")
    suspend fun deleteMyAd(
        @Header("X-CSRF-Token") csrfHeader: String,
        @Field("_csrf") csrf: String,
        @Field("action") action: String = "delete",
        @Field("ad_id") adId: Int,
    ): rs.kupitelefon.app.data.model.DeleteAdResponse

    @GET("api/mobile_saved_searches.php")
    suspend fun getSavedSearches(): rs.kupitelefon.app.data.model.SavedSearchesResponse

    @FormUrlEncoded
    @POST("api/mobile_saved_searches.php")
    suspend fun createSavedSearch(
        @Header("X-CSRF-Token") csrfHeader: String,
        @Field("_csrf") csrf: String,
        @Field("action") action: String = "create",
        @Field("name") name: String,
        @Field("q") query: String,
        @Field("type") type: String,
        @Field("listing_type") listingType: String,
        @Field("brand") brand: String,
        @Field("location") location: String,
        @Field("condition") condition: String,
        @Field("min_price") minPrice: String,
        @Field("max_price") maxPrice: String,
        @Field("min_battery") minBattery: String,
    ): rs.kupitelefon.app.data.model.SavedSearchMutationResponse

    @FormUrlEncoded
    @POST("api/mobile_saved_searches.php")
    suspend fun toggleSavedSearchAlert(
        @Header("X-CSRF-Token") csrfHeader: String,
        @Field("_csrf") csrf: String,
        @Field("action") action: String = "toggle_alert",
        @Field("id") id: Int,
        @Field("alert_enabled") alertEnabled: String,
    ): rs.kupitelefon.app.data.model.SavedSearchMutationResponse

    @FormUrlEncoded
    @POST("api/mobile_saved_searches.php")
    suspend fun deleteSavedSearch(
        @Header("X-CSRF-Token") csrfHeader: String,
        @Field("_csrf") csrf: String,
        @Field("action") action: String = "delete",
        @Field("id") id: Int,
    ): rs.kupitelefon.app.data.model.SavedSearchMutationResponse

    @GET("api/mobile_price_estimate.php")
    suspend fun getPriceEstimateBootstrap(): rs.kupitelefon.app.data.model.PriceEstimateBootstrapResponse

    @GET("api/mobile_price_estimate.php")
    suspend fun calculatePriceEstimate(
        @Query("model") modelId: String,
        @Query("storage") storage: String? = null,
        @Query("condition") condition: String = "like",
        @Query("battery") battery: String = "unknown",
        @Query("adj") adj: String? = null,
    ): rs.kupitelefon.app.data.model.PriceEstimateResultResponse

    @GET("api/mobile_notifications.php")
    suspend fun getNotifications(): NotificationsResponse

    @FormUrlEncoded
    @POST("api/mobile_notifications.php")
    suspend fun markAllNotificationsRead(
        @Header("X-CSRF-Token") csrfHeader: String,
        @Field("_csrf") csrf: String,
        @Field("action") action: String = "mark_all_read",
    ): NotificationsResponse

    @FormUrlEncoded
    @POST("api/mobile_notifications.php")
    suspend fun saveNotificationPrefs(
        @Header("X-CSRF-Token") csrfHeader: String,
        @Field("_csrf") csrf: String,
        @Field("action") action: String = "save_prefs",
        @Field("new_ad_alerts_enabled") newAdAlertsEnabled: String,
        @Field("price_drop_alerts_enabled") priceDropAlertsEnabled: String,
        @Field("alert_brands") alertBrands: String,
        @Field("alert_city") alertCity: String,
    ): NotificationsResponse

    @GET("api/mobile_ad_create.php")
    suspend fun getCreateAdBootstrap(): CreateAdBootstrapResponse

    @Multipart
    @POST("api/mobile_ad_create.php")
    suspend fun createAd(
        @Header("X-CSRF-Token") csrfHeader: String,
        @PartMap fields: Map<String, @JvmSuppressWildcards RequestBody>,
        @Part images: List<MultipartBody.Part>,
    ): CreateAdResponse

    @FormUrlEncoded
    @POST("api/push_token.php")
    suspend fun registerPushToken(
        @Header("X-CSRF-Token") csrfHeader: String,
        @Field("_csrf") csrf: String,
        @Field("action") action: String = "register",
        @Field("token") token: String,
        @Field("platform") platform: String = "android",
    ): PushTokenResponse

    @FormUrlEncoded
    @POST("api/push_token.php")
    suspend fun unregisterPushToken(
        @Header("X-CSRF-Token") csrfHeader: String,
        @Field("_csrf") csrf: String,
        @Field("action") action: String = "unregister",
        @Field("token") token: String = "",
    ): PushTokenResponse

    @FormUrlEncoded
    @POST("api/mobile_analytics.php")
    suspend fun trackAnalytics(
        @Field("client_id") clientId: String,
        @Field("screen") screen: String,
        @Field("screen_title") screenTitle: String,
        @Field("event") event: String = "screen_view",
        @Field("app_version") appVersion: String,
    ): PushTokenResponse

    @GET("api/mobile_support.php")
    suspend fun getSupportThread(
        @Query("mark_read") markRead: Int = 1,
    ): SupportThreadResponse

    @FormUrlEncoded
    @POST("api/mobile_support.php")
    suspend fun sendSupportMessage(
        @Header("X-CSRF-Token") csrfHeader: String,
        @Field("_csrf") csrf: String,
        @Field("text") text: String,
        @Field("topic") topic: String = "",
    ): SupportThreadResponse

    @GET("api/mobile_imei.php")
    suspend fun getImeiConfig(): ImeiCheckResponse

    @FormUrlEncoded
    @POST("api/mobile_imei.php")
    suspend fun checkImei(
        @Header("X-CSRF-Token") csrfHeader: String,
        @Field("_csrf") csrf: String,
        @Field("imei") imei: String,
        @Field("services") services: String = "",
    ): ImeiCheckResponse

    @GET("api/mobile_profile.php")
    suspend fun getProfile(): ProfileResponse

    @FormUrlEncoded
    @POST("api/mobile_profile.php")
    suspend fun saveProfileSettings(
        @Header("X-CSRF-Token") csrfHeader: String,
        @Field("_csrf") csrf: String,
        @Field("action") action: String = "update_profile",
        @Field("full_name") fullName: String,
        @Field("phone") phone: String,
        @Field("location") location: String,
        @Field("shop_name") shopName: String,
        @Field("shop_bio") shopBio: String,
    ): ProfileResponse

    @FormUrlEncoded
    @POST("api/mobile_profile.php")
    suspend fun changePassword(
        @Header("X-CSRF-Token") csrfHeader: String,
        @Field("_csrf") csrf: String,
        @Field("action") action: String = "change_password",
        @Field("current_password") currentPassword: String,
        @Field("new_password") newPassword: String,
        @Field("new_password_confirm") newPasswordConfirm: String,
    ): ProfileResponse

    @GET("api/mobile_wallet.php")
    suspend fun getWallet(): WalletResponse

    @FormUrlEncoded
    @POST("api/mobile_wallet.php")
    suspend fun requestCreditDeposit(
        @Header("X-CSRF-Token") csrfHeader: String,
        @Field("_csrf") csrf: String,
        @Field("action") action: String = "request_deposit",
        @Field("amount") amount: Int,
    ): WalletResponse
}
