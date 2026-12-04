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
            merged["csrf_token"] = csrfToken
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
        let res: AuthResponse = try await get("api/mobile_auth.php", query: ["action": "me"])
        if let token = res.csrf, !token.isEmpty { csrfToken = token }
        return res
    }

    func login(identity: String, password: String) async throws -> AuthResponse {
        let res: AuthResponse = try await post("api/mobile_auth.php", params: [
            "action": "login",
            "identity": identity,
            "password": password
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

    // MARK: - Ads

    func getAds(page: Int = 1, query: String? = nil, listingType: String? = nil, sort: String = "newest") async throws -> AdsPageResponse {
        let res: AdsPageResponse = try await get("api/mobile_ads.php", query: [
            "page": String(page),
            "per_page": "24",
            "q": query,
            "listing_type": listingType,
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

    // MARK: - Favorites

    func getFavorites() async throws -> FavoritesResponse {
        let res: FavoritesResponse = try await get("api/mobile_favorites.php")
        if let token = res.csrf, !token.isEmpty { csrfToken = token }
        return res
    }

    func toggleFavorite(adId: Int) async throws -> FavoriteToggleResponse {
        let res: FavoriteToggleResponse = try await post("api/mobile_favorites.php", params: [
            "action": "toggle",
            "ad_id": String(adId)
        ])
        if let token = res.csrf, !token.isEmpty { csrfToken = token }
        return res
    }
}
