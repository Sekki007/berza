import SwiftUI

@MainActor
final class AppState: ObservableObject {
    @Published var user: AuthUser?
    @Published var favoritesCount = 0
    @Published var unreadNotifications = 0
    @Published var unreadMessages = 0
    @Published var isCheckingSession = true

    @AppStorage("kt_theme_mode") var themeMode: String = "system"

    var preferredColorScheme: ColorScheme? {
        switch themeMode {
        case "light": return .light
        case "dark": return .dark
        default: return nil
        }
    }

    func refreshSession() async {
        isCheckingSession = true
        defer { isCheckingSession = false }
        if let res = try? await APIClient.shared.bootstrapAuth(), res.loggedIn == true {
            self.user = res.user
            self.favoritesCount = res.favoritesCount ?? 0
            if let notifRes = try? await APIClient.shared.getNotifications() {
                self.unreadNotifications = notifRes.unread ?? 0
            }
            if let msgRes = try? await APIClient.shared.getThreads() {
                self.unreadMessages = msgRes.unread ?? 0
            }
        } else {
            self.user = nil
            self.favoritesCount = 0
            self.unreadNotifications = 0
            self.unreadMessages = 0
        }
    }

    func logout() async {
        _ = try? await APIClient.shared.logout()
        self.user = nil
        self.favoritesCount = 0
        self.unreadNotifications = 0
        self.unreadMessages = 0
    }
}

@main
struct KupiTelefonApp: App {
    @StateObject private var appState = AppState()

    var body: some Scene {
        WindowGroup {
            ContentView()
                .environmentObject(appState)
                .tint(KtTheme.green)
                .preferredColorScheme(appState.preferredColorScheme)
                .task {
                    await appState.refreshSession()
                }
        }
    }
}

struct ContentView: View {
    @EnvironmentObject private var appState: AppState

    var body: some View {
        TabView {
            AdsListView()
                .tabItem {
                    Label("Oglasi", systemImage: "house")
                }

            FavoritesView()
                .tabItem {
                    Label("Omiljeni", systemImage: "heart")
                }

            CreateAdView()
                .tabItem {
                    Label("Postavi", systemImage: "plus.circle")
                }

            MessagesView()
                .tabItem {
                    Label("Poruke", systemImage: "bubble.left.and.bubble.right")
                }
                .badge(appState.unreadMessages)

            AccountView()
                .tabItem {
                    Label("Nalog", systemImage: "person")
                }
                .badge(appState.unreadNotifications)
        }
    }
}
