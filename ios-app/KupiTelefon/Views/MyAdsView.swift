import SwiftUI

struct MyAdsView: View {
    @State private var items: [AdCard] = []
    @State private var filter = "all"
    @State private var isLoading = true
    @State private var statusMessage: String?

    private let filters: [(label: String, key: String)] = [
        ("Svi", "all"),
        ("Aktivni", "active"),
        ("Prodati", "sold"),
        ("Neaktivni", "inactive")
    ]

    var body: some View {
        VStack(spacing: 0) {
            Picker("Filter", selection: $filter) {
                ForEach(filters, id: \.key) { item in
                    Text(item.label).tag(item.key)
                }
            }
            .pickerStyle(.segmented)
            .padding(.horizontal, 14)
            .padding(.vertical, 8)
            .onChange(of: filter) { _ in
                Task { await load() }
            }

            if let statusMessage {
                Text(statusMessage)
                    .font(.caption)
                    .foregroundStyle(KtTheme.green)
                    .padding(.horizontal, 14)
                    .padding(.bottom, 6)
            }

            List {
                if isLoading && items.isEmpty {
                    ProgressView("Učitavanje oglasa…")
                } else if items.isEmpty {
                    Text("Nema oglasa u ovoj kategoriji.")
                        .foregroundStyle(.secondary)
                } else {
                    ForEach(items) { ad in
                        VStack(alignment: .leading, spacing: 8) {
                            NavigationLink(value: ad) {
                                AdRowCard(ad: ad)
                            }
                            HStack(spacing: 8) {
                                Button(ad.isSold == true ? "Vrati u prodaju" : "Označi prodato") {
                                    Task {
                                        _ = try? await APIClient.shared.toggleAdSold(adId: ad.id)
                                        await load()
                                    }
                                }
                                .buttonStyle(.bordered)
                                .font(.caption)

                                Button("Obnovi") {
                                    Task {
                                        do {
                                            let res = try await APIClient.shared.renewAd(adId: ad.id)
                                            statusMessage = res.message ?? "Oglas je obnovljen."
                                            await load()
                                        } catch {
                                            statusMessage = error.localizedDescription
                                        }
                                    }
                                }
                                .buttonStyle(.bordered)
                                .font(.caption)

                                Spacer()

                                Button("Obriši", role: .destructive) {
                                    Task {
                                        _ = try? await APIClient.shared.deleteAd(adId: ad.id)
                                        await load()
                                    }
                                }
                                .buttonStyle(.bordered)
                                .font(.caption)
                            }
                        }
                        .listRowInsets(EdgeInsets(top: 6, leading: 14, bottom: 6, trailing: 14))
                        .listRowSeparator(.hidden)
                        .listRowBackground(Color.clear)
                    }
                }
            }
            .listStyle(.plain)
            .refreshable {
                await load()
            }
        }
        .background(KtTheme.background)
        .navigationTitle("Moji oglasi")
        .navigationBarTitleDisplayMode(.inline)
        .navigationDestination(for: AdCard.self) { ad in
            AdDetailView(adId: ad.id, initialAd: ad)
        }
        .task {
            await load()
        }
    }

    private func load() async {
        isLoading = true
        defer { isLoading = false }
        if let res = try? await APIClient.shared.getMyAds(filter: filter) {
            items = res.items ?? []
        }
    }
}
