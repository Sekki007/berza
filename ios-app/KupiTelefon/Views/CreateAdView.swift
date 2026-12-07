import SwiftUI
import PhotosUI
import UIKit

struct CreateAdView: View {
    @EnvironmentObject private var appState: AppState
    @State private var isQuickMode = true
    @State private var smartLine = ""

    @State private var submitToken = ""
    @State private var brands: [String] = ["Apple", "Samsung", "Xiaomi", "Huawei", "Honor", "OPPO", "vivo", "OnePlus"]
    @State private var cities: [String] = ["Beograd", "Novi Sad", "Niš", "Kragujevac", "Novi Pazar", "Subotica"]
    @State private var storages: [String] = ["64GB", "128GB", "256GB", "512GB", "1TB"]
    @State private var conditions: [String] = ["Novo", "Kao novo", "Polovno", "Oštećeno/Za delove"]
    @State private var originalityOptions: [String] = ["Original", "Kopija/A klasa", "Univerzalno", "Ne znam"]
    @State private var partsKinds: [PartsKindOption] = []
    @State private var serviceTypes: [KeyLabelOption] = []
    @State private var modelPool: [CatalogModel] = []

    @State private var adType = "telefon"
    @State private var listingType = "sell"
    @State private var modelQuery = ""
    @State private var showModelSuggestions = false
    @State private var manualModelMode = false
    @State private var selectedCatalogModel: CatalogModel?
    @State private var phoneModelId = ""
    @State private var phoneVariantId = ""

    @State private var title = ""
    @State private var titleManuallyEdited = false
    @State private var isEditingTitle = false

    @State private var brand = ""
    @State private var model = ""
    @State private var storage = "128GB"
    @State private var conditionState = "Polovno"
    @State private var batteryHealth = ""
    @State private var ram = ""

    // Delovi & Servis polja
    @State private var selectedPartsKind: PartsKindOption?
    @State private var originality = "Original"
    @State private var compatibleModels = ""
    @State private var selectedServiceTypes: Set<String> = []
    @State private var supportedBrands: Set<String> = []

    @State private var price = ""
    @State private var priceOpen = false
    @State private var currency = "eur"
    @State private var location = "Beograd"
    @State private var contactPhone = ""
    @State private var description = ""

    @State private var pickerItems: [PhotosPickerItem] = []
    @State private var selectedImages: [UIImage] = []
    @State private var showCamera = false
    @State private var isSubmitting = false
    @State private var statusMessage: String?
    @State private var errorMessage: String?

    private let quickExamples = [
        "iPhone 15 Pro Max 256GB BH 92% 850e",
        "S24 Ultra 512GB novo 950e Beograd",
        "Xiaomi 14 256GB kao novo 520e kutija"
    ]

    private let descTags = [
        "Novo neotpakovano", "Fiskalni račun", "Garancija 2 god",
        "Kutija i kabl", "Bez ogrebotina", "Cena fiksna", "Moguća zamena"
    ]

    private var availableStorages: [String] {
        if let variants = selectedCatalogModel?.variants, !variants.isEmpty {
            let list = variants.compactMap(\.storage).filter { !$0.isEmpty }
            if !list.isEmpty { return list }
        }
        return storages
    }

    private var filteredModels: [CatalogModel] {
        let q = modelQuery.trimmingCharacters(in: .whitespacesAndNewlines).lowercased()
        let bFilter = brand.trimmingCharacters(in: .whitespacesAndNewlines).lowercased()
        var pool = modelPool
        if !bFilter.isEmpty && q.isEmpty {
            pool = pool.filter { ($0.brand ?? "").lowercased() == bFilter }
        }
        if !q.isEmpty {
            let tokens = q.split(separator: " ").map(String.init)
            pool = pool.filter { item in
                let hay = item.displayLabel.lowercased()
                return tokens.allSatisfy { hay.contains($0) }
            }
        }
        return Array(pool.prefix(8))
    }

