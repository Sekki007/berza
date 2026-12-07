import Foundation

struct AuthUser: Codable, Identifiable, Equatable {
    let id: Int
    let username: String?
    let name: String?
    let fullName: String?
    let shopName: String?
    let shopSlug: String?
    let shopUrl: String?
    let logoUrl: String?
    let phone: String?
    let phoneDisplay: String?
    let email: String?
    let location: String?
    let isAdmin: Bool?
    let verifiedPhone: Bool?
    let verifiedSeller: Bool?
    let isBusiness: Bool?
    let credits: Int?
    let creditsLabel: String?
    let adsTotal: Int?
    let adsActive: Int?
    let adsSold: Int?
    let totalViews: Int?
    let ratingAvg: Double?
    let ratingCount: Int?
    let memberSince: String?

    enum CodingKeys: String, CodingKey {
        case id, username, name, phone, email, location, credits
        case fullName = "full_name"
        case shopName = "shop_name"
        case shopSlug = "shop_slug"
        case shopUrl = "shop_url"
        case logoUrl = "logo_url"
        case phoneDisplay = "phone_display"
        case isAdmin = "is_admin"
        case verifiedPhone = "verified_phone"
        case verifiedSeller = "verified_seller"
        case isBusiness = "is_business"
        case creditsLabel = "credits_label"
        case adsTotal = "ads_total"
        case adsActive = "ads_active"
        case adsSold = "ads_sold"
        case totalViews = "total_views"
        case ratingAvg = "rating_avg"
        case ratingCount = "rating_count"
        case memberSince = "member_since"
    }

    var displayName: String {
        if let s = shopName, !s.isEmpty { return s }
        if let f = fullName, !f.isEmpty { return f }
        if let n = name, !n.isEmpty { return n }
        return username ?? "Korisnik #\(id)"
    }
}

struct AuthResponse: Codable {
    let ok: Bool?
    let loggedIn: Bool?
    let user: AuthUser?
    let csrf: String?
    let favoritesCount: Int?
    let error: String?
    let message: String?

    enum CodingKeys: String, CodingKey {
        case ok, user, csrf, error, message
        case loggedIn = "logged_in"
        case favoritesCount = "favorites_count"
    }
}

struct AdCard: Codable, Identifiable, Hashable {
    let id: Int
    let title: String?
    let price: String?
    let priceNote: String?
    let location: String?
    let brand: String?
    let model: String?
    let storage: String?
    let conditionState: String?
    let batteryHealth: Int?
    let photoCount: Int?
    let image: String?
    let url: String?
    let listingType: String?
    let isTop: Bool?
    let isSold: Bool?
    let views: Int?
    let relative: String?
    let favorite: Bool?
    let sellerId: Int?
    let sellerName: String?
    let sellerVerified: Bool?
    let description: String?
    let imagesUrls: [String]?
    let contactPhone: String?
    let priceRaw: Int?
    let currency: String?

    enum CodingKeys: String, CodingKey {
        case id, title, price, location, brand, model, storage, image, url, views, relative, favorite, description, currency
        case priceNote = "price_note"
        case conditionState = "condition_state"
        case batteryHealth = "battery_health"
        case photoCount = "photo_count"
        case listingType = "listing_type"
        case isTop = "is_top"
        case isSold = "is_sold"
        case sellerId = "seller_id"
        case sellerName = "seller_name"
        case sellerVerified = "seller_verified"
        case imagesUrls = "images_urls"
        case contactPhone = "contact_phone"
        case priceRaw = "price_raw"
    }

    var safeTitle: String { title ?? "Oglas" }
    var safePrice: String { price ?? "Dogovor" }
    var safeLocation: String { location ?? "" }
    var primaryImageURL: URL? {
        let raw = image ?? imagesUrls?.first
        guard let raw, !raw.isEmpty else { return nil }
        if raw.hasPrefix("http") { return URL(string: raw) }
        return URL(string: "https://kupitelefon.rs" + (raw.hasPrefix("/") ? raw : "/\(raw)"))
    }
}

