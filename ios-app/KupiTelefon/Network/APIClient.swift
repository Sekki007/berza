import Foundation

enum APIError: LocalizedError {
    case invalidURL
    case server(String)
    case decoding

    var errorDescription: String? {
        switch self {
        case .invalidURL:
            return "Neispravan URL servera."
        case .server(let msg):
            return msg
        case .decoding:
            return "Greška pri čitanju odgovora sa servera."
        }
    }
}

final class APIClient {
    static let shared = APIClient()

    private let baseURL = "https://kupitelefon.rs/"
    private let session: URLSession
    private(set) var csrfToken: String = ""

    private init() {
        let config = URLSessionConfiguration.default
        config.httpCookieStorage = HTTPCookieStorage.shared
        config.httpCookieAcceptPolicy = .always
        config.httpShouldSetCookies = true
        config.timeoutIntervalForRequest = 20
        self.session = URLSession(configuration: config)
    }

    private func makeURL(_ path: String, query: [String: String?] = [:]) throws -> URL {
        guard var components = URLComponents(string: baseURL + path) else {
            throw APIError.invalidURL
        }
        let items = query.compactMap { key, value -> URLQueryItem? in
            guard let value, !value.isEmpty else { return nil }
            return URLQueryItem(name: key, value: value)
        }
        if !items.isEmpty {
            components.queryItems = items
        }
        guard let url = components.url else {
            throw APIError.invalidURL
        }
        return url
    }

    private func formEncodedBody(_ params: [String: String]) -> Data? {
        var components = URLComponents()
        components.queryItems = params.map { URLQueryItem(name: $0.key, value: $0.value) }
        return components.percentEncodedQuery?.data(using: .utf8)
    }

    private func get<T: Decodable>(_ path: String, query: [String: String?] = [:]) async throws -> T {
        let url = try makeURL(path, query: query)
        var request = URLRequest(url: url)
        request.httpMethod = "GET"
        request.setValue("application/json", forHTTPHeaderField: "Accept")
        let (data, _) = try await session.data(for: request)
        return try decodeResponse(data)
    }

    private func post<T: Decodable>(_ path: String, params: [String: String]) async throws -> T {
        if csrfToken.isEmpty {
            _ = try? await bootstrapAuth()
        }
        let url = try makeURL(path)
        var request = URLRequest(url: url)
        request.httpMethod = "POST"
        request.setValue("application/x-www-form-urlencoded; charset=utf-8", forHTTPHeaderField: "Content-Type")
        request.setValue("application/json", forHTTPHeaderField: "Accept")
        if !csrfToken.isEmpty {
            request.setValue(csrfToken, forHTTPHeaderField: "X-CSRF-Token")
        }
        var merged = params
        if !csrfToken.isEmpty {
            merged["_csrf"] = csrfToken
        }
        request.httpBody = formEncodedBody(merged)
        let (data, _) = try await session.data(for: request)
        return try decodeResponse(data)
    }

    private func decodeResponse<T: Decodable>(_ data: Data) throws -> T {
        let decoder = JSONDecoder()
        do {
            return try decoder.decode(T.self, from: data)
        } catch {
            if let raw = try? JSONSerialization.jsonObject(with: data) as? [String: Any],
               let errMsg = raw["error"] as? String, !errMsg.isEmpty {
                throw APIError.server(errMsg)
            }
            throw APIError.decoding
        }
    }

    // MARK: - Auth

    func bootstrapAuth() async throws -> AuthResponse {
        let res: AuthResponse = try await get("api/mobile_auth.php", query: ["action": "status"])
        if let token = res.csrf, !token.isEmpty { csrfToken = token }
        return res
    }

    func login(identity: String, password: String) async throws -> AuthResponse {
        let res: AuthResponse = try await post("api/mobile_auth.php", params: [
            "action": "login",
            "username": identity,
            "password": password,
            "remember_me": "1"
        ])
        if let token = res.csrf, !token.isEmpty { csrfToken = token }
        if res.ok != true {
            throw APIError.server(res.error ?? "Prijava nije uspela.")
        }
        return res
    }

