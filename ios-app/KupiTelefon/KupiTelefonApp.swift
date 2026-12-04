import SwiftUI

@MainActor
final class AppState: ObservableObject {
    @Published var user: AuthUser?
    @Published var isCheckingSession = true

    func refreshSession() async {
        isCheckingSession = true
        defer { isCheckingSession = false }
        if let res = try? await APIClient.shared.bootstrapAuth(), res.loggedIn == true {
            self.user = res.user
        } else {
            self.user = nil
        }
    }

    func logout() async {
        _ = try? await APIClient.shared.logout()
        self.user = nil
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
                .task {
                    await appState.refreshSession()
                }
        }
    }
}

struct ContentView: View {
    var body: some View {
        TabView {
            AdsListView()
                .tabItem {
                    Label("Oglasi", systemImage: "iphone")
                }

            FavoritesView()
                .tabItem {
                    Label("Omiljeni", systemImage: "heart")
                }

            CreateAdView()
                .tabItem {
                    Label("Postavi", systemImage: "plus.circle.fill")
                }

            MessagesView()
                .tabItem {
                    Label("Poruke", systemImage: "bubble.left.and.bubble.right")
                }

            AccountView()
                .tabItem {
                    Label("Nalog", systemImage: "person.circle")
                }
        }
    }
}