struct AdsPageResponse: Codable {
    let ok: Bool?
    let items: [AdCard]?
    let page: Int?
    let total: Int?
    let totalPages: Int?
    let hasMore: Bool?
    let csrf: String?
    let error: String?

    enum CodingKeys: String, CodingKey {
        case ok, items, page, total, csrf, error
        case totalPages = "total_pages"
        case hasMore = "has_more"
    }
}

struct AdFact: Codable, Hashable {
    let label: String?
    let value: String?
}

struct SellerInfo: Codable, Hashable {
    let id: Int?
    let name: String?
    let username: String?
    let shopSlug: String?
    let logoUrl: String?
    let location: String?
    let bio: String?
    let phoneDisplay: String?
    let verifiedPhone: Bool?
    let verifiedSeller: Bool?
    let ratingAvg: Double?
    let ratingCount: Int?

    enum CodingKeys: String, CodingKey {
        case id, name, username, location, bio
        case shopSlug = "shop_slug"
        case logoUrl = "logo_url"
        case phoneDisplay = "phone_display"
        case verifiedPhone = "verified_phone"
        case verifiedSeller = "verified_seller"
        case ratingAvg = "rating_avg"
        case ratingCount = "rating_count"
    }
}

struct AdDetail: Codable {
    let id: Int
    let title: String?
    let price: String?
    let priceNote: String?
    let location: String?
    let brand: String?
    let model: String?
    let storage: String?
    let conditionState: String?
    let batteryHealth: Int?
    let image: String?
    let images: [String]?
    let url: String?
    let listingType: String?
    let isTop: Bool?
    let isSold: Bool?
    let views: Int?
    let relative: String?
    let favorite: Bool?
    let description: String?
    let facts: [AdFact]?
    let chips: [String]?
    let seller: SellerInfo?
    let partnerId: Int?
    let contactPhone: String?
    let callUrl: String?
    let viberUrl: String?
    let whatsappUrl: String?
    let similar: [AdCard]?

    enum CodingKeys: String, CodingKey {
        case id, title, price, location, brand, model, storage, image, images, url, views, relative, favorite, description, facts, chips, seller, similar
        case priceNote = "price_note"
        case conditionState = "condition_state"
        case batteryHealth = "battery_health"
        case listingType = "listing_type"
        case isTop = "is_top"
        case isSold = "is_sold"
        case partnerId = "partner_id"
        case contactPhone = "contact_phone"
        case callUrl = "call_url"
        case viberUrl = "viber_url"
        case whatsappUrl = "whatsapp_url"
    }

    var safeTitle: String { title ?? "Oglas" }
    var safePrice: String { price ?? "Dogovor" }
    var safeLocation: String { location ?? "" }
}

struct AdDetailResponse: Codable {
    let ok: Bool?
    let ad: AdDetail?
    let csrf: String?
    let error: String?
}

struct FavoriteToggleResponse: Codable {
    let ok: Bool?
    let adId: Int?
    let favorited: Bool?
    let favorite: Bool?
    let csrf: String?
    let error: String?

    enum CodingKeys: String, CodingKey {
        case ok, favorited, favorite, csrf, error
        case adId = "ad_id"
    }

    var isFavorited: Bool? { favorited ?? favorite }
}

struct FavoritesResponse: Codable {
    let ok: Bool?
    let items: [AdCard]?
    let csrf: String?
    let error: String?
}

// MARK: - Poruke

struct MessageThread: Codable, Identifiable, Hashable {
    let key: String
    let adId: Int?
    let partnerId: Int?
    let partnerName: String?
    let adTitle: String?
    let lastBody: String?
    let lastAt: String?
    let relative: String?
    let unread: Int?
    let total: Int?

    var id: String { key }

