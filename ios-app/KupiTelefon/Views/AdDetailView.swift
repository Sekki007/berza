import SwiftUI
import UIKit

struct AdDetailView: View {
    let adId: Int
    let initialAd: AdCard?

    @EnvironmentObject private var appState: AppState
    @State private var detail: AdDetail?
    @State private var isFavorite = false
    @State private var isLoading = true
    @State private var errorMessage: String?
    @State private var copiedToast = false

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

    private var rsdApproxText: String? {
        guard (initialAd?.currency ?? "eur").lowercased() == "eur",
              let raw = initialAd?.priceRaw, raw > 0 else { return nil }
        let rsd = Int(Double(raw) * 117.648)
        let f = NumberFormatter()
        f.numberStyle = .decimal
        f.groupingSeparator = "."
        return "≈ \(f.string(from: NSNumber(value: rsd)) ?? "\(rsd)") din"
    }

    var body: some View {
        let titleText = detail?.safeTitle ?? initialAd?.safeTitle ?? "Oglas"
        let priceText = detail?.safePrice ?? initialAd?.safePrice ?? "Dogovor"
        let locationText = detail?.safeLocation ?? initialAd?.safeLocation ?? ""
        let viewsCount = detail?.views ?? initialAd?.views ?? 0
        let relText = detail?.relative ?? initialAd?.relative ?? ""
        let descriptionText = detail?.description ?? initialAd?.description ?? ""
        let phoneText = detail?.contactPhone ?? initialAd?.contactPhone ?? ""
        let partnerId = detail?.partnerId ?? initialAd?.sellerId ?? 0
        let sellerName = detail?.seller?.name ?? initialAd?.sellerName ?? "Prodavac"
        let factsList = detail?.facts ?? []
        let adShareURL = URL(string: detail?.url ?? initialAd?.url ?? "https://kupitelefon.rs/oglas/\(adId)")

        ScrollView {
            VStack(alignment: .leading, spacing: 12) {
                // Tamna galerija od ivice do ivice (isto kao Android)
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
                                            .foregroundStyle(.white.opacity(0.5))
                                    default:
                                        ProgressView().tint(.white)
                                    }
                                }
                                .frame(maxWidth: .infinity, maxHeight: 330)
                                .contentShape(Rectangle())
                                .onTapGesture {
                                    selectedImageIndex = idx
                                    showFullscreenGallery = true
                                }
                                .tag(idx)
                            }
                        }
                        .tabViewStyle(.page(indexDisplayMode: .never))
                        .frame(height: 330)
                        .background(Color(red: 15/255, green: 23/255, blue: 42/255))

                        Text("\(selectedImageIndex + 1) / \(imageURLs.count)")
                            .font(.caption2.weight(.bold))
                            .padding(.horizontal, 10)
                            .padding(.vertical, 5)
                            .background(Color.black.opacity(0.7))
                            .foregroundStyle(.white)
                            .clipShape(Capsule())
                            .padding(12)
                    }
                }

                VStack(alignment: .leading, spacing: 12) {
                    // Kartica cene i naslova
                    VStack(alignment: .leading, spacing: 8) {
                        HStack(alignment: .firstTextBaseline, spacing: 8) {
                            Text(priceText)
                                .font(.title2.weight(.heavy))
                                .foregroundStyle(KtTheme.green)
                            if let approx = rsdApproxText {
                                Text(approx)
                                    .font(.caption)
                                    .foregroundStyle(.secondary)
                            }
                        }

                        Text(titleText)
                            .font(.headline.weight(.bold))

                        HStack(spacing: 10) {
                            if !locationText.isEmpty {
                                Label(locationText, systemImage: "mappin.and.ellipse")
                            }
                            if viewsCount > 0 {
                                Label("\(viewsCount) pregleda", systemImage: "eye")
                            }
                            if !relText.isEmpty {
                                Text(relText)
                            }
                        }
                        .font(.caption)
                        .foregroundStyle(.secondary)
                    }
                    .frame(maxWidth: .infinity, alignment: .leading)
                    .padding(14)
                    .background(KtTheme.cardBackground)
                    .clipShape(RoundedRectangle(cornerRadius: 14))
                    .overlay(RoundedRectangle(cornerRadius: 14).stroke(KtTheme.border))

                    // Kartica prodavca + Kontakt telefon (isto kao Android)
                    VStack(spacing: 0) {
                        HStack(spacing: 10) {
                            Circle()
                                .fill(KtTheme.green)
                                .frame(width: 40, height: 40)
                                .overlay(
                                    Text(String(sellerName.prefix(1)).uppercased())
                                        .font(.headline.weight(.bold))
                                        .foregroundStyle(.white)
                                )

                            VStack(alignment: .leading, spacing: 2) {
                                HStack(spacing: 4) {
                                    Text(sellerName)
                                        .font(.subheadline.weight(.bold))
                                    if detail?.seller?.verifiedSeller == true {
                                        Image(systemName: "checkmark.seal.fill")
                                            .font(.caption)
                                            .foregroundStyle(KtTheme.blueVerified)
                                    }
                                }
                                HStack(spacing: 6) {
                                    let sLoc = detail?.seller?.location ?? locationText
                                    if !sLoc.isEmpty {
                                        Text(sLoc)
                                            .font(.caption)
                                            .foregroundStyle(.secondary)
                                    }
                                    if let rc = detail?.seller?.ratingCount, rc > 0 {
                                        Text(String(format: "★ %.1f (%d)", detail?.seller?.ratingAvg ?? 0, rc))
                                            .font(.caption.weight(.semibold))
                                            .foregroundStyle(KtTheme.yellowText)
                                    }
                                }
                            }

                            Spacer()

                            if partnerId > 0 || detail?.seller?.id != nil {
                                NavigationLink {
                                    ShopView(
                                        sellerId: detail?.seller?.id ?? partnerId,
                                        slug: detail?.seller?.shopSlug,
                                        initialTitle: sellerName
                                    )
                                } label: {
                                    Label("Izlog", systemImage: "storefront")
                                        .font(.caption.weight(.bold))
                                        .padding(.horizontal, 10)
                                        .padding(.vertical, 7)
                                        .background(KtTheme.greenSoft)
                                        .foregroundStyle(KtTheme.green)
                                        .clipShape(RoundedRectangle(cornerRadius: 8))
                                }
                            }
                        }
                        .padding(12)

                        if !phoneText.isEmpty {
                            HStack(spacing: 10) {
                                Circle()
                                    .fill(KtTheme.green)
                                    .frame(width: 34, height: 34)
                                    .overlay(Image(systemName: "phone.fill").font(.caption).foregroundStyle(.white))

                                VStack(alignment: .leading, spacing: 1) {
                                    Text("Kontakt telefon")
                                        .font(.caption2)
                                        .foregroundStyle(.secondary)
                                    Text(phoneText)
                                        .font(.subheadline.weight(.bold))
                                        .foregroundStyle(KtTheme.green)
                                }

                                Spacer()

                                Button {
                                    UIPasteboard.general.string = phoneText
                                    copiedToast = true
                                } label: {
                                    Text(copiedToast ? "Kopirano" : "Kopiraj")
                                        .font(.caption.weight(.semibold))
                                        .padding(.horizontal, 10)
                                        .padding(.vertical, 7)
                                        .background(KtTheme.cardBackground)
                                        .foregroundStyle(.primary)
                                        .clipShape(RoundedRectangle(cornerRadius: 8))
                                        .overlay(RoundedRectangle(cornerRadius: 8).stroke(KtTheme.border))
                                }

                                if let telURL = URL(string: "tel://" + phoneText.filter { $0.isNumber || $0 == "+" }) {
                                    Link(destination: telURL) {
                                        Text("Pozovi")
                                            .font(.caption.weight(.bold))
                                            .padding(.horizontal, 12)
                                            .padding(.vertical, 7)
                                            .background(KtTheme.green)
                                            .foregroundStyle(.white)
                                            .clipShape(RoundedRectangle(cornerRadius: 8))
                                    }
                                }
                            }
                            .padding(12)
                            .background(KtTheme.greenSoft.opacity(0.7))
                        }
                    }
                    .background(KtTheme.cardBackground)
                    .clipShape(RoundedRectangle(cornerRadius: 14))
                    .overlay(RoundedRectangle(cornerRadius: 14).stroke(KtTheme.border))

                    // Specifikacije kartica (isto kao Android)
                    if !factsList.isEmpty {
                        VStack(alignment: .leading, spacing: 10) {
                            Text("Specifikacije")
                                .font(.subheadline.weight(.bold))
                            ForEach(factsList, id: \.self) { fact in
                                HStack {
                                    Text(fact.label ?? "")
                                        .font(.subheadline)
                                        .foregroundStyle(.secondary)
                                    Spacer()
                                    Text(fact.value ?? "")
                                        .font(.subheadline.weight(.bold))
                                }
                            }
                        }
                        .padding(14)
                        .background(KtTheme.cardBackground)
                        .clipShape(RoundedRectangle(cornerRadius: 14))
                        .overlay(RoundedRectangle(cornerRadius: 14).stroke(KtTheme.border))
                    }

                    // Opis kartica
                    if !descriptionText.isEmpty {
                        VStack(alignment: .leading, spacing: 8) {
                            Text("Opis")
                                .font(.subheadline.weight(.bold))
                            Text(descriptionText)
                                .font(.subheadline)
                                .foregroundStyle(.primary)
                        }
                        .frame(maxWidth: .infinity, alignment: .leading)
                        .padding(14)
                        .background(KtTheme.cardBackground)
                        .clipShape(RoundedRectangle(cornerRadius: 14))
                        .overlay(RoundedRectangle(cornerRadius: 14).stroke(KtTheme.border))
                    }

                    // Viber / WhatsApp
                    if (detail?.viberUrl != nil) || (detail?.whatsappUrl != nil) {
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
                    }

                    if let similar = detail?.similar, !similar.isEmpty {
                        Text("Slični oglasi")
                            .font(.headline)
                            .padding(.top, 4)
                        ForEach(similar.prefix(5)) { item in
                            NavigationLink(value: item) {
                                AdRowCard(ad: item)
                            }
                            .buttonStyle(.plain)
                        }
                    }
                }
                .padding(.horizontal, 14)

                if isLoading {
                    ProgressView()
                        .frame(maxWidth: .infinity)
                        .padding()
                } else if let errorMessage {
                    Text(errorMessage)
                        .font(.footnote)
                        .foregroundStyle(.red)
                        .padding(.horizontal, 14)
                }
            }
            .padding(.bottom, 16)
        }
        .background(KtTheme.background)
        .navigationTitle(titleText)
        .navigationBarTitleDisplayMode(.inline)
        .toolbar {
            ToolbarItemGroup(placement: .topBarTrailing) {
                Button {
                    Task { await toggleFav() }
                } label: {
                    Image(systemName: isFavorite ? "heart.fill" : "heart")
                        .foregroundStyle(isFavorite ? .red : .primary)
                }
                if let adShareURL {
                    ShareLink(item: adShareURL) {
                        Image(systemName: "square.and.arrow.up")
                    }
                }
            }
        }
        .safeAreaInset(edge: .bottom) {
            if partnerId > 0, appState.user?.id != partnerId, appState.user != nil {
                VStack(spacing: 0) {
                    Divider()
                    NavigationLink {
                        ChatThreadView(
                            adId: adId,
                            partnerId: partnerId,
                            partnerName: sellerName,
                            adTitle: titleText
                        )
                    } label: {
                        Label("Poruka", systemImage: "text.bubble")
                            .font(.subheadline.weight(.bold))
                            .frame(maxWidth: .infinity)
                            .padding(.vertical, 12)
                            .background(KtTheme.cardBackground)
                            .foregroundStyle(KtTheme.green)
                            .clipShape(RoundedRectangle(cornerRadius: 12))
                            .overlay(RoundedRectangle(cornerRadius: 12).stroke(KtTheme.border))
                    }
                    .padding(.horizontal, 14)
                    .padding(.vertical, 8)
                }
                .background(KtTheme.background)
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
