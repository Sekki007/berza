import Foundation

struct AuthUser: Codable, Identifiable, Equatable {
    let id: Int
    let username: String?
    let name: String?
    let fullName: String?
    let shopName: String?
    let shopSlug: String?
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

    enum CodingKeys: String, CodingKey {
        case id, username, name, phone, email, location, credits
        case fullName = "full_name"
        case shopName = "shop_name"
        case shopSlug = "shop_slug"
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

    enum CodingKeys: String, CodingKey {
        case id, title, price, location, brand, model, storage, image, url, views, relative, favorite, description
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

struct AdDetailResponse: Codable {
    let ok: Bool?
    let ad: AdCard?
    let facts: [AdFact]?
    let images: [String]?
    let csrf: String?
    let error: String?
}

struct FavoriteToggleResponse: Codable {
    let ok: Bool?
    let favorite: Bool?
    let count: Int?
    let csrf: String?
    let error: String?
}

struct FavoritesResponse: Codable {
    let ok: Bool?
    let items: [AdCard]?
    let csrf: String?
    let error: String?
}