    var body: some View {
        NavigationStack {
            Group {
                if appState.user == nil {
                    VStack(spacing: 12) {
                        Image(systemName: "plus.circle.fill")
                            .font(.system(size: 48))
                            .foregroundStyle(KtTheme.green)
                        Text("Prijavi se za objavu oglasa")
                            .font(.headline)
                        Text("Otvori tab Nalog i prijavi se ili napravi nalog za manje od minut.")
                            .font(.subheadline)
                            .foregroundStyle(.secondary)
                            .multilineTextAlignment(.center)
                    }
                    .padding()
                } else {
                    ScrollView {
                        VStack(alignment: .leading, spacing: 14) {
                            // Header
                            VStack(alignment: .leading, spacing: 2) {
                                Text("Postavi oglas")
                                    .font(.title3.weight(.bold))
                                Text(isQuickMode ? "⚡ Brza objava za 10 sekundi" : "Detaljna forma za sve kategorije")
                                    .font(.caption)
                                    .foregroundStyle(.secondary)
                            }

                            // Brza objava / Detaljna forma toggle
                            HStack(spacing: 0) {
                                Button {
                                    isQuickMode = true
                                    adType = "telefon"
                                } label: {
                                    Text("⚡ Brza objava")
                                        .font(.subheadline.weight(.bold))
                                        .frame(maxWidth: .infinity)
                                        .padding(.vertical, 10)
                                        .background(isQuickMode ? KtTheme.green : KtTheme.cardBackground)
                                        .foregroundStyle(isQuickMode ? .white : .primary)
                                }
                                Button {
                                    isQuickMode = false
                                } label: {
                                    Text("Detaljna forma")
                                        .font(.subheadline.weight(.bold))
                                        .frame(maxWidth: .infinity)
                                        .padding(.vertical, 10)
                                        .background(!isQuickMode ? KtTheme.green : KtTheme.cardBackground)
                                        .foregroundStyle(!isQuickMode ? .white : .primary)
                                }
                            }
                            .clipShape(RoundedRectangle(cornerRadius: 12))
                            .overlay(RoundedRectangle(cornerRadius: 12).stroke(KtTheme.border))

                            // Pametna 1-linija kartica
                            VStack(alignment: .leading, spacing: 10) {
                                HStack(spacing: 8) {
                                    Circle()
                                        .fill(KtTheme.green)
                                        .frame(width: 28, height: 28)
                                        .overlay(Image(systemName: "sparkles").font(.caption).foregroundStyle(.white))
                                    VStack(alignment: .leading, spacing: 1) {
                                        Text("Pametna 1-linija")
                                            .font(.subheadline.weight(.bold))
                                        Text("Ukucaj ili nalepi u jednom redu — sama popuni sve!")
                                            .font(.caption2)
                                            .foregroundStyle(.secondary)
                                    }
                                }

                                HStack(spacing: 8) {
                                    TextField("npr. iPhone 15 Pro 256GB BH 94% 750e novo", text: $smartLine)
                                        .font(.subheadline)
                                        .onChange(of: smartLine) { val in
                                            applySmartLine(val)
                                        }
                                    Button {
                                        if let clip = UIPasteboard.general.string {
                                            smartLine = clip
                                            applySmartLine(clip)
                                        }
                                    } label: {
                                        Label("Nalepi", systemImage: "doc.on.clipboard")
                                            .font(.caption.weight(.bold))
                                            .padding(.horizontal, 10)
                                            .padding(.vertical, 6)
                                            .background(KtTheme.greenSoft)
                                            .foregroundStyle(KtTheme.green)
                                            .clipShape(RoundedRectangle(cornerRadius: 8))
                                    }
                                }
                                .padding(10)
                                .background(KtTheme.cardBackground)
                                .clipShape(RoundedRectangle(cornerRadius: 10))
                                .overlay(RoundedRectangle(cornerRadius: 10).stroke(KtTheme.border))

                                Text("Probaj jednim klikom:")
                                    .font(.caption2)
                                    .foregroundStyle(.secondary)

                                ScrollView(.horizontal, showsIndicators: false) {
                                    HStack(spacing: 6) {
                                        ForEach(quickExamples, id: \.self) { ex in
                                            Button {
                                                smartLine = ex
                                                applySmartLine(ex)
                                            } label: {
                                                Text(ex)
                                                    .font(.caption2.weight(.medium))
                                                    .padding(.horizontal, 10)
                                                    .padding(.vertical, 6)
                                                    .background(KtTheme.cardBackground)
                                                    .foregroundStyle(.primary)
                                                    .clipShape(Capsule())
                                                    .overlay(Capsule().stroke(KtTheme.green.opacity(0.4)))
                                            }
                                        }
                                    }
                                }
                            }
                            .padding(12)
                            .background(KtTheme.greenSoft)
                            .clipShape(RoundedRectangle(cornerRadius: 14))
                            .overlay(RoundedRectangle(cornerRadius: 14).stroke(KtTheme.green.opacity(0.45)))

                            // Fotografije (0/8)
                            VStack(alignment: .leading, spacing: 10) {
                                Text("Fotografije (\(selectedImages.count)/8)")
                                    .font(.subheadline.weight(.bold))

                                HStack(spacing: 10) {
                                    PhotosPicker(selection: $pickerItems, maxSelectionCount: 8, matching: .images) {
                                        Label("Galerija", systemImage: "photo.on.rectangle")
                                            .font(.subheadline.weight(.bold))
                                            .frame(maxWidth: .infinity)
                                            .padding(.vertical, 10)
                                            .background(KtTheme.cardBackground)
                                            .foregroundStyle(KtTheme.green)
                                            .clipShape(RoundedRectangle(cornerRadius: 10))
                                            .overlay(RoundedRectangle(cornerRadius: 10).stroke(KtTheme.green))
                                    }
                                    .onChange(of: pickerItems) { newItems in
                                        Task { await loadPickedImages(newItems) }
                                    }

                                    Button {
                                        if UIImagePickerController.isSourceTypeAvailable(.camera) {
                                            showCamera = true
                                        }
                                    } label: {
                                        Label("Kamera", systemImage: "camera")
                                            .font(.subheadline.weight(.bold))
                                            .frame(maxWidth: .infinity)
                                            .padding(.vertical, 10)
                                            .background(KtTheme.cardBackground)
                                            .foregroundStyle(KtTheme.green)
                                            .clipShape(RoundedRectangle(cornerRadius: 10))
                                            .overlay(RoundedRectangle(cornerRadius: 10).stroke(KtTheme.green))
                                    }
                                }

                                if !selectedImages.isEmpty {
                                    ScrollView(.horizontal, showsIndicators: false) {
                                        HStack(spacing: 8) {
                                            ForEach(Array(selectedImages.enumerated()), id: \.offset) { idx, img in
                                                ZStack(alignment: .topTrailing) {
                                                    Image(uiImage: img)
                                                        .resizable()
                                                        .scaledToFill()
                                                        .frame(width: 74, height: 74)
                                                        .clipShape(RoundedRectangle(cornerRadius: 10))
                                                    Button {
                                                        selectedImages.remove(at: idx)
                                                    } label: {
                                                        Image(systemName: "xmark.circle.fill")
                                                            .foregroundStyle(.white, .red)
                                                    }
                                                    .offset(x: 4, y: -4)
                                                }
                                            }
                                        }
                                        .padding(.top, 4)
                                    }
                                }
                            }
                            .padding(12)
                            .background(KtTheme.cardBackground)
                            .clipShape(RoundedRectangle(cornerRadius: 14))
                            .overlay(RoundedRectangle(cornerRadius: 14).stroke(KtTheme.border))

                            if !isQuickMode {
                                // Detaljna forma: kategorija & tip
                                VStack(alignment: .leading, spacing: 10) {
                                    Text("Šta postavljaš?")
                                        .font(.subheadline.weight(.bold))
                                    HStack(spacing: 8) {
                                        CategoryTile(title: "Telefon", sub: "Telefoni, satovi", icon: "iphone", selected: adType == "telefon") {
                                            adType = "telefon"
                                            rebuildAutoTitle()
                                        }
                                        CategoryTile(title: "Delovi", sub: "Oprema, ekrani", icon: "headphones", selected: adType == "delovi") {
                                            adType = "delovi"
                                            rebuildAutoTitle()
                                        }
                                        CategoryTile(title: "Servis", sub: "Popravke", icon: "wrench.and.screwdriver", selected: adType == "servis") {
                                            adType = "servis"
                                            rebuildAutoTitle()
                                        }
                                    }

                                    Text("Šta želiš?")
                                        .font(.caption.weight(.bold))
                                        .foregroundStyle(.secondary)
                                    HStack(spacing: 0) {
                                        ForEach([("Prodajem", "sell"), ("Tražim", "buy"), ("Zamena", "swap")], id: \.1) { item in
                                            let sel = listingType == item.1
                                            Button {
                                                listingType = item.1
                                            } label: {
                                                Text(item.0)
                                                    .font(.caption.weight(.bold))
                                                    .frame(maxWidth: .infinity)
                                                    .padding(.vertical, 9)
                                                    .background(sel ? KtTheme.green : KtTheme.background)
                                                    .foregroundStyle(sel ? .white : .primary)
                                            }
                                        }
                                    }
                                    .clipShape(RoundedRectangle(cornerRadius: 10))
                                    .overlay(RoundedRectangle(cornerRadius: 10).stroke(KtTheme.border))
                                }
                                .padding(12)
                                .background(KtTheme.cardBackground)
                                .clipShape(RoundedRectangle(cornerRadius: 14))
                                .overlay(RoundedRectangle(cornerRadius: 14).stroke(KtTheme.border))
                            }

                            // Glavna kartica modela / detalja (kao na Androidu)
                            VStack(alignment: .leading, spacing: 12) {
                                if adType == "telefon" {
                                    Text("Model iz baze")
                                        .font(.subheadline.weight(.bold))

                                    HStack(spacing: 8) {
                                        Image(systemName: "magnifyingglass")
                                            .foregroundStyle(KtTheme.green)
                                        TextField("npr. iPhone 15 Pro, S24 Ultra, Xiaomi 14…", text: $modelQuery)
                                            .onChange(of: modelQuery) { newVal in
                                                showModelSuggestions = !newVal.trimmingCharacters(in: .whitespaces).isEmpty
                                                if selectedCatalogModel?.displayLabel != newVal {
                                                    selectedCatalogModel = nil
                                                    phoneModelId = ""
                                                    phoneVariantId = ""
                                                }
                                            }
                                        if !modelQuery.isEmpty {
                                            Button {
                                                modelQuery = ""
                                                selectedCatalogModel = nil
                                                phoneModelId = ""
                                                phoneVariantId = ""
                                                showModelSuggestions = false
                                            } label: {
                                                Image(systemName: "xmark.circle.fill")
                                                    .foregroundStyle(.secondary)
                                            }
                                        }
                                    }
                                    .padding(11)
                                    .background(KtTheme.background)
                                    .clipShape(RoundedRectangle(cornerRadius: 10))
                                    .overlay(RoundedRectangle(cornerRadius: 10).stroke(showModelSuggestions ? KtTheme.green : KtTheme.border))

                                    // Čipovi brendova (za brzo filtriranje baze)
                                    ScrollView(.horizontal, showsIndicators: false) {
                                        HStack(spacing: 6) {
                                            ForEach(brands, id: \.self) { b in
                                                let sel = brand.caseInsensitiveCompare(b) == .orderedSame
                                                Button {
                                                    if sel {
                                                        brand = ""
                                                    } else {
                                                        brand = b
                                                        showModelSuggestions = true
                                                    }
                                                } label: {
                                                    Text(b)
                                                        .font(.caption.weight(.semibold))
                                                        .padding(.horizontal, 10)
                                                        .padding(.vertical, 6)
                                                        .background(sel ? KtTheme.green : KtTheme.background)
                                                        .foregroundStyle(sel ? .white : .primary)
                                                        .clipShape(RoundedRectangle(cornerRadius: 8))
                                                        .overlay(RoundedRectangle(cornerRadius: 8).stroke(sel ? KtTheme.green : KtTheme.border))
                                                }
                                            }
                                        }
                                    }

                                    // Dropdown predloga modela iz baze!
                                    if showModelSuggestions && !filteredModels.isEmpty {
                                        VStack(spacing: 0) {
                                            ForEach(filteredModels) { item in
                                                Button {
                                                    applyCatalogModel(item)
                                                } label: {
                                                    HStack {
                                                        VStack(alignment: .leading, spacing: 2) {
                                                            Text(item.displayLabel)
                                                                .font(.subheadline.weight(.semibold))
                                                                .foregroundStyle(.primary)
                                                            if let vars = item.variants, !vars.isEmpty {
                                                                Text(vars.compactMap(\.storage).joined(separator: " · "))
                                                                    .font(.caption2)
                                                                    .foregroundStyle(.secondary)
                                                            }
                                                        }
                                                        Spacer()
                                                        Image(systemName: "arrow.up.left")
                                                            .font(.caption)
                                                            .foregroundStyle(KtTheme.green)
                                                    }
                                                    .padding(.horizontal, 12)
                                                    .padding(.vertical, 9)
                                                }
                                                Divider()
                                            }
                                        }
                                        .background(KtTheme.cardBackground)
                                        .clipShape(RoundedRectangle(cornerRadius: 10))
                                        .overlay(RoundedRectangle(cornerRadius: 10).stroke(KtTheme.green.opacity(0.5)))
                                    }

                                    HStack {
                                        Spacer()
                                        Button {
                                            manualModelMode.toggle()
                                        } label: {
                                            Text(manualModelMode ? "Sakrij ručni unos" : "Ne vidiš model? Unesi ručno")
                                                .font(.caption.weight(.semibold))
                                                .foregroundStyle(KtTheme.green)
                                        }
                                    }

                                    if manualModelMode {
                                        HStack(spacing: 8) {
                                            TextField("Brend (npr. Apple)", text: $brand)
                                                .onChange(of: brand) { _ in rebuildAutoTitle() }
                                            TextField("Model (npr. iPhone 15)", text: $model)
                                                .onChange(of: model) { _ in rebuildAutoTitle() }
                                        }
                                        .padding(10)
                                        .background(KtTheme.background)
                                        .clipShape(RoundedRectangle(cornerRadius: 10))
                                        .overlay(RoundedRectangle(cornerRadius: 10).stroke(KtTheme.border))
                                    }
                                } else if adType == "delovi" {
                                    Text("Vrsta dela / opreme")
                                        .font(.subheadline.weight(.bold))
                                    if !partsKinds.isEmpty {
                                        ScrollView(.horizontal, showsIndicators: false) {
                                            HStack(spacing: 6) {
                                                ForEach(partsKinds) { pk in
                                                    let sel = selectedPartsKind?.key == pk.key
                                                    Button {
                                                        selectedPartsKind = pk
                                                        rebuildAutoTitle()
                                                    } label: {
                                                        Text(pk.safeLabel)
                                                            .font(.caption.weight(.semibold))
                                                            .padding(.horizontal, 10)
                                                            .padding(.vertical, 7)
                                                            .background(sel ? KtTheme.green : KtTheme.background)
                                                            .foregroundStyle(sel ? .white : .primary)
                                                            .clipShape(RoundedRectangle(cornerRadius: 8))
                                                            .overlay(RoundedRectangle(cornerRadius: 8).stroke(sel ? KtTheme.green : KtTheme.border))
                                                    }
                                                }
                                            }
                                        }
                                    }
                                    TextField("Kompatibilni modeli (npr. iPhone 14 Pro, 15 Pro)", text: $compatibleModels)
                                        .onChange(of: compatibleModels) { _ in rebuildAutoTitle() }
                                        .padding(10)
                                        .background(KtTheme.background)
                                        .clipShape(RoundedRectangle(cornerRadius: 10))
                                        .overlay(RoundedRectangle(cornerRadius: 10).stroke(KtTheme.border))

                                    ScrollView(.horizontal, showsIndicators: false) {
                                        HStack(spacing: 6) {
                                            ForEach(originalityOptions, id: \.self) { orig in
                                                let sel = originality == orig
                                                Button { originality = orig } label: {
                                                    Text(orig)
                                                        .font(.caption.weight(.semibold))
                                                        .padding(.horizontal, 10)
                                                        .padding(.vertical, 6)
                                                        .background(sel ? KtTheme.green : KtTheme.background)
                                                        .foregroundStyle(sel ? .white : .primary)
                                                        .clipShape(RoundedRectangle(cornerRadius: 8))
                                                        .overlay(RoundedRectangle(cornerRadius: 8).stroke(sel ? KtTheme.green : KtTheme.border))
                                                }
                                            }
                                        }
                                    }
                                } else if adType == "servis" {
                                    Text("Usluge servisa")
                                        .font(.subheadline.weight(.bold))
                                    if !serviceTypes.isEmpty {
                                        LazyVGrid(columns: [GridItem(.adaptive(minimum: 120), spacing: 6)], spacing: 6) {
                                            ForEach(serviceTypes) { st in
                                                let sel = selectedServiceTypes.contains(st.key)
                                                Button {
                                                    if sel { selectedServiceTypes.remove(st.key) }
                                                    else { selectedServiceTypes.insert(st.key) }
                                                    rebuildAutoTitle()
                                                } label: {
                                                    Text(st.safeLabel)
                                                        .font(.caption2.weight(.semibold))
                                                        .padding(.horizontal, 8)
                                                        .padding(.vertical, 7)
                                                        .frame(maxWidth: .infinity)
                                                        .background(sel ? KtTheme.green : KtTheme.background)
                                                        .foregroundStyle(sel ? .white : .primary)
                                                        .clipShape(RoundedRectangle(cornerRadius: 8))
                                                        .overlay(RoundedRectangle(cornerRadius: 8).stroke(sel ? KtTheme.green : KtTheme.border))
                                                }
                                            }
                                        }
                                    }
                                }

                                // NASLOV OGLASA (automatski sastavljen + olovka za ručnu izmenu)
                                VStack(alignment: .leading, spacing: 4) {
                                    HStack {
                                        Text("NASLOV OGLASA")
                                            .font(.caption2.weight(.bold))
                                            .foregroundStyle(KtTheme.green)
                                        Spacer()
                                        Button {
                                            isEditingTitle.toggle()
                                        } label: {
                                            Image(systemName: "pencil")
                                                .font(.caption)
                                                .foregroundStyle(KtTheme.green)
                                        }
                                    }
                                    if isEditingTitle || !title.isEmpty {
                                        TextField("Naslov oglasa…", text: $title)
                                            .font(.subheadline.weight(.bold))
                                            .onChange(of: title) { _ in
                                                if isEditingTitle { titleManuallyEdited = true }
                                            }
                                    } else {
                                        Text("Biće sastavljen automatski čim izabereš model…")
                                            .font(.subheadline)
                                            .foregroundStyle(.secondary)
                                    }
                                }
                                .padding(11)
                                .background(KtTheme.greenSoft)
                                .clipShape(RoundedRectangle(cornerRadius: 10))
                                .overlay(RoundedRectangle(cornerRadius: 10).stroke(KtTheme.green.opacity(0.4)))

                                if adType == "telefon" {
                                    // Čipovi memorije
                                    ScrollView(.horizontal, showsIndicators: false) {
                                        HStack(spacing: 6) {
                                            ForEach(availableStorages, id: \.self) { s in
                                                let sel = storage == s
                                                Button {
                                                    storage = s
                                                    if let match = selectedCatalogModel?.variants?.first(where: { $0.storage == s }) {
                                                        phoneVariantId = match.id
                                                    }
                                                    rebuildAutoTitle()
                                                } label: {
                                                    Text(s)
                                                        .font(.caption.weight(.semibold))
                                                        .padding(.horizontal, 11)
                                                        .padding(.vertical, 7)
                                                        .background(sel ? KtTheme.green : KtTheme.background)
                                                        .foregroundStyle(sel ? .white : .primary)
                                                        .clipShape(RoundedRectangle(cornerRadius: 8))
                                                        .overlay(RoundedRectangle(cornerRadius: 8).stroke(sel ? KtTheme.green : KtTheme.border))
                                                }
                                            }
                                        }
                                    }
                                }

                                // Čipovi stanja
                                ScrollView(.horizontal, showsIndicators: false) {
                                    HStack(spacing: 6) {
                                        ForEach(conditions, id: \.self) { c in
                                            let sel = conditionState == c
                                            Button {
                                                conditionState = c
                                                rebuildAutoTitle()
                                            } label: {
                                                Text(c)
                                                    .font(.caption.weight(.semibold))
                                                    .padding(.horizontal, 11)
                                                    .padding(.vertical, 7)
                                                    .background(sel ? KtTheme.green : KtTheme.background)
                                                    .foregroundStyle(sel ? .white : .primary)
                                                    .clipShape(RoundedRectangle(cornerRadius: 8))
                                                    .overlay(RoundedRectangle(cornerRadius: 8).stroke(sel ? KtTheme.green : KtTheme.border))
                                            }
                                        }
                                    }
                                }

                                // Cena + EUR + Dogovor
                                HStack(spacing: 8) {
                                    TextField("Cena", text: $price)
                                        .keyboardType(.numberPad)
                                        .disabled(priceOpen)
                                        .padding(11)
                                        .background(KtTheme.background)
                                        .clipShape(RoundedRectangle(cornerRadius: 10))
                                        .overlay(RoundedRectangle(cornerRadius: 10).stroke(KtTheme.border))

                                    Button {
                                        currency = currency == "eur" ? "rsd" : "eur"
                                    } label: {
                                        Text(currency.uppercased())
                                            .font(.caption.weight(.bold))
                                            .padding(.horizontal, 12)
                                            .padding(.vertical, 12)
                                            .background(KtTheme.background)
                                            .foregroundStyle(.primary)
                                            .clipShape(RoundedRectangle(cornerRadius: 10))
                                            .overlay(RoundedRectangle(cornerRadius: 10).stroke(KtTheme.border))
                                    }

                                    Button {
                                        priceOpen.toggle()
                                    } label: {
                                        Text("Dogovor")
                                            .font(.caption.weight(.bold))
                                            .padding(.horizontal, 12)
                                            .padding(.vertical, 12)
                                            .background(priceOpen ? KtTheme.green : KtTheme.background)
                                            .foregroundStyle(priceOpen ? .white : .primary)
                                            .clipShape(RoundedRectangle(cornerRadius: 10))
                                            .overlay(RoundedRectangle(cornerRadius: 10).stroke(priceOpen ? KtTheme.green : KtTheme.border))
                                    }
                                }

                                if adType == "telefon" {
                                    TextField("Zdravlje baterije % (opciono)", text: $batteryHealth)
                                        .keyboardType(.numberPad)
                                        .padding(11)
                                        .background(KtTheme.background)
                                        .clipShape(RoundedRectangle(cornerRadius: 10))
                                        .overlay(RoundedRectangle(cornerRadius: 10).stroke(KtTheme.border))
                                }

                                Text("Brzi tagovi opisa (opciono — klikni za opis)")
                                    .font(.caption.weight(.bold))
                                    .foregroundStyle(.secondary)

                                LazyVGrid(columns: [GridItem(.adaptive(minimum: 115), spacing: 6)], alignment: .leading, spacing: 6) {
                                    ForEach(descTags, id: \.self) { tag in
                                        Button {
                                            if !description.contains(tag) {
                                                description = description.isEmpty ? tag : "\(description), \(tag)"
                                            }
                                        } label: {
                                            Text("+ \(tag)")
                                                .font(.caption2.weight(.semibold))
                                                .padding(.horizontal, 9)
                                                .padding(.vertical, 6)
                                                .frame(maxWidth: .infinity)
                                                .background(KtTheme.background)
                                                .foregroundStyle(.primary)
                                                .clipShape(RoundedRectangle(cornerRadius: 8))
                                                .overlay(RoundedRectangle(cornerRadius: 8).stroke(KtTheme.border))
                                        }
                                    }
                                }

                                TextField("Opis (opciono)…", text: $description, axis: .vertical)
                                    .lineLimit(3...6)
                                    .padding(11)
                                    .background(KtTheme.background)
                                    .clipShape(RoundedRectangle(cornerRadius: 10))
                                    .overlay(RoundedRectangle(cornerRadius: 10).stroke(KtTheme.border))

                                HStack(spacing: 8) {
                                    TextField("Grad", text: $location)
                                    TextField("Telefon", text: $contactPhone).keyboardType(.phonePad)
                                }
                                .padding(10)
                                .background(KtTheme.background)
                                .clipShape(RoundedRectangle(cornerRadius: 10))
                                .overlay(RoundedRectangle(cornerRadius: 10).stroke(KtTheme.border))
                            }
                            .padding(12)
                            .background(KtTheme.cardBackground)
                            .clipShape(RoundedRectangle(cornerRadius: 14))
                            .overlay(RoundedRectangle(cornerRadius: 14).stroke(KtTheme.border))

                            if let errorMessage {
                                Text(errorMessage).font(.footnote).foregroundStyle(.red)
                            }
                            if let statusMessage {
                                Text(statusMessage).font(.footnote).foregroundStyle(KtTheme.green)
                            }

                            Button {
                                Task { await submit(addAnother: false) }
                            } label: {
                                Group {
                                    if isSubmitting {
                                        ProgressView().tint(.white)
                                    } else {
                                        Label("Objavi oglas besplatno", systemImage: "checkmark.circle.fill")
                                            .font(.headline.weight(.bold))
                                    }
                                }
                                .frame(maxWidth: .infinity)
                                .padding(.vertical, 14)
                                .background(title.trimmingCharacters(in: .whitespaces).isEmpty ? Color.gray.opacity(0.4) : KtTheme.green)
                                .foregroundStyle(.white)
                                .clipShape(RoundedRectangle(cornerRadius: 14))
                            }
                            .disabled(isSubmitting || title.trimmingCharacters(in: .whitespaces).isEmpty)

                            Button {
                                Task { await submit(addAnother: true) }
                            } label: {
                                Label("⚡ Objavi i dodaj sledeći", systemImage: "bolt.fill")
                                    .font(.subheadline.weight(.bold))
                                    .frame(maxWidth: .infinity)
                                    .padding(.vertical, 13)
                                    .background(KtTheme.cardBackground)
                                    .foregroundStyle(KtTheme.green)
                                    .clipShape(RoundedRectangle(cornerRadius: 14))
                                    .overlay(RoundedRectangle(cornerRadius: 14).stroke(KtTheme.border))
                            }
                            .disabled(isSubmitting || title.trimmingCharacters(in: .whitespaces).isEmpty)
                        }
                        .padding(14)
                    }
                    .background(KtTheme.background)
                }
            }
            .toolbar(.hidden, for: .navigationBar)
            .sheet(isPresented: $showCamera) {
                CameraPicker { img in
                    if selectedImages.count < 8 { selectedImages.append(img) }
                }
            }
            .task(id: appState.user?.id) {
                if appState.user != nil {
                    await loadBootstrap()
                }
            }
        }
    }

