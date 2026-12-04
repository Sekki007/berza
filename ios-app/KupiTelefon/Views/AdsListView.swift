import SwiftUI

struct AdsListView: View {
    @State private var ads: [AdCard] = []
    @State private var query = ""
    @State private var listingType = ""
    @State private var page = 1
    @State private var hasMore = false
    @State private var isLoading = true
    @State private var isLoadingMore = false
    @State private var errorMessage: String?

    private let listingFilters: [(label: String, value: String)] = [
        ("Sve", ""),
        ("Prodaja", "sell"),
        ("Zamena", "swap"),
        ("Otkup", "buy")
    ]

    var body: some View {
        NavigationStack {
            VStack(spacing: 0) {
                ScrollView(.horizontal, showsIndicators: false) {
                    HStack(spacing: 8) {
                        ForEach(listingFilters, id: \.value) { item in
                            let selected = listingType == item.value
                            Button {
                                listingType = item.value
                                Task { await loadAds(reset: true) }
                            } label: {
                                Text(item.label)
                                    .font(.subheadline.weight(.semibold))
                                    .padding(.horizontal, 14)
                                    .padding(.vertical, 7)
                                    .background(selected ? KtTheme.green : KtTheme.cardBackground)
                                    .foregroundStyle(selected ? .white : .primary)
                                    .clipShape(Capsule())
                                    .overlay(
                                        Capsule().stroke(selected ? KtTheme.green : KtTheme.border, lineWidth: 1)
                                    )
                            }
                        }
                    }
                    .padding(.horizontal, 14)
                    .padding(.vertical, 8)
                }
                .background(KtTheme.background)

                Group {
                    if isLoading && ads.isEmpty {
                        ProgressView("Učitavanje oglasa…")
                            .frame(maxWidth: .infinity, maxHeight: .infinity)
                    } else if let errorMessage, ads.isEmpty {
                        VStack(spacing: 12) {
                            Image(systemName: "wifi.exclamationmark")
                                .font(.largeTitle)
                                .foregroundStyle(.secondary)
                            Text(errorMessage)
                                .multilineTextAlignment(.center)
                                .foregroundStyle(.secondary)
                            Button("Pokušaj ponovo") {
                                Task { await loadAds(reset: true) }
                            }
                            .buttonStyle(.borderedProminent)
                        }
                        .padding()
                        .frame(maxWidth: .infinity, maxHeight: .infinity)
                    } else {
                        List {
                            ForEach(ads) { ad in
                                NavigationLink(value: ad) {
                                    AdRowCard(ad: ad)
                                }
                                .listRowInsets(EdgeInsets(top: 6, leading: 14, bottom: 6, trailing: 14))
                                .listRowSeparator(.hidden)
                                .listRowBackground(Color.clear)
                                .onAppear {
                                    if ad.id == ads.last?.id && hasMore && !isLoadingMore {
                                        Task { await loadAds(reset: false) }
                                    }
                                }
                            }

                            if isLoadingMore {
                                HStack {
                                    Spacer()
                                    ProgressView()
                                    Spacer()
                                }
                                .listRowSeparator(.hidden)
                                .listRowBackground(Color.clear)
                            }
                        }
                        .listStyle(.plain)
                        .background(KtTheme.background)
                        .refreshable {
                            await loadAds(reset: true)
                        }
                    }
                }
            }
            .background(KtTheme.background)
            .navigationTitle("KupiTelefon")
            .searchable(text: $query, prompt: "Pretraži telefone, modele, grad…")
            .onSubmit(of: .search) {
                Task { await loadAds(reset: true) }
            }
            .onChange(of: query) { newValue in
                if newValue.isEmpty {
                    Task { await loadAds(reset: true) }
                }
            }
            .navigationDestination(for: AdCard.self) { ad in
                AdDetailView(adId: ad.id, initialAd: ad)
            }
            .task {
                if ads.isEmpty {
                    await loadAds(reset: true)
                }
            }
        }
    }

    private func loadAds(reset: Bool) async {
        if reset {
            isLoading = true
            page = 1
        } else {
            isLoadingMore = true
            page += 1
        }
        errorMessage = nil

        do {
            let res = try await APIClient.shared.getAds(
                page: page,
                query: query.trimmingCharacters(in: .whitespacesAndNewlines),
                listingType: listingType.isEmpty ? nil : listingType
            )
            let incoming = res.items ?? []
            if reset {
                ads = incoming
            } else {
                let existingIds = Set(ads.map(\.id))
                ads.append(contentsOf: incoming.filter { !existingIds.contains($0.id) })
            }
            hasMore = res.hasMore ?? false
        } catch {
            if reset {
                errorMessage = error.localizedDescription
            }
        }

        isLoading = false
        isLoadingMore = false
    }
}

struct AdRowCard: View {
    let ad: AdCard

    var body: some View {
        HStack(spacing: 12) {
            AsyncImage(url: ad.primaryImageURL) { phase in
                switch phase {
                case .success(let image):
                    image
                        .resizable()
                        .scaledToFill()
                default:
                    ZStack {
                        Color.gray.opacity(0.12)
                        Image(systemName: "iphone")
                            .foregroundStyle(.secondary)
                    }
                }
            }
            .frame(width: 96, height: 96)
            .clipShape(RoundedRectangle(cornerRadius: 12))

            VStack(alignment: .leading, spacing: 6) {
                HStack(alignment: .top, spacing: 6) {
                    Text(ad.safeTitle)
                        .font(.subheadline.weight(.semibold))
                        .lineLimit(2)
                        .foregroundStyle(.primary)
                    Spacer(minLength: 0)
                    if ad.isTop == true {
                        Text("TOP")
                            .font(.caption2.weight(.bold))
                            .padding(.horizontal, 6)
                            .padding(.vertical, 2)
                            .background(KtTheme.yellow)
                            .foregroundStyle(.white)
                            .clipShape(Capsule())
                    }
                }

                Text(ad.safePrice)
                    .font(.headline.weight(.bold))
                    .foregroundStyle(KtTheme.green)

                HStack(spacing: 8) {
                    if !ad.safeLocation.isEmpty {
                        Label(ad.safeLocation, systemImage: "mappin.and.ellipse")
                            .font(.caption)
                            .foregroundStyle(.secondary)
                            .lineLimit(1)
                    }
                    Spacer()
                    if let rel = ad.relative, !rel.isEmpty {
                        Text(rel)
                            .font(.caption2)
                            .foregroundStyle(.secondary)
                    }
                }
            }
        }
        .padding(10)
        .background(KtTheme.cardBackground)
        .clipShape(RoundedRectangle(cornerRadius: 14))
        .overlay(
            RoundedRectangle(cornerRadius: 14)
                .stroke(KtTheme.border, lineWidth: 1)
        )
    }
}