    func logout() async throws -> AuthResponse {
        let res: AuthResponse = try await post("api/mobile_auth.php", params: ["action": "logout"])
        if let token = res.csrf, !token.isEmpty { csrfToken = token }
        return res
    }

    // MARK: - Ads & Filters

    func getAds(
        page: Int = 1,
        query: String? = nil,
        type: String? = nil,
        listingType: String? = nil,
        brand: String? = nil,
        location: String? = nil,
        condition: String? = nil,
        minPrice: String? = nil,
        maxPrice: String? = nil,
        minBattery: String? = nil,
        sort: String = "newest"
    ) async throws -> AdsPageResponse {
        let res: AdsPageResponse = try await get("api/mobile_ads.php", query: [
            "page": String(page),
            "per_page": "24",
            "q": query,
            "type": type,
            "listing_type": listingType,
            "brand": brand,
            "location": location,
            "condition": condition,
            "min_price": minPrice,
            "max_price": maxPrice,
            "min_battery": minBattery,
            "sort": sort
        ])
        if let token = res.csrf, !token.isEmpty { csrfToken = token }
        return res
    }

    func getAdDetail(id: Int) async throws -> AdDetailResponse {
        let res: AdDetailResponse = try await get("api/mobile_ads.php", query: ["id": String(id)])
        if let token = res.csrf, !token.isEmpty { csrfToken = token }
        return res
    }

    // MARK: - Shop

    func getShop(sellerId: Int? = nil, slug: String? = nil, type: String? = nil, query: String? = nil, page: Int = 1) async throws -> ShopResponse {
        let res: ShopResponse = try await get("api/mobile_shop.php", query: [
            "seller_id": sellerId.map(String.init),
            "u": slug,
            "type": type,
            "q": query,
            "page": String(page)
        ])
        if let token = res.csrf, !token.isEmpty { csrfToken = token }
        return res
    }

    // MARK: - Favorites

    func getFavorites() async throws -> FavoritesResponse {
        let res: FavoritesResponse = try await get("api/mobile_favorites.php")
        if let token = res.csrf, !token.isEmpty { csrfToken = token }
        return res
    }

    func toggleFavorite(adId: Int) async throws -> FavoriteToggleResponse {
        let res: FavoriteToggleResponse = try await post("api/mobile_favorites.php", params: [
            "ad_id": String(adId)
        ])
        if let token = res.csrf, !token.isEmpty { csrfToken = token }
        return res
    }

    // MARK: - Messages (fixed action=thread, ad, with)

    func getThreads() async throws -> ThreadsResponse {
        try await get("api/messages.php", query: ["action": "threads"])
    }

    func getMessages(adId: Int, partnerId: Int) async throws -> ThreadMessagesResponse {
        try await get("api/messages.php", query: [
            "action": "thread",
            "ad": String(adId),
            "with": String(partnerId)
        ])
    }

    func sendMessage(adId: Int, toUserId: Int, message: String) async throws -> SendMessageResponse {
        let res: SendMessageResponse = try await post("api/messages.php", params: [
            "action": "send",
            "ad_id": String(adId),
            "to_user_id": String(toUserId),
            "message": message
        ])
        if res.ok != true {
            throw APIError.server(res.error ?? "Slanje poruke nije uspelo.")
        }
        return res
    }

    // MARK: - Saved Searches

    func getSavedSearches() async throws -> SavedSearchesResponse {
        let res: SavedSearchesResponse = try await get("api/mobile_saved_searches.php")
        if let token = res.csrf, !token.isEmpty { csrfToken = token }
        return res
    }

    func createSavedSearch(name: String, query: String, type: String, listingType: String, brand: String, location: String, condition: String, minPrice: String, maxPrice: String, minBattery: String) async throws -> SavedSearchMutationResponse {
        let res: SavedSearchMutationResponse = try await post("api/mobile_saved_searches.php", params: [
            "action": "create",
            "name": name,
            "q": query,
            "type": type,
            "listing_type": listingType,
            "brand": brand,
            "location": location,
            "condition": condition,
            "min_price": minPrice,
            "max_price": maxPrice,
            "min_battery": minBattery
        ])
        if let token = res.csrf, !token.isEmpty { csrfToken = token }
        if res.ok != true {
            throw APIError.server(res.error ?? res.message ?? "Čuvanje pretrage nije uspelo.")
        }
        return res
    }

