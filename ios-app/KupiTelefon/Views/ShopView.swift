import SwiftUI

struct ShopView: View {
    let sellerId: Int?
    let slug: String?
    let initialTitle: String

    @State private var shop: ShopResponse?
    @State private var ads: [AdCard] = []
    @State private var selectedType = ""
    @State private var query = ""
    @State private var page = 1
    @State private var hasMore = false
    @State private var isLoading = true

    private let categories: [(label: String, key: String)] = [
        ("Sve", ""),
        ("Telefoni", "telefon"),
        ("Delovi", "delovi"),
        ("Servis", "servis")
    ]

    var body: some View {
        List {
            if let seller = shop?.seller {
                Section {
                    HStack(spacing: 12) {
                        if let logoStr = seller.logoUrl, let url = URL(string: logoStr) {
                            AsyncImage(url: url) { phase in
                                if case .success(let img) = phase {
                                    img.resizable().scaledToFill()
                                } else {
                                    Image(systemName: "storefront.fill").foregroundStyle(KtTheme.green)
                                }
                            }
                            .frame(width: 56, height: 56)
                            .clipShape(RoundedRectangle(cornerRadius: 12))
                        } else {
                            RoundedRectangle(cornerRadius: 12)
                                .fill(KtTheme.greenSoft)
                                .frame(width: 56, height: 56)
                                .overlay(Image(systemName: "storefront.fill").foregroundStyle(KtTheme.green))
                        }

                        VStack(alignment: .leading, spacing: 4) {
                            HStack(spacing: 6) {
                                Text(seller.name ?? initialTitle)
                                    .font(.headline)
                                if seller.verifiedSeller == true {
                                    Image(systemName: "checkmark.seal.fill")
                                        .foregroundStyle(KtTheme.blueVerified)
                                }
                            }
                            if let loc = seller.location, !loc.isEmpty {
                                Label(loc, systemImage: "mappin.and.ellipse")
                                    .font(.caption)
                                    .foregroundStyle(.secondary)
                            }
                            if let count = seller.ratingCount, count > 0 {
                                HStack(spacing: 4) {
                                    Image(systemName: "star.fill").foregroundStyle(KtTheme.yellow).font(.caption)
                                    Text(String(format: "%.1f (%d)", seller.ratingAvg ?? 0, count))
                                        .font(.caption.weight(.semibold))
                                }
                            }
                        }
                    }
                    if let bio = seller.bio, !bio.isEmpty {
                        Text(bio)
                            .font(.footnote)
                            .foregroundStyle(.secondary)
                    }
                }
            }

            Section {
                Picker("Kategorija", selection: $selectedType) {
                    ForEach(categories, id: \.key) { c in
                        Text(c.label).tag(c.key)
                    }
                }
                .pickerStyle(.segmented)
                .onChange(of: selectedType) { _ in
                    Task { await loadShop(reset: true) }
                }
            }

            if isLoading && ads.isEmpty {
                ProgressView("Učitavanje izloga…")
            } else if ads.isEmpty {
                Text("Nema oglasa u ovom izlogu.")
                    .foregroundStyle(.secondary)
            } else {
                ForEach(ads) { ad in
                    NavigationLink(value: ad) {
                        AdRowCard(ad: ad)
                    }
                    .listRowInsets(EdgeInsets(top: 6, leading: 14, bottom: 6, trailing: 14))
                    .listRowSeparator(.hidden)
                    .listRowBackground(Color.clear)
                    .onAppear {
                        if ad.id == ads.last?.id && hasMore {
                            Task { await loadShop(reset: false) }
                        }
                    }
                }
            }
        }
        .listStyle(.plain)
        .background(KtTheme.background)
        .navigationTitle(shop?.seller?.name ?? initialTitle)
        .navigationBarTitleDisplayMode(.inline)
        .searchable(text: $query, prompt: "Pretraži izlog…")
        .onSubmit(of: .search) {
            Task { await loadShop(reset: true) }
        }
        .navigationDestination(for: AdCard.self) { ad in
            AdDetailView(adId: ad.id, initialAd: ad)
        }
        .task {
            await loadShop(reset: true)
        }
    }

    private func loadShop(reset: Bool) async {
        if reset {
            isLoading = true
            page = 1
        } else {
            page += 1
        }
        defer { isLoading = false }
        if let res = try? await APIClient.shared.getShop(
            sellerId: sellerId,
            slug: slug,
            type: selectedType.isEmpty ? nil : selectedType,
            query: query.trimmingCharacters(in: .whitespacesAndNewlines),
            page: page
        ) {
            shop = res
            let incoming = res.items ?? []
            if reset {
                ads = incoming
            } else {
                let ids = Set(ads.map(\.id))
                ads.append(contentsOf: incoming.filter { !ids.contains($0.id) })
            }
            hasMore = res.hasMore ?? false
        }
    }
}
