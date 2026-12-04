import SwiftUI

struct FavoritesView: View {
    @State private var items: [AdCard] = []
    @State private var isLoading = true
    @State private var errorMessage: String?

    var body: some View {
        NavigationStack {
            Group {
                if isLoading && items.isEmpty {
                    ProgressView("Učitavanje omiljenih…")
                } else if let errorMessage, items.isEmpty {
                    VStack(spacing: 12) {
                        Text(errorMessage)
                            .foregroundStyle(.secondary)
                        Button("Osveži") {
                            Task { await loadFavorites() }
                        }
                        .buttonStyle(.borderedProminent)
                    }
                    .padding()
                } else if items.isEmpty {
                    VStack(spacing: 10) {
                        Image(systemName: "heart")
                            .font(.largeTitle)
                            .foregroundStyle(.secondary)
                        Text("Nema sačuvanih oglasa")
                            .font(.headline)
                        Text("Oglasi koje označiš srcem pojaviće se ovde.")
                            .font(.subheadline)
                            .foregroundStyle(.secondary)
                    }
                    .padding()
                } else {
                    List(items) { ad in
                        NavigationLink(value: ad) {
                            AdRowCard(ad: ad)
                        }
                        .listRowInsets(EdgeInsets(top: 6, leading: 14, bottom: 6, trailing: 14))
                        .listRowSeparator(.hidden)
                        .listRowBackground(Color.clear)
                    }
                    .listStyle(.plain)
                    .refreshable {
                        await loadFavorites()
                    }
                }
            }
            .background(KtTheme.background)
            .navigationTitle("Omiljeni")
            .navigationDestination(for: AdCard.self) { ad in
                AdDetailView(adId: ad.id, initialAd: ad)
            }
            .task {
                await loadFavorites()
            }
        }
    }

    private func loadFavorites() async {
        isLoading = true
        errorMessage = nil
        do {
            let res = try await APIClient.shared.getFavorites()
            items = res.items ?? []
        } catch {
            errorMessage = error.localizedDescription
        }
        isLoading = false
    }
}