    private func applyCatalogModel(_ item: CatalogModel) {
        selectedCatalogModel = item
        phoneModelId = item.id
        brand = item.brand ?? ""
        model = item.name ?? ""
        modelQuery = item.displayLabel
        ram = item.ram ?? ""
        showModelSuggestions = false
        manualModelMode = false

        if let firstVar = item.variants?.first {
            if let s = firstVar.storage, !s.isEmpty { storage = s }
            phoneVariantId = firstVar.id
        }
        titleManuallyEdited = false
        rebuildAutoTitle()
    }

    private func rebuildAutoTitle() {
        guard !titleManuallyEdited else { return }
        if adType == "telefon" {
            let b = brand.trimmingCharacters(in: .whitespaces)
            let m = model.trimmingCharacters(in: .whitespaces)
            if m.isEmpty { return }
            let prefix = (!b.isEmpty && !m.lowercased().hasPrefix(b.lowercased())) ? "\(b) \(m)" : m
            var parts = [prefix]
            if !storage.isEmpty { parts.append(storage) }
            if conditionState == "Novo" { parts.append("Novo") }
            title = parts.joined(separator: " ")
        } else if adType == "delovi" {
            let pk = selectedPartsKind?.safeLabel ?? "Oprema / Deo"
            let comp = compatibleModels.trimmingCharacters(in: .whitespaces)
            title = comp.isEmpty ? pk : "\(pk) za \(comp)"
        } else if adType == "servis" {
            let labels = serviceTypes.filter { selectedServiceTypes.contains($0.key) }.map(\.safeLabel)
            title = labels.isEmpty ? "Servis mobilnih telefona" : labels.prefix(2).joined(separator: ", ")
        }
    }

