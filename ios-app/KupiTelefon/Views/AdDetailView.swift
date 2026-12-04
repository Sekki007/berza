import SwiftUI

struct AdDetailView: View {
    let adId: Int
    let initialAd: AdCard?

    @EnvironmentObject private var appState: AppState
    @State private var ad: AdCard?
    @State private var facts: [AdFact] = []
    @State private var imageURLs: [URL] = []
    @State private var isFavorite = false
    @State private var isLoading = true
    @State private var errorMessage: String?

    var body: some View {
        ScrollView {
            VStack(alignment: .leading, spacing: 14) {
                if !imageURLs.isEmpty {
                    TabView {
                        ForEach(imageURLs, id: \.self) { url in
                            AsyncImage(url: url) { phase in
                                switch phase {
                                case .success(let image):
                                    image
                                        .resizable()
                                        .scaledToFit()
                                default:
                                    ProgressView()
                                }
                            }
                            .frame(maxWidth: .infinity, maxHeight: 300)
                            .background(Color.black.opacity(0.04))
                        }
                    }
                    .tabViewStyle(.page)
                    .frame(height: 300)
                }

                if let current = ad ?? initialAd {
                    VStack(alignment: .leading, spacing: 10) {
                        Text(current.safeTitle)
                            .font(.title3.weight(.bold))

                        Text(current.safePrice)
                            .font(.title2.weight(.heavy))
                            .foregroundStyle(KtTheme.green)

                        HStack(spacing: 12) {
                            if !current.safeLocation.isEmpty {
                                Label(current.safeLocation, systemImage: "mappin.and.ellipse")
                                    .font(.subheadline)
                                    .foregroundStyle(.secondary)
                            }
                            if let views = current.views, views > 0 {
                                Label("\(views)", systemImage: "eye")
                                    .font(.subheadline)
                                    .foregroundStyle(.secondary)
                            }
                        }

                        if !facts.isEmpty {
                            Divider()
                            VStack(spacing: 8) {
                                ForEach(facts, id: \.self) { fact in
                                    HStack {
                                        Text(fact.label ?? "")
                                            .font(.subheadline)
                                            .foregroundStyle(.secondary)
                                        Spacer()
                                        Text(fact.value ?? "")
                                            .font(.subheadline.weight(.semibold))
                                    }
                                }
                            }
                        }

                        if let desc = current.description, !desc.isEmpty {
                            Divider()
                            Text("Opis")
                                .font(.headline)
                            Text(desc)
                                .font(.body)
                                .foregroundStyle(.primary)
                        }

                        if let sellerId = current.sellerId, sellerId > 0, appState.user?.id != sellerId {
                            Divider()
                            if appState.user != nil {
                                NavigationLink {
                                    ChatThreadView(
                                        adId: current.id,
                                        partnerId: sellerId,
                                        partnerName: current.sellerName ?? "Prodavac",
                                        adTitle: current.safeTitle
                                    )
                                } label: {
                                    Label("Pošalji poruku prodavcu", systemImage: "bubble.left.and.bubble.right.fill")
                                        .font(.headline)
                                        .frame(maxWidth: .infinity)
                                        .padding(.vertical, 12)
                                        .background(KtTheme.greenSoft)
                                        .foregroundStyle(KtTheme.green)
                                        .clipShape(RoundedRectangle(cornerRadius: 12))
                                }
                            }
                        }

                        if let phone = current.contactPhone, !phone.isEmpty,
                           let telURL = URL(string: "tel://" + phone.filter { $0.isNumber || $0 == "+" }) {
                            Link(destination: telURL) {
                                Label("Pozovi prodavca (\(phone))", systemImage: "phone.fill")
                                    .font(.headline)
                                    .frame(maxWidth: .infinity)
                                    .padding(.vertical, 12)
                                    .background(KtTheme.green)
                                    .foregroundStyle(.white)
                                    .clipShape(RoundedRectangle(cornerRadius: 12))
                            }
                        }
                    }
                    .padding(.horizontal, 16)
                }

                if isLoading {
                    ProgressView()
                        .frame(maxWidth: .infinity)
                        .padding()
                } else if let errorMessage {
                    Text(errorMessage)
                        .font(.footnote)
                        .foregroundStyle(.red)
                        .padding(.horizontal, 16)
                }
            }
            .padding(.bottom, 24)
        }
        .navigationTitle("Detalji oglasa")
        .navigationBarTitleDisplayMode(.inline)
        .toolbar {
            ToolbarItem(placement: .topBarTrailing) {
                Button {
                    Task { await toggleFav() }
                } label: {
                    Image(systemName: isFavorite ? "heart.fill" : "heart")
                        .foregroundStyle(isFavorite ? .red : .primary)
                }
            }
        }
        .task {
            await loadDetail()
        }
    }

    private func loadDetail() async {
        isLoading = true
        defer { isLoading = false }
        do {
            let res = try await APIClient.shared.getAdDetail(id: adId)
            if let loaded = res.ad {
                ad = loaded
                isFavorite = loaded.favorite ?? false
                let rawImages = res.images ?? loaded.imagesUrls ?? []
                imageURLs = rawImages.compactMap { raw in
                    if raw.hasPrefix("http") { return URL(string: raw) }
                    return URL(string: "https://kupitelefon.rs" + (raw.hasPrefix("/") ? raw : "/\(raw)"))
                }
            }
            facts = res.facts ?? []
        } catch {
            errorMessage = error.localizedDescription
        }
    }

    private func toggleFav() async {
        if let res = try? await APIClient.shared.toggleFavorite(adId: adId), res.ok == true {
            isFavorite = res.favorite ?? !isFavorite
        }
    }
}