    enum CodingKeys: String, CodingKey {
        case key, relative, unread, total
        case adId = "ad_id"
        case partnerId = "partner_id"
        case partnerName = "partner_name"
        case adTitle = "ad_title"
        case lastBody = "last_body"
        case lastAt = "last_at"
    }
}

struct ThreadsResponse: Codable {
    let ok: Bool?
    let unread: Int?
    let unreadNotifications: Int?
    let threads: [MessageThread]?
    let error: String?

    enum CodingKeys: String, CodingKey {
        case ok, unread, threads, error
        case unreadNotifications = "unread_notifications"
    }
}

struct ChatMessage: Codable, Identifiable, Hashable {
    let id: Int
    let adId: Int?
    let fromUserId: Int?
    let toUserId: Int?
    let body: String?
    let createdAt: String?
    let relative: String?
    let mine: Bool?

    enum CodingKeys: String, CodingKey {
        case id, body, relative, mine
        case adId = "ad_id"
        case fromUserId = "from_user_id"
        case toUserId = "to_user_id"
        case createdAt = "created_at"
    }
}

struct ThreadMessagesResponse: Codable {
    let ok: Bool?
    let messages: [ChatMessage]?
    let unread: Int?
    let lastId: Int?
    let error: String?

    enum CodingKeys: String, CodingKey {
        case ok, messages, unread, error
        case lastId = "last_id"
    }
}

struct SendMessageResponse: Codable {
    let ok: Bool?
    let message: ChatMessage?
    let unread: Int?
    let error: String?
}

// MARK: - Live Chat Podrška

struct SupportMessage: Codable, Identifiable, Hashable {
    let id: Int
    let sender: String?
    let text: String?
    let createdAt: String?

    enum CodingKeys: String, CodingKey {
        case id, sender, text
        case createdAt = "created_at"
    }
}

struct SupportThread: Codable {
    let userId: Int?
    let userName: String?
    let topic: String?
    let status: String?
    let unreadForUser: Int?
    let updatedAt: String?
    let messages: [SupportMessage]?

    enum CodingKeys: String, CodingKey {
        case topic, status, messages
        case userId = "user_id"
        case userName = "user_name"
        case unreadForUser = "unread_for_user"
        case updatedAt = "updated_at"
    }
}

struct SupportThreadResponse: Codable {
    let ok: Bool?
    let thread: SupportThread?
    let csrf: String?
    let error: String?
}

// MARK: - IMEI Provera

struct ImeiServiceItem: Codable, Identifiable, Hashable {
    let key: String
    let label: String?
    let credits: Int?
    let din: Int?

    var id: String { key }
    var safeLabel: String { label ?? key }
    var priceLabel: String {
        if let din, din > 0 { return "\(din) din" }
        return "\(credits ?? 0) kr"
    }
}

struct ImeiBasicResult: Codable {
    let brand: String?
    let name: String?
    let model: String?
    let tac: String?
}

struct ImeiCheckResponse: Codable {
    let ok: Bool?
    let imei: String?
    let services: [ImeiServiceItem]?
    let freeRemaining: Int?
    let userCredits: Int?
    let dhruReady: Bool?
    let result: ImeiBasicResult?
    let extended: [String: String]?
    let extendedError: String?
    let billingInfo: String?
    let csrf: String?
    let error: String?

    enum CodingKeys: String, CodingKey {
        case ok, imei, services, result, extended, csrf, error
        case freeRemaining = "free_remaining"
        case userCredits = "user_credits"
        case dhruReady = "dhru_ready"
        case extendedError = "extended_error"
        case billingInfo = "billing_info"
    }
}

// MARK: - Profil

struct UserProfileData: Codable {
    let id: Int?
    let username: String?
    let fullName: String?
    let email: String?
    let phone: String?
    let location: String?
    let accountType: String?
    let shopName: String?
    let shopBio: String?
    let shopSlug: String?

    enum CodingKeys: String, CodingKey {
        case id, username, email, phone, location
        case fullName = "full_name"
        case accountType = "account_type"
        case shopName = "shop_name"
        case shopBio = "shop_bio"
        case shopSlug = "shop_slug"
    }
}