    private func applySmartLine(_ raw: String) {
        let text = raw.trimmingCharacters(in: .whitespacesAndNewlines)
        guard !text.isEmpty else { return }
        adType = "telefon"
        let low = text.lowercased()

        // Pokušaj da nađeš model u bazi (najduže poklapanje)
        let matched = modelPool
            .filter { item in
                let name = (item.name ?? "").lowercased()
                return !name.isEmpty && low.contains(name)
            }
            .max(by: { ($0.name ?? "").count < ($1.name ?? "").count })

        if let m = matched {
            applyCatalogModel(m)
        } else {
            for b in brands where low.contains(b.lowercased()) {
                brand = b
                break
            }
            if low.contains("iphone") { brand = "Apple" }
            title = text
        }

        for s in storages where low.contains(s.lowercased()) {
            storage = s
            break
        }
        if low.contains("kao novo") { conditionState = "Kao novo" }
        else if low.contains("novo") { conditionState = "Novo" }
        else if low.contains("polovno") { conditionState = "Polovno" }

        if let bhRange = low.range(of: #"bh\s*(\d{2,3})"#, options: .regularExpression) {
            let digits = low[bhRange].filter(\.isNumber)
            if !digits.isEmpty { batteryHealth = digits }
        }
        if let priceRange = low.range(of: #"(\d{2,5})\s*(e|eur|€)"#, options: .regularExpression) {
            let digits = low[priceRange].filter(\.isNumber)
            if !digits.isEmpty {
                price = digits
                currency = "eur"
                priceOpen = false
            }
        }
        rebuildAutoTitle()
    }

