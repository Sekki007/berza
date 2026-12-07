import SwiftUI

struct MyAdsView: View {
    @State private var items: [AdCard] = []
    @State private var filter = "all"
    @State private var isLoading = true
    @State private var statusMessage: String?
    @State private var editingAd: AdCard?

    private let filters: [(label: String, key: String)] = [
        ("Svi", "all"),
        ("Aktivni", "active"),
        ("Prodati", "sold"),
        ("Neaktivni", "inactive")
    ]

    var body: some View {
        VStack(spacing: 0) {
            Picker("Filter", selection: $filter) {
                ForEach(filters, id: \.key) { item in
                    Text(item.label).tag(item.key)
                }
            }
            .pickerStyle(.segmented)
            .padding(.horizontal, 14)
            .padding(.vertical, 8)
            .onChange(of: filter) { _ in
                Task { await load() }
            }

            if let statusMessage {
                Text(statusMessage)
                    .font(.caption)
                    .foregroundStyle(KtTheme.green)
                    .padding(.horizontal, 14)
                    .padding(.bottom, 6)
            }

            List {
                if isLoading && items.isEmpty {
                    ProgressView("Učitavanje oglasa…")
                } else if items.isEmpty {
                    Text("Nema oglasa u ovoj kategoriji.")
                        .foregroundStyle(.secondary)
                } else {
                    ForEach(items) { ad in
                        VStack(alignment: .leading, spacing: 8) {
                            NavigationLink(value: ad) {
                                AdRowCard(ad: ad)
                            }
                            HStack(spacing: 6) {
                                Button("Izmeni") {
                                    editingAd = ad
                                }
                                .buttonStyle(.bordered)
                                .font(.caption)

                                Button(ad.isSold == true ? "Vrati" : "Prodato") {
                                    Task {
                                        _ = try? await APIClient.shared.toggleAdSold(adId: ad.id)
                                        await load()
                                    }
                                }
                                .buttonStyle(.bordered)
                                .font(.caption)

                                Button("Obnovi") {
                                    Task {
                                        do {
                                            let res = try await APIClient.shared.renewAd(adId: ad.id)
                                            statusMessage = res.message ?? "Oglas je obnovljen."
                                            await load()
                                        } catch {
                                            statusMessage = error.localizedDescription
                                        }
                                    }
                                }
                                .buttonStyle(.bordered)
                                .font(.caption)

                                Spacer()

                                Button("Obriši", role: .destructive) {
                                    Task {
                                        _ = try? await APIClient.shared.deleteAd(adId: ad.id)
                                        await load()
                                    }
                                }
                                .buttonStyle(.bordered)
                                .font(.caption)
                            }
                        }
                        .listRowInsets(EdgeInsets(top: 6, leading: 14, bottom: 6, trailing: 14))
                        .listRowSeparator(.hidden)
                        .listRowBackground(Color.clear)
                    }
                }
            }
            .listStyle(.plain)
            .refreshable {
                await load()
            }
        }
        .background(KtTheme.background)
        .navigationTitle("Moji oglasi")
        .navigationBarTitleDisplayMode(.inline)
        .sheet(item: $editingAd) { ad in
            QuickEditAdSheet(ad: ad) { msg in
                statusMessage = msg
                Task { await load() }
            }
        }
        .navigationDestination(for: AdCard.self) { ad in
            AdDetailView(adId: ad.id, initialAd: ad)
        }
        .task {
            await load()
        }
    }

    private func load() async {
        isLoading = true
        defer { isLoading = false }
        if let res = try? await APIClient.shared.getMyAds(filter: filter) {
            items = res.items ?? []
        }
    }
}

private struct QuickEditAdSheet: View {
    let ad: AdCard
    let onSaved: (String) -> Void

    @Environment(\.dismiss) private var dismiss
    @State private var title: String
    @State private var price: String
    @State private var priceOpen: Bool
    @State private var currency: String
    @State private var conditionState: String
    @State private var description: String
    @State private var isSaving = false
    @State private var errorMessage: String?

    private let conditions = ["Novo", "Kao novo", "Polovno", "Oštećeno/Za delove"]

    init(ad: AdCard, onSaved: @escaping (String) -> Void) {
        self.ad = ad
        self.onSaved = onSaved
        _title = State(initialValue: ad.safeTitle)
        _price = State(initialValue: ad.price?.filter(\.isNumber) ?? "")
        _priceOpen = State(initialValue: ad.price?.lowercased().contains("dogovor") ?? false)
        _currency = State(initialValue: (ad.price?.lowercased().contains("din") ?? false) ? "rsd" : "eur")
        _conditionState = State(initialValue: ad.conditionState?.isEmpty == false ? (ad.conditionState ?? "Kao novo") : "Kao novo")
        _description = State(initialValue: ad.description ?? "")
    }

    var body: some View {
        NavigationStack {
            Form {
                Section("Izmena oglasa") {
                    TextField("Naslov", text: $title)
                    Toggle("Cena po dogovoru", isOn: $priceOpen)
                    if !priceOpen {
                        HStack {
                            TextField("Cena", text: $price).keyboardType(.numberPad)
                            Picker("Valuta", selection: $currency) {
                                Text("EUR (€)").tag("eur")
                                Text("RSD (din)").tag("rsd")
                            }
                            .labelsHidden()
                        }
                    }
                    Picker("Stanje", selection: $conditionState) {
                        ForEach(conditions, id: \.self) { c in
                            Text(c).tag(c)
                        }
                    }
                    TextField("Opis", text: $description, axis: .vertical)
                        .lineLimit(3...6)
                }

                if let errorMessage {
                    Section {
                        Text(errorMessage).font(.footnote).foregroundStyle(.red)
                    }
                }
            }
            .navigationTitle("Brza izmena")
            .navigationBarTitleDisplayMode(.inline)
            .toolbar {
                ToolbarItem(placement: .topBarLeading) {
                    Button("Otkaži") { dismiss() }
                }
                ToolbarItem(placement: .topBarTrailing) {
                    Button("Sačuvaj") {
                        Task { await save() }
                    }
                    .fontWeight(.bold)
                    .disabled(isSaving || title.trimmingCharacters(in: .whitespaces).isEmpty)
                }
            }
        }
    }

    private func save() async {
        isSaving = true
        errorMessage = nil
        defer { isSaving = false }
        do {
            let res = try await APIClient.shared.quickEditAd(
                adId: ad.id,
                title: title.trimmingCharacters(in: .whitespacesAndNewlines),
                price: priceOpen ? "" : price.trimmingCharacters(in: .whitespacesAndNewlines),
                priceType: priceOpen ? "negotiable" : "fixed",
                currency: currency,
                conditionState: conditionState,
                description: description.trimmingCharacters(in: .whitespacesAndNewlines)
            )
            onSaved(res.message ?? "Oglas je izmenjen.")
            dismiss()
        } catch {
            errorMessage = error.localizedDescription
        }
    }
}
