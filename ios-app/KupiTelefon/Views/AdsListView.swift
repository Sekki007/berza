import SwiftUI

struct AdsListView: View {
    @EnvironmentObject private var appState: AppState
    @State private var ads: [AdCard] = []
    @State private var query = ""
    @State private var adType = ""
    @State private var listingType = ""
    @State private var brand = ""
    @State private var location = ""
    @State private var condition = ""
    @State private var minPrice = ""
    @State private var maxPrice = ""
    @State private var minBattery = ""
    @State private var sort = "newest"

    @State private var showFilterSheet = false
    @State private var page = 1
    @State private var hasMore = false
    @State private var isLoading = true
    @State private var isLoadingMore = false
    @State private var errorMessage: String?

    private let quickChips: [(label: String, type: String, listing: String)] = [
        ("Sve", "", ""),
        ("Telefoni", "telefon", ""),
        ("Delovi", "delovi", ""),
        ("Servis", "servis", ""),
        ("Prodaja", "", "sell"),
        ("Zamena", "", "swap"),
        ("Otkup", "", "buy")
    ]

    private var activeFilterCount: Int {
        [brand, location, condition, minBattery].filter { !$0.isEmpty }.count
        + ((!minPrice.isEmpty || !maxPrice.isEmpty) ? 1 : 0)
        + (sort != "newest" ? 1 : 0)
    }

    var body: some View {
        NavigationStack {
            VStack(spacing: 0) {
                ScrollView(.horizontal, showsIndicators: false) {
                    HStack(spacing: 8) {
                        Button {
                            showFilterSheet = true
                        } label: {
                            HStack(spacing: 4) {
                                Image(systemName: "slider.horizontal.3")
                                Text(activeFilterCount > 0 ? "Filteri (\(activeFilterCount))" : "Filteri")
                            }
                            .font(.subheadline.weight(.semibold))
                            .padding(.horizontal, 12)
                            .padding(.vertical, 7)
                            .background(activeFilterCount > 0 ? KtTheme.greenSoft : KtTheme.cardBackground)
                            .foregroundStyle(activeFilterCount > 0 ? KtTheme.green : .primary)
                            .clipShape(Capsule())
                            .overlay(Capsule().stroke(activeFilterCount > 0 ? KtTheme.green : KtTheme.border))
                        }

                        ForEach(quickChips, id: \.label) { chip in
                            let selected = adType == chip.type && listingType == chip.listing
                            Button {
                                adType = chip.type
                                listingType = chip.listing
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
            .sheet(isPresented: $showFilterSheet) {
                FeedFilterSheet(
                    isLoggedIn: appState.user != nil,
                    query: query,
                    adType: adType,
                    listingType: listingType,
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
    let listingType: String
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
    private let sorts: [(label: String, value: String)] = [
        ("Najnoviji", "newest"),
        ("Najjeftiniji", "price_asc"),
        ("Najskuplji", "price_desc"),
        ("Najgledaniji", "views_desc")
    ]

    var body: some View {
        NavigationStack {
            Form {
                Section("Sortiranje") {
                    Picker("Sortiraj", selection: $sort) {
                        ForEach(sorts, id: \.value) { s in
                            Text(s.label).tag(s.value)
                        }
                    }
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
            .frame(width: 98, height: 104)
            .clipShape(RoundedRectangle(cornerRadius: 12))

            VStack(alignment: .leading, spacing: 5) {
                HStack(alignment: .top, spacing: 6) {
                    Text(ad.safeTitle)
                        .font(.subheadline.weight(.semibold))
                        .lineLimit(2)
                        .foregroundStyle(.primary)
                    Spacer(minLength: 0)
                    if ad.isTop == true {
                        Text("TOP")
                            .font(.caption2.weight(.heavy))
                            .padding(.horizontal, 6)
                            .padding(.vertical, 2)
                            .background(KtTheme.yellow)
                            .foregroundStyle(KtTheme.yellowText)
                            .clipShape(Capsule())
                    }
                }

                HStack(spacing: 5) {
                    if let storage = ad.storage, !storage.isEmpty {
                        Text(storage)
                            .font(.caption2.weight(.semibold))
                            .padding(.horizontal, 6)
                            .padding(.vertical, 2)
                            .background(Color.gray.opacity(0.14))
                            .clipShape(Capsule())
                    }
                    if let bat = ad.batteryHealth, bat > 0 {
                        Text("\(bat)% bat")
                            .font(.caption2.weight(.semibold))
                            .padding(.horizontal, 6)
                            .padding(.vertical, 2)
                            .background(KtTheme.greenSoft)
                            .foregroundStyle(KtTheme.green)
                            .clipShape(Capsule())
                    }
                    if let cond = ad.conditionState, !cond.isEmpty {
                        Text(cond)
                            .font(.caption2)
                            .foregroundStyle(.secondary)
                            .lineLimit(1)
                    }
                }

                Text(ad.safePrice)
                    .font(.headline.weight(.heavy))
                    .foregroundStyle(KtTheme.green)

                HStack(spacing: 6) {
                    if !ad.safeLocation.isEmpty {
                        Label(ad.safeLocation, systemImage: "mappin.and.ellipse")
                            .font(.caption2)
                            .foregroundStyle(.secondary)
                            .lineLimit(1)
                    }
                    if ad.sellerVerified == true {
                        Image(systemName: "checkmark.seal.fill")
                            .font(.caption2)
                            .foregroundStyle(KtTheme.blueVerified)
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
                .stroke(ad.isTop == true ? KtTheme.yellow.opacity(0.6) : KtTheme.border, lineWidth: 1)
        )
    }
}