struct ProfileResponse: Codable {
    let ok: Bool?
    let profile: UserProfileData?
    let cities: [String]?
    let message: String?
    let csrf: String?
    let error: String?
}

// MARK: - Novčanik / Krediti

struct WalletTransaction: Codable, Identifiable {
    let id: Int
    let amount: Int?
    let balanceAfter: Int?
    let type: String?
    let note: String?
    let createdAt: String?

    enum CodingKeys: String, CodingKey {
        case id, amount, type, note
        case balanceAfter = "balance_after"
        case createdAt = "created_at"
    }
}

struct WalletDeposit: Codable, Identifiable {
    let id: Int
    let amount: Int?
    let status: String?
    let reference: String?
    let createdAt: String?

    enum CodingKeys: String, CodingKey {
        case id, amount, status, reference
        case createdAt = "created_at"
    }
}

struct WalletResponse: Codable {
    let ok: Bool?
    let creditsEnabled: Bool?
    let balance: Int?
    let currencyLabel: String?
    let topupAmounts: [Int]?
    let paymentInfo: String?
    let transactions: [WalletTransaction]?
    let deposits: [WalletDeposit]?
    let message: String?
    let csrf: String?
    let error: String?

    enum CodingKeys: String, CodingKey {
        case ok, balance, transactions, deposits, message, csrf, error
        case creditsEnabled = "credits_enabled"
        case currencyLabel = "currency_label"
        case topupAmounts = "topup_amounts"
        case paymentInfo = "payment_info"
    }
}

// MARK: - Obaveštenja

struct AppNotification: Codable, Identifiable {
    let id: Int
    let type: String?
    let title: String?
    let body: String?
    let link: String?
    let isRead: Bool?
    let relative: String?

    enum CodingKeys: String, CodingKey {
        case id, type, title, body, link, relative
        case isRead = "is_read"
    }
}

struct NotificationsResponse: Codable {
    let ok: Bool?
    let items: [AppNotification]?
    let unread: Int?
    let csrf: String?
    let error: String?
}

// MARK: - Registracija

struct RegisterResponse: Codable {
    let ok: Bool?
    let loggedIn: Bool?
    let phoneVerifyRequired: Bool?
    let otpSent: Bool?
    let userId: Int?
    let phone: String?
    let csrf: String?
    let error: String?
    let message: String?

    enum CodingKeys: String, CodingKey {
        case ok, phone, csrf, error, message
        case loggedIn = "logged_in"
        case phoneVerifyRequired = "phone_verify_required"
        case otpSent = "otp_sent"
        case userId = "user_id"
    }
}

// MARK: - Moji oglasi

struct MyAdsCounts: Codable {
    let all: Int?
    let active: Int?
    let sold: Int?
    let inactive: Int?
    let totalViews: Int?

    enum CodingKeys: String, CodingKey {
        case all, active, sold, inactive
        case totalViews = "total_views"
    }
}

struct MyAdsResponse: Codable {
    let ok: Bool?
    let items: [AdCard]?
    let counts: MyAdsCounts?
    let renewalCredits: Int?
    let userCredits: Int?
    let csrf: String?
    let error: String?

    enum CodingKeys: String, CodingKey {
        case ok, items, counts, csrf, error
        case renewalCredits = "renewal_credits"
        case userCredits = "user_credits"
    }
}

struct ToggleSoldResponse: Codable {
    let ok: Bool?
    let sold: Bool?
    let csrf: String?
    let error: String?
}

struct ToggleActiveResponse: Codable {
    let ok: Bool?
    let active: Bool?
    let csrf: String?
    let message: String?
    let error: String?
}

struct RenewAdResponse: Codable {
    let ok: Bool?
    let cost: Int?
    let userCredits: Int?
    let csrf: String?
    let message: String?
    let error: String?