    private func loadBootstrap() async {
        if let res = try? await APIClient.shared.getCreateAdBootstrap() {
            if let t = res.adSubmitToken, !t.isEmpty { submitToken = t }
            if let b = res.brands, !b.isEmpty { brands = b }
            if let c = res.cities, !c.isEmpty { cities = c }
            if let s = res.storages, !s.isEmpty { storages = s }
            if let cond = res.conditions, !cond.isEmpty { conditions = cond }
            if let orig = res.originalityOptions, !orig.isEmpty { originalityOptions = orig }
            if let pk = res.partsKinds { partsKinds = pk }
            if let st = res.serviceTypes { serviceTypes = st }

            var merged: [CatalogModel] = []
            var seen = Set<String>()
            for item in (res.catalog ?? []) + (res.dbModels ?? []) {
                let k = item.displayLabel.lowercased()
                if !k.isEmpty && !seen.contains(k) {
                    seen.insert(k)
                    merged.append(item)
                }
            }
            modelPool = merged

            if let ul = res.userLocation, !ul.isEmpty { location = ul }
            if let up = res.userPhone, !up.isEmpty, contactPhone.isEmpty { contactPhone = up }
        }
    }

    private func loadPickedImages(_ items: [PhotosPickerItem]) async {
        var loaded: [UIImage] = []
        for item in items {
            if let data = try? await item.loadTransferable(type: Data.self),
               let img = UIImage(data: data) {
                loaded.append(img)
            }
        }
        selectedImages = loaded
    }