    func toggleSavedSearchAlert(id: Int, enabled: Bool) async throws -> SavedSearchMutationResponse {
        let res: SavedSearchMutationResponse = try await post("api/mobile_saved_searches.php", params: [
            "action": "toggle_alert",
            "id": String(id),
            "alert_enabled": enabled ? "1" : "0"
        ])
        if let token = res.csrf, !token.isEmpty { csrfToken = token }
        return res
    }

    func deleteSavedSearch(id: Int) async throws -> SavedSearchMutationResponse {
        let res: SavedSearchMutationResponse = try await post("api/mobile_saved_searches.php", params: [
            "action": "delete",
            "id": String(id)
        ])
        if let token = res.csrf, !token.isEmpty { csrfToken = token }
        return res
    }

    // MARK: - Price Estimate

    func getPriceEstimateBootstrap() async throws -> PriceEstimateBootstrapResponse {
        try await get("api/mobile_price_estimate.php")
    }

    func calculatePriceEstimate(modelId: String, storage: String, condition: String, battery: String, adjustments: [String]) async throws -> PriceEstimateResultResponse {
        try await get("api/mobile_price_estimate.php", query: [
            "model": modelId,
            "storage": storage.isEmpty ? nil : storage,
            "condition": condition,
            "battery": battery,
            "adj": adjustments.isEmpty ? nil : adjustments.joined(separator: ",")
        ])
    }

    // MARK: - Support Chat

    func getSupportThread(markRead: Int = 1) async throws -> SupportThreadResponse {
        let res: SupportThreadResponse = try await get("api/mobile_support.php", query: ["mark_read": String(markRead)])
        if let token = res.csrf, !token.isEmpty { csrfToken = token }
        return res
    }

    func sendSupportMessage(text: String, topic: String) async throws -> SupportThreadResponse {
        let res: SupportThreadResponse = try await post("api/mobile_support.php", params: [
            "text": text,
            "topic": topic
        ])
        if let token = res.csrf, !token.isEmpty { csrfToken = token }
        if res.ok != true {
            throw APIError.server(res.error ?? "Slanje poruke podršci nije uspelo.")
        }
        return res
    }

    // MARK: - IMEI

    func getImeiConfig() async throws -> ImeiCheckResponse {
        let res: ImeiCheckResponse = try await get("api/mobile_imei.php")
        if let token = res.csrf, !token.isEmpty { csrfToken = token }
        return res
    }

    func checkImei(imei: String, services: [String]) async throws -> ImeiCheckResponse {
        let res: ImeiCheckResponse = try await post("api/mobile_imei.php", params: [
            "imei": imei,
            "services": services.joined(separator: ",")
        ])
        if let token = res.csrf, !token.isEmpty { csrfToken = token }
        if res.ok != true {
            throw APIError.server(res.error ?? "IMEI provera nije uspela.")
        }
        return res
    }

    // MARK: - Profile

    func getProfile() async throws -> ProfileResponse {
        let res: ProfileResponse = try await get("api/mobile_profile.php")
        if let token = res.csrf, !token.isEmpty { csrfToken = token }
        return res
    }

    func saveProfile(fullName: String, phone: String, location: String, shopName: String, shopBio: String) async throws -> ProfileResponse {
        let res: ProfileResponse = try await post("api/mobile_profile.php", params: [
            "action": "update_profile",
            "full_name": fullName,
            "phone": phone,
            "location": location,
            "shop_name": shopName,
            "shop_bio": shopBio
        ])
        if let token = res.csrf, !token.isEmpty { csrfToken = token }
        if res.ok != true {
            throw APIError.server(res.error ?? "Čuvanje profila nije uspelo.")
        }
        return res
    }