    enum CodingKeys: String, CodingKey {
        case ok, cost, csrf, message, error
        case userCredits = "user_credits"
    }
}

struct DeleteAdResponse: Codable {
    let ok: Bool?
    let deleted: Bool?
    let csrf: String?
    let message: String?
    let error: String?
}

// MARK: - Objava oglasa

struct CatalogVariant: Codable, Identifiable, Hashable {
    let id: String
    let storage: String?
}

struct CatalogModel: Codable, Identifiable, Hashable {
    let id: String
    let brand: String?
    let name: String?
    let label: String?
    let variants: [CatalogVariant]?
    let colors: [String]?
    let ram: String?
    let deviceType: String?

    enum CodingKeys: String, CodingKey {
        case id, brand, name, label, variants, colors, ram
        case deviceType = "device_type"
    }

    var displayLabel: String {
        if let l = label, !l.isEmpty { return l }
        return [brand, name].compactMap { $0 }.filter { !$0.isEmpty }.joined(separator: " ")
    }
}

struct PartsKindOption: Codable, Identifiable, Hashable {
    let key: String
    let label: String?
    let categoryGroup: String?
    let equipmentType: String?

    var id: String { key }
    var safeLabel: String { label ?? key }

    enum CodingKeys: String, CodingKey {
        case key, label
        case categoryGroup = "category_group"
        case equipmentType = "equipment_type"
    }
}

struct CreateAdBootstrapResponse: Codable {
    let ok: Bool?
    let csrf: String?
    let adSubmitToken: String?
    let brands: [String]?
    let cities: [String]?
    let storages: [String]?
    let ramOptions: [String]?
    let conditions: [String]?
    let partsConditions: [String]?
    let simStatuses: [String]?
    let originalityOptions: [String]?
    let partsKinds: [PartsKindOption]?
    let serviceTypes: [KeyLabelOption]?
    let catalog: [CatalogModel]?
    let dbModels: [CatalogModel]?
    let userPhone: String?
    let userLocation: String?
    let error: String?

    enum CodingKeys: String, CodingKey {
        case ok, csrf, brands, cities, storages, conditions, catalog, error
        case adSubmitToken = "ad_submit_token"
        case ramOptions = "ram_options"
        case partsConditions = "parts_conditions"
        case simStatuses = "sim_statuses"
        case originalityOptions = "originality_options"
        case partsKinds = "parts_kinds"
        case serviceTypes = "service_types"
        case dbModels = "db_models"
        case userPhone = "user_phone"
        case userLocation = "user_location"
    }
}

struct CreateAdResponse: Codable {
    let ok: Bool?
    let adId: Int?
    let ad: AdCard?
    let csrf: String?
    let adSubmitToken: String?
    let error: String?
    let message: String?

    enum CodingKeys: String, CodingKey {
        case ok, ad, csrf, error, message
        case adId = "ad_id"
        case adSubmitToken = "ad_submit_token"
    }
}

// MARK: - Izlog prodavca (Shop)

struct ShopCounts: Codable {
    let all: Int?
    let telefon: Int?
    let delovi: Int?
    let servis: Int?
}

struct ShopCategoryItem: Codable, Identifiable {
    let id: String
    let slug: String?
    let name: String?
    let count: Int?
}

struct ShopResponse: Codable {
    let ok: Bool?
    let seller: SellerInfo?
    let counts: ShopCounts?
    let brands: [String]?
    let shopCategories: [ShopCategoryItem]?
    let items: [AdCard]?
    let page: Int?
    let total: Int?
    let hasMore: Bool?
    let csrf: String?
    let error: String?

    enum CodingKeys: String, CodingKey {
        case ok, seller, counts, brands, items, page, total, csrf, error
        case shopCategories = "shop_categories"
        case hasMore = "has_more"
    }
}

// MARK: - Sačuvane pretrage