    private func submit(addAnother: Bool) async {
        isSubmitting = true
        errorMessage = nil
        statusMessage = nil
        defer { isSubmitting = false }

        var fields: [String: String] = [
            "ad_submit_token": submitToken,
            "ad_type": adType,
            "listing_type": listingType,
            "device_type": adType == "telefon" ? (selectedCatalogModel?.deviceType ?? "phone") : adType,
            "title": title.trimmingCharacters(in: .whitespacesAndNewlines),
            "brand": brand,
            "model": model.trimmingCharacters(in: .whitespacesAndNewlines),
            "storage": adType == "telefon" ? storage : "",
            "condition_state": conditionState,
            "price": priceOpen ? "" : price.trimmingCharacters(in: .whitespacesAndNewlines),
            "price_type": priceOpen ? "negotiable" : "fixed",
            "currency": currency,
            "location": location,
            "contact_phone": contactPhone.trimmingCharacters(in: .whitespacesAndNewlines),
            "description": description.trimmingCharacters(in: .whitespacesAndNewlines)
        ]
        if !phoneModelId.isEmpty { fields["phone_model_id"] = phoneModelId }
        if !phoneVariantId.isEmpty { fields["phone_variant_id"] = phoneVariantId }
        if !ram.isEmpty { fields["ram"] = ram }
        if let bat = Int(batteryHealth.trimmingCharacters(in: .whitespaces)), bat > 0 {
            fields["battery_health"] = String(bat)
        }
        if adType == "delovi" {
            if let pk = selectedPartsKind {
                fields["parts_kind"] = pk.key
                fields["category_group"] = pk.categoryGroup ?? "other_parts"
                if let eq = pk.equipmentType, !eq.isEmpty { fields["equipment_type"] = eq }
            }
            fields["originality"] = originality
            if !compatibleModels.isEmpty { fields["compatible_models"] = compatibleModels }
        }
        if adType == "servis" && !selectedServiceTypes.isEmpty {
            fields["service_types"] = selectedServiceTypes.joined(separator: ",")
        }

        let jpegList = selectedImages.compactMap { $0.jpegData(compressionQuality: 0.82) }

        do {
            let res = try await APIClient.shared.createAd(fields: fields, imageDataList: jpegList)
            if let nextToken = res.adSubmitToken, !nextToken.isEmpty { submitToken = nextToken }
            statusMessage = addAnother
                ? "Objavljeno! Možeš odmah da dodaš sledeći oglas."
                : (res.message ?? "Oglas je uspešno objavljen!")
            smartLine = ""
            modelQuery = ""
            selectedCatalogModel = nil
            phoneModelId = ""
            phoneVariantId = ""
            title = ""
            titleManuallyEdited = false
            isEditingTitle = false
            model = ""
            price = ""
            description = ""
            batteryHealth = ""
            pickerItems = []
            selectedImages = []
            await appState.refreshSession()
        } catch {
            errorMessage = error.localizedDescription
        }
    }
}