    func changePassword(currentPassword: String, newPassword: String, confirmPassword: String) async throws -> ProfileResponse {
        let res: ProfileResponse = try await post("api/mobile_profile.php", params: [
            "action": "change_password",
            "current_password": currentPassword,
            "new_password": newPassword,
            "new_password_confirm": confirmPassword
        ])
        if let token = res.csrf, !token.isEmpty { csrfToken = token }
        if res.ok != true {
            throw APIError.server(res.error ?? "Promena lozinke nije uspela.")
        }
        return res
    }

    // MARK: - Wallet

    func getWallet() async throws -> WalletResponse {
        let res: WalletResponse = try await get("api/mobile_wallet.php")
        if let token = res.csrf, !token.isEmpty { csrfToken = token }
        return res
    }

    func requestCreditDeposit(amount: Int) async throws -> WalletResponse {
        let res: WalletResponse = try await post("api/mobile_wallet.php", params: [
            "action": "request_deposit",
            "amount": String(amount)
        ])
        if let token = res.csrf, !token.isEmpty { csrfToken = token }
        if res.ok != true {
            throw APIError.server(res.error ?? "Zahtev za dopunu nije uspeo.")
        }
        return res
    }

    // MARK: - Notifications

    func getNotifications() async throws -> NotificationsFullResponse {
        let res: NotificationsFullResponse = try await get("api/mobile_notifications.php")
        if let token = res.csrf, !token.isEmpty { csrfToken = token }
        return res
    }

    func markAllNotificationsRead() async throws {
        let _: NotificationsFullResponse = try await post("api/mobile_notifications.php", params: [
            "action": "mark_all_read"
        ])
    }

    func saveNotificationPrefs(newAdAlerts: Bool, priceDropAlerts: Bool, brands: [String], city: String) async throws -> NotificationsFullResponse {
        let res: NotificationsFullResponse = try await post("api/mobile_notifications.php", params: [
            "action": "save_prefs",
            "new_ad_alerts_enabled": newAdAlerts ? "1" : "0",
            "price_drop_alerts_enabled": priceDropAlerts ? "1" : "0",
            "alert_brands": brands.joined(separator: ","),
            "alert_city": city
        ])
        if let token = res.csrf, !token.isEmpty { csrfToken = token }
        return res
    }

    // MARK: - Register

    func register(fullName: String, username: String, phone: String, email: String, password: String) async throws -> RegisterResponse {
        let res: RegisterResponse = try await post("api/mobile_register.php", params: [
            "action": "register",
            "full_name": fullName,
            "username": username,
            "phone": phone,
            "email": email,
            "password": password,
            "accept_terms": "1"
        ])
        if let token = res.csrf, !token.isEmpty { csrfToken = token }
        if res.ok != true {
            throw APIError.server(res.error ?? "Registracija nije uspela.")
        }
        return res
    }

    func verifyRegistrationCode(userId: Int, code: String) async throws -> RegisterResponse {
        let res: RegisterResponse = try await post("api/mobile_register.php", params: [
            "action": "verify",
            "user_id": String(userId),
            "code": code
        ])
        if let token = res.csrf, !token.isEmpty { csrfToken = token }
        if res.ok != true {
            throw APIError.server(res.error ?? "Kod nije ispravan.")
        }
        return res
    }

    // MARK: - My Ads

    func getMyAds(filter: String = "all") async throws -> MyAdsResponse {
        let res: MyAdsResponse = try await get("api/mobile_my_ads.php", query: ["filter": filter])
        if let token = res.csrf, !token.isEmpty { csrfToken = token }
        return res
    }

    func quickEditAd(adId: Int, title: String, price: String, priceType: String, currency: String, conditionState: String, description: String) async throws -> QuickEditAdResponse {
        let res: QuickEditAdResponse = try await post("api/mobile_my_ads.php", params: [
            "action": "quick_edit",
            "ad_id": String(adId),
            "title": title,
            "price": price,
            "price_type": priceType,
            "currency": currency,
            "condition_state": conditionState,
            "description": description
        ])
        if let token = res.csrf, !token.isEmpty { csrfToken = token }
        if res.ok != true {
            throw APIError.server(res.error ?? "Izmena oglasa nije uspela.")
        }
        return res
    }