struct SavedSearchItem: Codable, Identifiable {
    let id: Int
    let name: String?
    let summary: String?
    let alertEnabled: Bool?
    let matchCount: Int?
    let q: String?
    let type: String?
    let brand: String?
    let location: String?
    let condition: String?
    let minPrice: String?
    let maxPrice: String?
    let minBattery: String?
    let relative: String?

    enum CodingKeys: String, CodingKey {
        case id, name, summary, q, type, brand, location, condition, relative
        case alertEnabled = "alert_enabled"
        case matchCount = "match_count"
        case minPrice = "min_price"
        case maxPrice = "max_price"
        case minBattery = "min_battery"
    }
}

struct SavedSearchesResponse: Codable {
    let ok: Bool?
    let items: [SavedSearchItem]?
    let csrf: String?
    let error: String?
}

struct SavedSearchMutationResponse: Codable {
    let ok: Bool?
    let alertEnabled: Bool?
    let deleted: Bool?
    let csrf: String?
    let message: String?
    let error: String?

    enum CodingKeys: String, CodingKey {
        case ok, deleted, csrf, message, error
        case alertEnabled = "alert_enabled"
    }
}

// MARK: - Procena cene telefona

struct KeyLabelOption: Codable, Identifiable, Hashable {
    let key: String
    let label: String?
    var id: String { key }
    var safeLabel: String { label ?? key }
}

struct PriceEstimateModelOption: Codable, Identifiable, Hashable {
    let id: String
    let brand: String?
    let name: String?
    let label: String?
    let count: Int?
    let storages: [String]?
    var safeLabel: String { label ?? name ?? id }
}

struct PriceEstimateAdjustment: Codable, Identifiable, Hashable {
    let key: String
    let label: String?
    let group: String?
    let pct: Int?
    var id: String { key }
    var safeLabel: String { label ?? key }
}

struct PriceEstimateBootstrapResponse: Codable {
    let ok: Bool?
    let models: [PriceEstimateModelOption]?
    let conditions: [KeyLabelOption]?
    let batteryBands: [KeyLabelOption]?
    let adjustments: [PriceEstimateAdjustment]?

    enum CodingKeys: String, CodingKey {
        case ok, models, conditions, adjustments
        case batteryBands = "battery_bands"
    }
}

struct PriceEstimateLine: Codable, Hashable {
    let label: String?
    let value: String?
}

struct PriceEstimateResultResponse: Codable {
    let ok: Bool?
    let modelLabel: String?
    let storage: String?
    let value: Int?
    let low: Int?
    let high: Int?
    let quickSale: Int?
    let count: Int?
    let confidence: String?
    let lines: [PriceEstimateLine]?
    let similar: [AdCard]?
    let reason: String?
    let message: String?

    enum CodingKeys: String, CodingKey {
        case ok, storage, value, low, high, count, confidence, lines, similar, reason, message
        case modelLabel = "model_label"
        case quickSale = "quick_sale"
    }
}

// MARK: - Notification Prefs & Quick Edit

struct NotificationPrefs: Codable {
    let newAdAlertsEnabled: Bool?
    let priceDropAlertsEnabled: Bool?
    let alertBrands: [String]?
    let alertCity: String?

    enum CodingKeys: String, CodingKey {
        case newAdAlertsEnabled = "new_ad_alerts_enabled"
        case priceDropAlertsEnabled = "price_drop_alerts_enabled"
        case alertBrands = "alert_brands"
        case alertCity = "alert_city"
    }
}

struct NotificationsFullResponse: Codable {
    let ok: Bool?
    let items: [AppNotification]?
    let unread: Int?
    let prefs: NotificationPrefs?
    let availableBrands: [String]?
    let message: String?
    let csrf: String?
    let error: String?

    enum CodingKeys: String, CodingKey {
        case ok, items, unread, prefs, message, csrf, error
        case availableBrands = "available_brands"
    }
}

struct QuickEditAdResponse: Codable {
    let ok: Bool?
    let ad: AdCard?
    let csrf: String?
    let message: String?
    let error: String?
}
