import SwiftUI

struct AdsListView: View {
    @EnvironmentObject private var appState: AppState
    @State private var ads: [AdCard] = []
    @State private var totalCount = 0
    @State private var query = ""
    @State private var adType = ""
    @State private var equipmentGroup = ""
    @State private var listingType = ""
    @State private var brand = ""
    @State private var location = ""
    @State private var condition = ""
    @State private var minPrice = ""
    @State private var maxPrice = ""
    @State private var minBattery = ""
    @State private var sort = "newest"
    @State private var isGrid = false

    @State private var showFilterSheet = false
    @State private var page = 1
    @State private var hasMore = false
    @State private var isLoading = true
    @State private var isLoadingMore = false
    @State private var errorMessage: String?

    private let categoryChips: [(label: String, type: String, eqGroup: String)] = [
        ("Sve", "", ""),
        ("Telefoni", "telefon", ""),
        ("Delovi", "delovi", "delovi"),
        ("Oprema", "delovi", "oprema"),
        ("Servis", "servis", "")
    ]

    private let sorts: [(label: String, value: String)] = [
        ("Najnovije", "newest"),
        ("Najjeftinije", "price_asc"),
        ("Najskuplje", "price_desc"),
        ("Najgledanije", "views_desc")
    ]

    private var sortLabel: String {
        sorts.first(where: { $0.value == sort })?.label ?? "Najnovije"
    }

    private var activeFilterCount: Int {
        [brand, location, condition, minBattery, listingType].filter { !$0.isEmpty }.count
        + ((!minPrice.isEmpty || !maxPrice.isEmpty) ? 1 : 0)
    }