    func toggleAdSold(adId: Int) async throws -> ToggleSoldResponse {
        let res: ToggleSoldResponse = try await post("api/mobile_my_ads.php", params: [
            "action": "toggle_sold",
            "ad_id": String(adId)
        ])
        if let token = res.csrf, !token.isEmpty { csrfToken = token }
        return res
    }

    func toggleAdActive(adId: Int) async throws -> ToggleActiveResponse {
        let res: ToggleActiveResponse = try await post("api/mobile_my_ads.php", params: [
            "action": "toggle_active",
            "ad_id": String(adId)
        ])
        if let token = res.csrf, !token.isEmpty { csrfToken = token }
        return res
    }

    func renewAd(adId: Int) async throws -> RenewAdResponse {
        let res: RenewAdResponse = try await post("api/mobile_my_ads.php", params: [
            "action": "renew",
            "ad_id": String(adId)
        ])
        if let token = res.csrf, !token.isEmpty { csrfToken = token }
        if res.ok != true {
            throw APIError.server(res.error ?? "Obnova oglasa nije uspela.")
        }
        return res
    }

    func deleteAd(adId: Int) async throws -> DeleteAdResponse {
        let res: DeleteAdResponse = try await post("api/mobile_my_ads.php", params: [
            "action": "delete",
            "ad_id": String(adId)
        ])
        if let token = res.csrf, !token.isEmpty { csrfToken = token }
        return res
    }

    // MARK: - Create Ad (Multipart)

    func getCreateAdBootstrap() async throws -> CreateAdBootstrapResponse {
        let res: CreateAdBootstrapResponse = try await get("api/mobile_ad_create.php")
        if let token = res.csrf, !token.isEmpty { csrfToken = token }
        return res
    }

    func createAd(fields: [String: String], imageDataList: [Data]) async throws -> CreateAdResponse {
        if csrfToken.isEmpty {
            _ = try? await bootstrapAuth()
        }
        let url = try makeURL("api/mobile_ad_create.php")
        let boundary = "Boundary-\(UUID().uuidString)"
        var request = URLRequest(url: url)
        request.httpMethod = "POST"
        request.setValue("multipart/form-data; boundary=\(boundary)", forHTTPHeaderField: "Content-Type")
        request.setValue("application/json", forHTTPHeaderField: "Accept")
        if !csrfToken.isEmpty {
            request.setValue(csrfToken, forHTTPHeaderField: "X-CSRF-Token")
        }

        var body = Data()
        var merged = fields
        if !csrfToken.isEmpty {
            merged["_csrf"] = csrfToken
        }
        for (key, value) in merged {
            body.append("--\(boundary)\r\n".data(using: .utf8)!)
            body.append("Content-Disposition: form-data; name=\"\(key)\"\r\n\r\n".data(using: .utf8)!)
            body.append("\(value)\r\n".data(using: .utf8)!)
        }
        for (idx, imgData) in imageDataList.enumerated() {
            body.append("--\(boundary)\r\n".data(using: .utf8)!)
            body.append("Content-Disposition: form-data; name=\"images[]\"; filename=\"photo_\(idx).jpg\"\r\n".data(using: .utf8)!)
            body.append("Content-Type: image/jpeg\r\n\r\n".data(using: .utf8)!)
            body.append(imgData)
            body.append("\r\n".data(using: .utf8)!)
        }
        body.append("--\(boundary)--\r\n".data(using: .utf8)!)
        request.httpBody = body

        let (data, _) = try await session.data(for: request)
        let res: CreateAdResponse = try decodeResponse(data)
        if let token = res.csrf, !token.isEmpty { csrfToken = token }
        if res.ok != true {
            throw APIError.server(res.error ?? "Objava oglasa nije uspela.")
        }
        return res
    }
}
