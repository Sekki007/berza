import SwiftUI

struct AdDetailView: View {
    let adId: Int
    let initialAd: AdCard?

    @EnvironmentObject private var appState: AppState
    @State private var detail: AdDetail?
    @State private var isFavorite = false
    @State private var isLoading = true
    @State private var errorMessage: String?

    @State private var selectedImageIndex = 0
    @State private var showFullscreenGallery = false

    private var imageURLs: [URL] {
        let rawList: [String]
        if let imgs = detail?.images, !imgs.isEmpty {
            rawList = imgs
        } else if let single = detail?.image, !single.isEmpty {
            rawList = [single]
        } else if let imgs = initialAd?.imagesUrls, !imgs.isEmpty {
            rawList = imgs
        } else if let single = initialAd?.image, !single.isEmpty {
            rawList = [single]
        } else {
            rawList = []
        }

        return rawList.compactMap { raw in
            if raw.hasPrefix("http") { return URL(string: raw) }
            return URL(string: "https://kupitelefon.rs" + (raw.hasPrefix("/") ? raw : "/\(raw)"))
        }
    }

    var body: some View {
        ScrollView {
            VStack(alignment: .leading, spacing: 14) {
                if !imageURLs.isEmpty {
                    ZStack(alignment: .bottomTrailing) {
                        TabView(selection: $selectedImageIndex) {
                            ForEach(Array(imageURLs.enumerated()), id: \.offset) { idx, url in
                                AsyncImage(url: url) { phase in
                                    switch phase {
                                    case .success(let image):
                                        image
                                            .resizable()
                                            .scaledToFit()
                                    case .failure:
                                        Image(systemName: "photo")
                                            .font(.largeTitle)
                                            .foregroundStyle(.secondary)
                                    default:
                                        ProgressView()
                                    }
                                }
                                .frame(maxWidth: .infinity, maxHeight: 300)
                                .background(Color.black.opacity(0.05))
                                .contentShape(Rectangle())
                                .onTapGesture {
                                    selectedImageIndex = idx
                                    showFullscreenGallery = true
                                }
                                .tag(idx)
                            }
                        }
                        .tabViewStyle(.page)
                        .frame(height: 300)

                        if imageURLs.count > 1 {
                            Text("\(selectedImageIndex + 1) / \(imageURLs.count)")
                                .font(.caption2.weight(.bold))
                                .padding(.horizontal, 8)
                                .padding(.vertical, 4)
                                .background(Color.black.opacity(0.6))
                                .foregroundStyle(.white)
                                .clipShape(Capsule())
                                .padding(10)
                        }
                    }
                }

                let titleText = detail?.safeTitle ?? initialAd?.safeTitle ?? "Oglas"
                let priceText = detail?.safePrice ?? initialAd?.safePrice ?? "Dogovor"
                let locationText = detail?.safeLocation ?? initialAd?.safeLocation ?? ""
                let viewsCount = detail?.views ?? initialAd?.views ?? 0
                let descriptionText = detail?.description ?? initialAd?.description ?? ""
                let phoneText = detail?.contactPhone ?? initialAd?.contactPhone ?? ""
                let partnerId = detail?.partnerId ?? initialAd?.sellerId ?? 0
                let sellerName = detail?.seller?.name ?? initialAd?.sellerName ?? "Prodavac"
                let factsList = detail?.facts ?? []
                let chipsList = detail?.chips ?? []

                VStack(alignment: .leading, spacing: 12) {
                    Text(titleText)
                        .font(.title3.weight(.bold))

                    Text(priceText)
                        .font(.title2.weight(.heavy))
                        .foregroundStyle(KtTheme.green)

                    HStack(spacing: 12) {
                        if !locationText.isEmpty {
                            Label(locationText, systemImage: "mappin.and.ellipse")
                                .font(.subheadline)
                                .foregroundStyle(.secondary)
                        }
                        if viewsCount > 0 {
                            Label("\(viewsCount)", systemImage: "eye")
                                .font(.subheadline)
                                .foregroundStyle(.secondary)
                        }
                    }

                    if !chipsList.isEmpty {
                        ScrollView(.horizontal, showsIndicators: false) {
                            HStack(spacing: 6) {
                                ForEach(chipsList, id: \.self) { chip in
                                    Text(chip)
                                        .font(.caption.weight(.semibold))
                                        .padding(.horizontal, 10)
                                        .padding(.vertical, 5)
                                        .background(KtTheme.greenSoft)
                                        .foregroundStyle(KtTheme.green)
                                        .clipShape(Capsule())
                                }
                            }
                        }
                    }

                    if !factsList.isEmpty {
                        Divider()
                        VStack(spacing: 8) {
                            ForEach(factsList, id: \.self) { fact in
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

                    if !descriptionText.isEmpty {
                        Divider()
                        Text("Opis")
                            .font(.headline)
                        Text(descriptionText)
                            .font(.body)
                            .foregroundStyle(.primary)
                    }

                    if let seller = detail?.seller, (seller.id ?? partnerId) > 0 {
                        Divider()
                        NavigationLink {
                            ShopView(
                                sellerId: seller.id ?? partnerId,
                                slug: seller.shopSlug,
                                initialTitle: seller.name ?? sellerName
                            )
                        } label: {
                            HStack(spacing: 12) {
                                RoundedRectangle(cornerRadius: 10)
                                    .fill(KtTheme.greenSoft)
                                    .frame(width: 44, height: 44)
                                    .overlay(Image(systemName: "storefront.fill").foregroundStyle(KtTheme.green))
                                VStack(alignment: .leading, spacing: 2) {
                                    HStack(spacing: 4) {
                                        Text(seller.name ?? sellerName)
                                            .font(.subheadline.weight(.bold))
                                            .foregroundStyle(.primary)
                                        if seller.verifiedSeller == true {
                                            Image(systemName: "checkmark.seal.fill")
                                                .font(.caption)
                                                .foregroundStyle(KtTheme.blueVerified)
                                        }
                                    }
                                    Text("Pogledaj sve oglase prodavca")
                                        .font(.caption)
                                        .foregroundStyle(KtTheme.green)
                                }
                                Spacer()
                                Image(systemName: "chevron.right")
                                    .font(.caption)
                                    .foregroundStyle(.secondary)
                            }
                            .padding(12)
                            .background(KtTheme.cardBackground)
                            .clipShape(RoundedRectangle(cornerRadius: 12))
                            .overlay(RoundedRectangle(cornerRadius: 12).stroke(KtTheme.border))
                        }
                    }

                    if partnerId > 0, appState.user?.id != partnerId, appState.user != nil {
                        NavigationLink {
                            ChatThreadView(
                                adId: adId,
                                partnerId: partnerId,
                                partnerName: sellerName,
                                adTitle: titleText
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

                    if !phoneText.isEmpty,
                       let telURL = URL(string: "tel://" + phoneText.filter { $0.isNumber || $0 == "+" }) {
                        Link(destination: telURL) {
                            Label("Pozovi prodavca (\(phoneText))", systemImage: "phone.fill")
                                .font(.headline)
                                .frame(maxWidth: .infinity)
                                .padding(.vertical, 12)
                                .background(KtTheme.green)
                                .foregroundStyle(.white)
                                .clipShape(RoundedRectangle(cornerRadius: 12))
                        }
                    }

                    HStack(spacing: 10) {
                        if let viberStr = detail?.viberUrl, !viberStr.isEmpty, let vUrl = URL(string: viberStr) {
                            Link(destination: vUrl) {
                                Text("Viber")
                                    .font(.subheadline.weight(.bold))
                                    .frame(maxWidth: .infinity)
                                    .padding(.vertical, 10)
                                    .background(Color.purple.opacity(0.14))
                                    .foregroundStyle(.purple)
                                    .clipShape(RoundedRectangle(cornerRadius: 10))
                            }
                        }
                        if let waStr = detail?.whatsappUrl, !waStr.isEmpty, let wUrl = URL(string: waStr) {
                            Link(destination: wUrl) {
                                Text("WhatsApp")
                                    .font(.subheadline.weight(.bold))
                                    .frame(maxWidth: .infinity)
                                    .padding(.vertical, 10)
                                    .background(Color.green.opacity(0.14))
                                    .foregroundStyle(.green)
                                    .clipShape(RoundedRectangle(cornerRadius: 10))
                            }
                        }
                    }

                    if let similar = detail?.similar, !similar.isEmpty {
                        Divider()
                        Text("Slični oglasi")
                            .font(.headline)
                        ForEach(similar.prefix(5)) { item in
                            NavigationLink(value: item) {
                                AdRowCard(ad: item)
                            }
                            .buttonStyle(.plain)
                        }
                    }
                }
                .padding(.horizontal, 16)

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
        .fullScreenCover(isPresented: $showFullscreenGallery) {
            FullscreenImageGallery(imageURLs: imageURLs, selectedIndex: $selectedImageIndex)
        }
        .task {
            isFavorite = initialAd?.favorite ?? false
            await loadDetail()
        }
    }

    private func loadDetail() async {
        isLoading = true
        defer { isLoading = false }
        do {
            let res = try await APIClient.shared.getAdDetail(id: adId)
            if let loaded = res.ad {
                detail = loaded
                isFavorite = loaded.favorite ?? isFavorite
            }
        } catch {
            errorMessage = error.localizedDescription
        }
    }

    private func toggleFav() async {
        if let res = try? await APIClient.shared.toggleFavorite(adId: adId), res.ok == true {
            isFavorite = res.isFavorited ?? !isFavorite
        }
    }
}

private struct FullscreenImageGallery: View {
    let imageURLs: [URL]
    @Binding var selectedIndex: Int
    @Environment(\.dismiss) private var dismiss

    var body: some View {
        ZStack(alignment: .top) {
            Color.black.ignoresSafeArea()

            TabView(selection: $selectedIndex) {
                ForEach(Array(imageURLs.enumerated()), id: \.offset) { idx, url in
                    AsyncImage(url: url) { phase in
                        switch phase {
                        case .success(let image):
                            image
                                .resizable()
                                .scaledToFit()
                        default:
                            ProgressView().tint(.white)
                        }
                    }
                    .tag(idx)
                }
            }
            .tabViewStyle(.page)

            HStack {
                Text("\(selectedIndex + 1) / \(imageURLs.count)")
                    .font(.subheadline.weight(.bold))
                    .foregroundStyle(.white)
                Spacer()
                Button {
                    dismiss()
                } label: {
                    Image(systemName: "xmark.circle.fill")
                        .font(.title)
                        .foregroundStyle(.white)
                }
            }
            .padding()
        }
    }
}
