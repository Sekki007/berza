import SwiftUI
import PhotosUI

struct CreateAdView: View {
    @EnvironmentObject private var appState: AppState
    @State private var submitToken = ""
    @State private var brands: [String] = ["Apple", "Samsung", "Xiaomi", "Huawei", "Google", "OnePlus", "Honor", "Realme"]
    @State private var cities: [String] = ["Beograd", "Novi Sad", "Niš", "Kragujevac", "Subotica"]
    @State private var storages: [String] = ["64GB", "128GB", "256GB", "512GB", "1TB"]
    @State private var conditions: [String] = ["Novo", "Kao novo", "Polovno", "Oštećeno/Za delove"]

    @State private var listingType = "sell"
    @State private var title = ""
    @State private var brand = "Apple"
    @State private var model = ""
    @State private var storage = "128GB"
    @State private var conditionState = "Kao novo"
    @State private var batteryHealth = ""
    @State private var price = ""
    @State private var priceOpen = false
    @State private var currency = "eur"
    @State private var location = "Beograd"
    @State private var contactPhone = ""
    @State private var description = ""

    @State private var pickerItems: [PhotosPickerItem] = []
    @State private var selectedImages: [UIImage] = []
    @State private var isSubmitting = false
    @State private var statusMessage: String?
    @State private var errorMessage: String?

    var body: some View {
        NavigationStack {
            Group {
                if appState.user == nil {
                    VStack(spacing: 12) {
                        Image(systemName: "plus.circle")
                            .font(.largeTitle)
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
                    Form {
                        Section("Fotografije (do 8)") {
                            PhotosPicker(selection: $pickerItems, maxSelectionCount: 8, matching: .images) {
                                Label(
                                    selectedImages.isEmpty ? "Izaberi slike iz galerije" : "Izabrano slika: \(selectedImages.count) (promeni)",
                                    systemImage: "photo.on.rectangle.angled"
                                )
                                .foregroundStyle(KtTheme.green)
                            }
                            .onChange(of: pickerItems) { newItems in
                                Task { await loadPickedImages(newItems) }
                            }

                            if !selectedImages.isEmpty {
                                ScrollView(.horizontal, showsIndicators: false) {
                                    HStack(spacing: 8) {
                                        ForEach(Array(selectedImages.enumerated()), id: \.offset) { idx, img in
                                            ZStack(alignment: .topTrailing) {
                                                Image(uiImage: img)
                                                    .resizable()
                                                    .scaledToFill()
                                                    .frame(width: 76, height: 76)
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
                                    .padding(.vertical, 4)
                                }
                            }
                        }

                        Section("Osnovni podaci") {
                            Picker("Tip oglasa", selection: $listingType) {
                                Text("Prodaja").tag("sell")
                                Text("Zamena").tag("swap")
                                Text("Otkup").tag("buy")
                            }
                            .pickerStyle(.segmented)

                            TextField("Naslov oglasa (npr. iPhone 15 Pro 256GB)", text: $title)

                            Picker("Brend", selection: $brand) {
                                ForEach(brands, id: \.self) { b in
                                    Text(b).tag(b)
                                }
                            }

                            TextField("Model (npr. iPhone 15 Pro)", text: $model)

                            Picker("Memorija", selection: $storage) {
                                ForEach(storages, id: \.self) { s in
                                    Text(s).tag(s)
                                }
                            }

                            Picker("Stanje", selection: $conditionState) {
                                ForEach(conditions, id: \.self) { c in
                                    Text(c).tag(c)
                                }
                            }

                            TextField("Zdravlje baterije % (opciono)", text: $batteryHealth)
                                .keyboardType(.numberPad)
                        }

                        Section("Cena i kontakt") {
                            Toggle("Cena po dogovoru", isOn: $priceOpen)
                            if !priceOpen {
                                HStack {
                                    TextField("Cena", text: $price)
                                        .keyboardType(.numberPad)
                                    Picker("Valuta", selection: $currency) {
                                        Text("EUR (€)").tag("eur")
                                        Text("RSD (din)").tag("rsd")
                                    }
                                    .pickerStyle(.menu)
                                    .labelsHidden()
                                }
                            }

                            Picker("Grad", selection: $location) {
                                ForEach(cities, id: \.self) { c in
                                    Text(c).tag(c)
                                }
                            }

                            TextField("Kontakt telefon", text: $contactPhone)
                                .keyboardType(.phonePad)
                        }

                        Section("Opis") {
                            TextField("Detaljan opis uređaja, opreme, garancije…", text: $description, axis: .vertical)
                                .lineLimit(4...8)
                        }

                        if let errorMessage {
                            Section {
                                Text(errorMessage)
                                    .font(.footnote)
                                    .foregroundStyle(.red)
                            }
                        }

                        if let statusMessage {
                            Section {
                                Text(statusMessage)
                                    .font(.footnote)
                                    .foregroundStyle(KtTheme.green)
                            }
                        }

                        Section {
                            Button {
                                Task { await submit() }
                            } label: {
                                Group {
                                    if isSubmitting {
                                        ProgressView()
                                    } else {
                                        Text("Objavi oglas")
                                            .fontWeight(.bold)
                                            .frame(maxWidth: .infinity)
                                    }
                                }
                            }
                            .disabled(isSubmitting || title.trimmingCharacters(in: .whitespaces).isEmpty)
                        }
                    }
                }
            }
            .navigationTitle("Postavi oglas")
            .task(id: appState.user?.id) {
                if appState.user != nil {
                    await loadBootstrap()
                }
            }
        }
    }

    private func loadBootstrap() async {
        if let res = try? await APIClient.shared.getCreateAdBootstrap() {
            if let t = res.adSubmitToken, !t.isEmpty { submitToken = t }
            if let b = res.brands, !b.isEmpty {
                brands = b
                if !b.contains(brand), let first = b.first { brand = first }
            }
            if let c = res.cities, !c.isEmpty {
                cities = c
                if let ul = res.userLocation, !ul.isEmpty { location = ul }
                else if !c.contains(location), let first = c.first { location = first }
            }
            if let s = res.storages, !s.isEmpty { storages = s }
            if let cond = res.conditions, !cond.isEmpty { conditions = cond }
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
            "ad_type": "telefon",
            "listing_type": listingType,
            "device_type": "phone",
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
            title = ""
            model = ""
            price = ""
            description = ""
            batteryHealth = ""
            pickerItems = []
            selectedImages = []
        } catch {
            errorMessage = error.localizedDescription
        }
    }
}