private struct CategoryTile: View {
    let title: String
    let sub: String
    let icon: String
    let selected: Bool
    let action: () -> Void

    var body: some View {
        Button(action: action) {
            VStack(spacing: 4) {
                Circle()
                    .fill(selected ? KtTheme.green : Color.gray.opacity(0.14))
                    .frame(width: 34, height: 34)
                    .overlay(Image(systemName: icon).font(.caption).foregroundStyle(selected ? .white : .primary))
                Text(title).font(.caption.weight(.bold)).foregroundStyle(.primary)
                Text(sub).font(.system(size: 10)).foregroundStyle(.secondary)
            }
            .frame(maxWidth: .infinity)
            .padding(.vertical, 10)
            .background(selected ? KtTheme.greenSoft : KtTheme.background)
            .clipShape(RoundedRectangle(cornerRadius: 12))
            .overlay(RoundedRectangle(cornerRadius: 12).stroke(selected ? KtTheme.green : KtTheme.border, lineWidth: selected ? 1.5 : 1))
        }
    }
}

private struct CameraPicker: UIViewControllerRepresentable {
    let onCapture: (UIImage) -> Void
    @Environment(\.dismiss) private var dismiss

    func makeUIViewController(context: Context) -> UIImagePickerController {
        let picker = UIImagePickerController()
        picker.sourceType = .camera
        picker.delegate = context.coordinator
        return picker
    }

    func updateUIViewController(_ uiViewController: UIImagePickerController, context: Context) {}

    func makeCoordinator() -> Coordinator { Coordinator(self) }

    final class Coordinator: NSObject, UINavigationControllerDelegate, UIImagePickerControllerDelegate {
        let parent: CameraPicker
        init(_ parent: CameraPicker) { self.parent = parent }
        func imagePickerController(_ picker: UIImagePickerController, didFinishPickingMediaWithInfo info: [UIImagePickerController.InfoKey: Any]) {
            if let img = info[.originalImage] as? UIImage { parent.onCapture(img) }
            parent.dismiss()
        }
        func imagePickerControllerDidCancel(_ picker: UIImagePickerController) { parent.dismiss() }
    }
}
