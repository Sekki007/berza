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

    @State private var adType = "telefon"
    @State private var listingType = "sell"
    @State private var title = ""
    @State private var brand = "Apple"
    @State private var model = ""
    @State private var storage = "128GB"
    @State private var conditionState = "Polovno"
    @State private var batteryHealth = ""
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
                                HStack {
                                    Text("Fotografije (\(selectedImages.count)/8)")
                                        .font(.subheadline.weight(.bold))
                                    Spacer()
                                }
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
                                        CategoryTile(title: "Telefon", sub: "Telefoni, satovi", icon: "iphone", selected: adType == "telefon") { adType = "telefon" }
                                        CategoryTile(title: "Delovi", sub: "Oprema, ekrani", icon: "headphones", selected: adType == "delovi") { adType = "delovi" }
                                        CategoryTile(title: "Servis", sub: "Popravke", icon: "wrench.and.screwdriver", selected: adType == "servis") { adType = "servis" }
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

                                    ScrollView(.horizontal, showsIndicators: false) {
                                        HStack(spacing: 6) {
                                            ForEach(brands, id: \.self) { b in
                                                let sel = brand == b
                                                Button {
                                                    brand = b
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
                                }
                                .padding(12)
                                .background(KtTheme.cardBackground)
                                .clipShape(RoundedRectangle(cornerRadius: 14))
                                .overlay(RoundedRectangle(cornerRadius: 14).stroke(KtTheme.border))
                            }

                            // Model, naslov, čipovi memorije/stanja, cena i brzi tagovi
                            VStack(alignment: .leading, spacing: 12) {
                                TextField("Model (npr. iPhone 15 Pro, S24 Ultra…)", text: $model)
                                    .padding(11)
                                    .background(KtTheme.background)
                                    .clipShape(RoundedRectangle(cornerRadius: 10))
                                    .overlay(RoundedRectangle(cornerRadius: 10).stroke(KtTheme.border))

                                VStack(alignment: .leading, spacing: 4) {
                                    Text("NASLOV OGLASA")
                                        .font(.caption2.weight(.bold))
                                        .foregroundStyle(KtTheme.green)
                                    TextField("Naslov oglasa (npr. iPhone 15 Pro 256GB)", text: $title)
                                        .font(.subheadline.weight(.semibold))
                                }
                                .padding(11)
                                .background(KtTheme.greenSoft)
                                .clipShape(RoundedRectangle(cornerRadius: 10))
                                .overlay(RoundedRectangle(cornerRadius: 10).stroke(KtTheme.green.opacity(0.4)))

                                // Čipovi memorije
                                ScrollView(.horizontal, showsIndicators: false) {
                                    HStack(spacing: 6) {
                                        ForEach(storages, id: \.self) { s in
                                            let sel = storage == s
                                            Button { storage = s } label: {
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

                                // Čipovi stanja
                                ScrollView(.horizontal, showsIndicators: false) {
                                    HStack(spacing: 6) {
                                        ForEach(conditions, id: \.self) { c in
                                            let sel = conditionState == c
                                            Button { conditionState = c } label: {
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

                                // Baterija % i Opis
                                TextField("Zdravlje baterije % (opciono)", text: $batteryHealth)
                                    .keyboardType(.numberPad)
                                    .padding(11)
                                    .background(KtTheme.background)
                                    .clipShape(RoundedRectangle(cornerRadius: 10))
                                    .overlay(RoundedRectangle(cornerRadius: 10).stroke(KtTheme.border))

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
                                Task { await submit() }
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

    private func applySmartLine(_ raw: String) {
        let text = raw.trimmingCharacters(in: .whitespacesAndNewlines)
        guard !text.isEmpty else { return }
        title = text
        let low = text.lowercased()
        for b in brands where low.contains(b.lowercased()) {
            brand = b
            break
        }
        if low.contains("iphone") { brand = "Apple" }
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
    }

    private func loadBootstrap() async {
        if let res = try? await APIClient.shared.getCreateAdBootstrap() {
            if let t = res.adSubmitToken, !t.isEmpty { submitToken = t }
            if let b = res.brands, !b.isEmpty { brands = b }
            if let c = res.cities, !c.isEmpty { cities = c }
            if let s = res.storages, !s.isEmpty { storages = s }
            if let cond = res.conditions, !cond.isEmpty { conditions = cond }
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

    private func submit() async {
        isSubmitting = true
        errorMessage = nil
        statusMessage = nil
        defer { isSubmitting = false }

        var fields: [String: String] = [
            "ad_submit_token": submitToken,
            "ad_type": adType,
            "listing_type": listingType,
            "device_type": adType == "telefon" ? "phone" : adType,
            "title": title.trimmingCharacters(in: .whitespacesAndNewlines),
            "brand": brand,
            "model": model.trimmingCharacters(in: .whitespacesAndNewlines),
            "storage": storage,
            "condition_state": conditionState,
            "price": priceOpen ? "" : price.trimmingCharacters(in: .whitespacesAndNewlines),
            "price_type": priceOpen ? "negotiable" : "fixed",
            "currency": currency,
            "location": location,
            "contact_phone": contactPhone.trimmingCharacters(in: .whitespacesAndNewlines),
            "description": description.trimmingCharacters(in: .whitespacesAndNewlines)
        ]
        if let bat = Int(batteryHealth.trimmingCharacters(in: .whitespaces)), bat > 0 {
            fields["battery_health"] = String(bat)
        }

        let jpegList = selectedImages.compactMap { $0.jpegData(compressionQuality: 0.82) }

        do {
            let res = try await APIClient.shared.createAd(fields: fields, imageDataList: jpegList)
            if let nextToken = res.adSubmitToken, !nextToken.isEmpty { submitToken = nextToken }
            statusMessage = res.message ?? "Oglas je uspešno objavljen!"
            smartLine = ""
            title = ""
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