    var body: some View {
        NavigationStack {
            VStack(spacing: 0) {
                // Top KupiTelefon Bar (isti kao Android)
                HStack(spacing: 8) {
                    ZStack {
                        Circle()
                            .fill(KtTheme.green)
                            .frame(width: 28, height: 28)
                        Text("KT")
                            .font(.caption.weight(.black))
                            .foregroundStyle(.white)
                    }
                    Text("KupiTelefon")
                        .font(.title3.weight(.heavy))
                        .foregroundStyle(KtTheme.green)
                    Spacer()
                    if totalCount > 0 {
                        Text("\(totalCount) oglasa")
                            .font(.caption.weight(.medium))
                            .foregroundStyle(.secondary)
                    }
                }
                .padding(.horizontal, 14)
                .padding(.top, 8)
                .padding(.bottom, 8)
                .background(KtTheme.cardBackground)

                // Stalno vidljiv Search Bar (isti kao Android)
                HStack(spacing: 8) {
                    Image(systemName: "magnifyingglass")
                        .foregroundStyle(.secondary)
                    TextField("Pretraži telefon, model, grad ili servis...", text: $query)
                        .submitLabel(.search)
                        .onSubmit {
                            Task { await loadAds(reset: true) }
                        }
                        .onChange(of: query) { val in
                            if val.isEmpty { Task { await loadAds(reset: true) } }
                        }
                    if !query.isEmpty {
                        Button {
                            query = ""
                            Task { await loadAds(reset: true) }
                        } label: {
                            Image(systemName: "xmark.circle.fill")
                                .foregroundStyle(.secondary)
                        }
                    }
                }
                .padding(.horizontal, 12)
                .padding(.vertical, 10)
                .background(KtTheme.background)
                .clipShape(RoundedRectangle(cornerRadius: 12))
                .padding(.horizontal, 14)
                .padding(.bottom, 8)
                .background(KtTheme.cardBackground)

                // Kategorije (Sve, Telefoni, Delovi, Oprema, Servis)
                ScrollView(.horizontal, showsIndicators: false) {
                    HStack(spacing: 8) {
                        ForEach(categoryChips, id: \.label) { chip in
                            let selected = adType == chip.type && equipmentGroup == chip.eqGroup
                            Button {
                                adType = chip.type
                                equipmentGroup = chip.eqGroup
                                Task { await loadAds(reset: true) }
                            } label: {
                                Text(chip.label)
                                    .font(.subheadline.weight(.semibold))
                                    .padding(.horizontal, 14)
                                    .padding(.vertical, 7)
                                    .background(selected ? KtTheme.green : KtTheme.cardBackground)
                                    .foregroundStyle(selected ? .white : .primary)
                                    .clipShape(Capsule())
                                    .overlay(Capsule().stroke(selected ? KtTheme.green : KtTheme.border))
                            }
                        }
                    }
                    .padding(.horizontal, 14)
                    .padding(.vertical, 6)
                }
                .background(KtTheme.cardBackground)

                Divider()

                // Red: Filteri | Najnovije v | List / Grid toggle
                HStack(spacing: 8) {
                    Button {
                        showFilterSheet = true
                    } label: {
                        HStack(spacing: 5) {
                            Image(systemName: "slider.horizontal.3")
                            Text(activeFilterCount > 0 ? "Filteri (\(activeFilterCount))" : "Filteri")
                        }
                        .font(.caption.weight(.semibold))
                        .padding(.horizontal, 11)
                        .padding(.vertical, 8)
                        .background(activeFilterCount > 0 ? KtTheme.greenSoft : KtTheme.cardBackground)
                        .foregroundStyle(activeFilterCount > 0 ? KtTheme.green : .primary)
                        .clipShape(RoundedRectangle(cornerRadius: 10))
                        .overlay(RoundedRectangle(cornerRadius: 10).stroke(activeFilterCount > 0 ? KtTheme.green : KtTheme.border))
                    }

                    Menu {
                        ForEach(sorts, id: \.value) { item in
                            Button {
                                sort = item.value
                                Task { await loadAds(reset: true) }
                            } label: {
                                HStack {
                                    Text(item.label)
                                    if sort == item.value { Image(systemName: "checkmark") }
                                }
                            }
                        }
                    } label: {
                        HStack {
                            Text("\(sortLabel) ▾")
                                .font(.caption.weight(.semibold))
                                .foregroundStyle(.primary)
                            Spacer()
                        }
                        .padding(.horizontal, 12)
                        .padding(.vertical, 8)
                        .background(KtTheme.cardBackground)
                        .clipShape(RoundedRectangle(cornerRadius: 10))
                        .overlay(RoundedRectangle(cornerRadius: 10).stroke(KtTheme.border))
                    }

                    HStack(spacing: 0) {
                        Button {
                            isGrid = false
                        } label: {
                            Image(systemName: "list.bullet")
                                .font(.caption.weight(.bold))
                                .frame(width: 34, height: 32)
                                .background(!isGrid ? KtTheme.green : KtTheme.cardBackground)
                                .foregroundStyle(!isGrid ? .white : .primary)
                        }
                        Button {
                            isGrid = true
                        } label: {
                            Image(systemName: "square.grid.2x2")
                                .font(.caption.weight(.bold))
                                .frame(width: 34, height: 32)
                                .background(isGrid ? KtTheme.green : KtTheme.cardBackground)
                                .foregroundStyle(isGrid ? .white : .primary)
                        }
                    }
                    .clipShape(RoundedRectangle(cornerRadius: 10))
                    .overlay(RoundedRectangle(cornerRadius: 10).stroke(KtTheme.border))
                }
                .padding(.horizontal, 14)
                .padding(.vertical, 8)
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
                    } else if ads.isEmpty {
                        VStack(spacing: 10) {
                            Image(systemName: "magnifyingglass")
                                .font(.largeTitle)
                                .foregroundStyle(.secondary)
                            Text("Nema oglasa za izabrane filtere")
                                .font(.headline)
                            if activeFilterCount > 0 {
                                Button("Resetuj filtere") {
                                    resetFilters()
                                    Task { await loadAds(reset: true) }
                                }
                                .buttonStyle(.bordered)
                            }
                        }
                        .padding()
                        .frame(maxWidth: .infinity, maxHeight: .infinity)
                    } else {
                        ScrollView {
                            if isGrid {
                                LazyVGrid(columns: [GridItem(.flexible(), spacing: 10), GridItem(.flexible(), spacing: 10)], spacing: 10) {
                                    ForEach(ads) { ad in
                                        NavigationLink(value: ad) {
                                            AdGridCard(ad: ad)
                                        }
                                        .buttonStyle(.plain)
                                        .onAppear {
                                            if ad.id == ads.last?.id && hasMore && !isLoadingMore {
                                                Task { await loadAds(reset: false) }
                                            }
                                        }
                                    }
                                }
                                .padding(.horizontal, 14)
                                .padding(.bottom, 16)
                            } else {
                                LazyVStack(spacing: 8) {
                                    ForEach(ads) { ad in
                                        NavigationLink(value: ad) {
                                            AdRowCard(ad: ad)
                                        }
                                        .buttonStyle(.plain)
                                        .onAppear {
                                            if ad.id == ads.last?.id && hasMore && !isLoadingMore {
                                                Task { await loadAds(reset: false) }
                                            }
                                        }
                                    }
                                }
                                .padding(.horizontal, 14)
                                .padding(.bottom, 16)
                            }

                            if isLoadingMore {
                                ProgressView().padding()
                            }
                        }
                        .refreshable {
                            await loadAds(reset: true)
                        }
                    }
                }
            }
            .background(KtTheme.background)
            .toolbar(.hidden, for: .navigationBar)
            .sheet(isPresented: $showFilterSheet) {
                FeedFilterSheet(
                    isLoggedIn: appState.user != nil,
                    query: query,
                    adType: adType,
                    listingType: $listingType,
                    brand: $brand,
                    location: $location,
                    condition: $condition,
                    minPrice: $minPrice,
                    maxPrice: $maxPrice,
                    minBattery: $minBattery,
                    sort: $sort,
                    onApply: { Task { await loadAds(reset: true) } },
                    onReset: {
                        resetFilters()
                        Task { await loadAds(reset: true) }
                    }
                )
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

    private func resetFilters() {
        listingType = ""
        brand = ""
        location = ""
        condition = ""
        minPrice = ""
        maxPrice = ""
        minBattery = ""
        sort = "newest"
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
                type: adType.isEmpty ? nil : adType,
                listingType: listingType.isEmpty ? nil : listingType,
                brand: brand.isEmpty ? nil : brand,
                location: location.isEmpty ? nil : location,
                condition: condition.isEmpty ? nil : condition,
                minPrice: minPrice.isEmpty ? nil : minPrice,
                maxPrice: maxPrice.isEmpty ? nil : maxPrice,
                minBattery: minBattery.isEmpty ? nil : minBattery,
                sort: sort
            )
            totalCount = res.total ?? totalCount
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

private struct FeedFilterSheet: View {
    let isLoggedIn: Bool
    let query: String
    let adType: String
    @Binding var listingType: String
    @Binding var brand: String
    @Binding var location: String
    @Binding var condition: String
    @Binding var minPrice: String
    @Binding var maxPrice: String
    @Binding var minBattery: String
    @Binding var sort: String
    let onApply: () -> Void
    let onReset: () -> Void

    @Environment(\.dismiss) private var dismiss
    @State private var savedNote: String?

    private let brands = ["", "Apple", "Samsung", "Xiaomi", "Huawei", "Google", "OnePlus", "Honor", "Realme"]
    private let conditions = ["", "Novo", "Kao novo", "Polovno", "Oštećeno/Za delove"]
    private let listings: [(label: String, value: String)] = [
        ("Sve", ""),
        ("Prodaja", "sell"),
        ("Zamena", "swap"),
        ("Otkup", "buy")
    ]

    var body: some View {
        NavigationStack {
            Form {
                Section("Tip oglasa") {
                    Picker("Tip", selection: $listingType) {
                        ForEach(listings, id: \.value) { l in
                            Text(l.label).tag(l.value)
                        }
                    }
                    .pickerStyle(.segmented)
                }

                Section("Uređaj i lokacija") {
                    Picker("Brend", selection: $brand) {
                        Text("Svi brendovi").tag("")
                        ForEach(brands.dropFirst(), id: \.self) { b in
                            Text(b).tag(b)
                        }
                    }
                    Picker("Stanje", selection: $condition) {
                        Text("Sva stanja").tag("")
                        ForEach(conditions.dropFirst(), id: \.self) { c in
                            Text(c).tag(c)
                        }
                    }
                    TextField("Grad (npr. Beograd)", text: $location)
                    TextField("Min zdravlje baterije % (npr. 85)", text: $minBattery)
                        .keyboardType(.numberPad)
                }

                Section("Cena (€)") {
                    TextField("Od (€)", text: $minPrice).keyboardType(.numberPad)
                    TextField("Do (€)", text: $maxPrice).keyboardType(.numberPad)
                }

                if isLoggedIn {
                    Section {
                        Button {
                            Task {
                                let name = [brand, query, location].filter { !$0.isEmpty }.joined(separator: " ").trimmingCharacters(in: .whitespaces)
                                let title = name.isEmpty ? "Moja pretraga" : name
                                if let res = try? await APIClient.shared.createSavedSearch(
                                    name: title,
                                    query: query,
                                    type: adType,
                                    listingType: listingType,
                                    brand: brand,
                                    location: location,
                                    condition: condition,
                                    minPrice: minPrice,
                                    maxPrice: maxPrice,
                                    minBattery: minBattery
                                ) {
                                    savedNote = res.message ?? "Pretraga je sačuvana!"
                                }
                            }
                        } label: {
                            Label("Sačuvaj ovu pretragu (alarm)", systemImage: "bell.badge")
                                .foregroundStyle(KtTheme.green)
                        }
                        if let savedNote {
                            Text(savedNote).font(.caption).foregroundStyle(KtTheme.green)
                        }
                    }
                }
            }
            .navigationTitle("Filteri")
            .navigationBarTitleDisplayMode(.inline)
            .toolbar {
                ToolbarItem(placement: .topBarLeading) {
                    Button("Resetuj") {
                        onReset()
                        dismiss()
                    }
                }
                ToolbarItem(placement: .topBarTrailing) {
                    Button("Primeni") {
                        onApply()
                        dismiss()
                    }
                    .fontWeight(.bold)
                }
            }
        }
    }
}

struct AdRowCard: View {
    let ad: AdCard
    @State private var isFav: Bool?

    private var rsdApproxText: String? {
        guard (ad.currency ?? "eur").lowercased() == "eur",
              let raw = ad.priceRaw, raw > 0 else { return nil }
        let rsd = Int(Double(raw) * 117.648)
        let f = NumberFormatter()
        f.numberStyle = .decimal
        f.groupingSeparator = "."
        return "≈ \(f.string(from: NSNumber(value: rsd)) ?? "\(rsd)") din"
    }

    var body: some View {
        HStack(spacing: 12) {
            ZStack(alignment: .bottomTrailing) {
                AsyncImage(url: ad.primaryImageURL) { phase in
                    switch phase {
                    case .success(let image):
                        image.resizable().scaledToFill()
                    default:
                        ZStack {
                            Color.gray.opacity(0.12)
                            Image(systemName: "iphone").foregroundStyle(.secondary)
                        }
                    }
                }
                .frame(width: 96, height: 96)
                .clipShape(RoundedRectangle(cornerRadius: 12))

                if let count = ad.photoCount, count > 1 {
                    HStack(spacing: 3) {
                        Image(systemName: "photo")
                            .font(.system(size: 9))
                        Text("\(count)")
                            .font(.system(size: 10, weight: .bold))
                    }
                    .padding(.horizontal, 6)
                    .padding(.vertical, 2)
                    .background(Color.black.opacity(0.68))
                    .foregroundStyle(.white)
                    .clipShape(Capsule())
                    .padding(5)
                }
            }

            VStack(alignment: .leading, spacing: 5) {
                HStack(alignment: .top, spacing: 6) {
                    Text(ad.safeTitle)
                        .font(.subheadline.weight(.bold))
                        .lineLimit(2)
                        .foregroundStyle(.primary)
                    Spacer(minLength: 0)
                    Button {
                        Task {
                            if let res = try? await APIClient.shared.toggleFavorite(adId: ad.id), res.ok == true {
                                isFav = res.isFavorited ?? !(isFav ?? (ad.favorite ?? false))
                            }
                        }
                    } label: {
                        let fav = isFav ?? (ad.favorite ?? false)
                        Image(systemName: fav ? "heart.fill" : "heart")
                            .font(.subheadline)
                            .foregroundStyle(fav ? .red : .secondary)
                    }
                    .buttonStyle(.plain)
                }

                HStack(spacing: 4) {
                    if !ad.safeLocation.isEmpty {
                        Text(ad.safeLocation)
                    }
                    if !ad.safeLocation.isEmpty, let seller = ad.sellerName, !seller.isEmpty {
                        Text("·")
                    }
                    if let seller = ad.sellerName, !seller.isEmpty {
                        Text(seller)
                    }
                }
                .font(.caption)
                .foregroundStyle(.secondary)
                .lineLimit(1)

                HStack(spacing: 6) {
                    if let views = ad.views, views > 0 {
                        Label("\(views)", systemImage: "eye")
                            .font(.caption2)
                            .foregroundStyle(.secondary)
                    }
                    if let rel = ad.relative, !rel.isEmpty {
                        Label(rel, systemImage: "clock")
                            .font(.caption2)
                            .foregroundStyle(.secondary)
                    }
                    if let bat = ad.batteryHealth, bat > 0 {
                        let good = bat >= 85
                        Text("BH \(bat)%")
                            .font(.system(size: 10, weight: .bold))
                            .padding(.horizontal, 6)
                            .padding(.vertical, 2)
                            .background(good ? KtTheme.greenSoft : Color.yellow.opacity(0.2))
                            .foregroundStyle(good ? KtTheme.green : KtTheme.yellowText)
                            .clipShape(RoundedRectangle(cornerRadius: 6))
                    } else if let cond = ad.conditionState, !cond.isEmpty {
                        Text(cond)
                            .font(.system(size: 10, weight: .semibold))
                            .padding(.horizontal, 6)
                            .padding(.vertical, 2)
                            .background(cond.lowercased().contains("novo") ? KtTheme.greenSoft : Color.gray.opacity(0.14))
                            .foregroundStyle(cond.lowercased().contains("novo") ? KtTheme.green : .secondary)
                            .clipShape(RoundedRectangle(cornerRadius: 6))
                    }
                }

                HStack(alignment: .firstTextBaseline, spacing: 6) {
                    Text(ad.safePrice)
                        .font(.headline.weight(.heavy))
                        .foregroundStyle(KtTheme.green)
                    if let approx = rsdApproxText {
                        Text(approx)
                            .font(.caption2)
                            .foregroundStyle(.secondary)
                    }
                    Spacer()
                    if ad.isTop == true {
                        Text("TOP")
                            .font(.system(size: 10, weight: .black))
                            .padding(.horizontal, 6)
                            .padding(.vertical, 2)
                            .background(KtTheme.yellow)
                            .foregroundStyle(KtTheme.yellowText)
                            .clipShape(Capsule())
                    }
                }
            }
        }
        .padding(10)
        .background(KtTheme.cardBackground)
        .clipShape(RoundedRectangle(cornerRadius: 14))
        .overlay(
            RoundedRectangle(cornerRadius: 14)
                .stroke(ad.isTop == true ? KtTheme.yellow.opacity(0.7) : KtTheme.border, lineWidth: 1)
        )
    }
}

struct AdGridCard: View {
    let ad: AdCard

    var body: some View {
        VStack(alignment: .leading, spacing: 6) {
            ZStack(alignment: .bottomTrailing) {
                AsyncImage(url: ad.primaryImageURL) { phase in
                    switch phase {
                    case .success(let image):
                        image.resizable().scaledToFill()
                    default:
                        ZStack {
                            Color.gray.opacity(0.12)
                            Image(systemName: "iphone").foregroundStyle(.secondary)
                        }
                    }
                }
                .frame(height: 130)
                .frame(maxWidth: .infinity)
                .clipShape(RoundedRectangle(cornerRadius: 10))

                if let count = ad.photoCount, count > 1 {
                    Text("\(count)")
                        .font(.system(size: 10, weight: .bold))
                        .padding(.horizontal, 6)
                        .padding(.vertical, 2)
                        .background(Color.black.opacity(0.68))
                        .foregroundStyle(.white)
                        .clipShape(Capsule())
                        .padding(6)
                }
            }

            Text(ad.safeTitle)
                .font(.caption.weight(.bold))
                .lineLimit(2)
                .foregroundStyle(.primary)

            Text(ad.safePrice)
                .font(.subheadline.weight(.heavy))
                .foregroundStyle(KtTheme.green)

            Text(ad.safeLocation)
                .font(.caption2)
                .foregroundStyle(.secondary)
                .lineLimit(1)
        }
        .padding(8)
        .background(KtTheme.cardBackground)
        .clipShape(RoundedRectangle(cornerRadius: 14))
        .overlay(RoundedRectangle(cornerRadius: 14).stroke(KtTheme.border, lineWidth: 1))
    }
}
