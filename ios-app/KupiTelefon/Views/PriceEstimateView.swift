import SwiftUI

struct PriceEstimateView: View {
    @State private var models: [PriceEstimateModelOption] = []
    @State private var conditions: [KeyLabelOption] = []
    @State private var batteryBands: [KeyLabelOption] = []
    @State private var adjustments: [PriceEstimateAdjustment] = []

    @State private var selectedModel: PriceEstimateModelOption?
    @State private var selectedStorage = ""
    @State private var selectedCondition = "like"
    @State private var selectedBattery = "unknown"
    @State private var selectedAdjustments: Set<String> = []

    @State private var showModelPicker = false
    @State private var isLoading = true
    @State private var isCalculating = false
    @State private var result: PriceEstimateResultResponse?
    @State private var errorMessage: String?

    var body: some View {
        Form {
            if isLoading {
                ProgressView("Učitavanje modela…")
            } else {
                Section("Izaberi telefon") {
                    Button {
                        showModelPicker = true
                    } label: {
                        HStack {
                            Text("Model")
                                .foregroundStyle(.primary)
                            Spacer()
                            Text(selectedModel?.safeLabel ?? "Izaberi model…")
                                .foregroundStyle(selectedModel == nil ? .secondary : KtTheme.green)
                                .fontWeight(.semibold)
                        }
                    }

                    if let storages = selectedModel?.storages, !storages.isEmpty {
                        Picker("Memorija", selection: $selectedStorage) {
                            Text("Bilo koja").tag("")
                            ForEach(storages, id: \.self) { s in
                                Text(s).tag(s)
                            }
                        }
                    }

                    if !conditions.isEmpty {
                        Picker("Stanje", selection: $selectedCondition) {
                            ForEach(conditions) { c in
                                Text(c.safeLabel).tag(c.key)
                            }
                        }
                    }

                    if !batteryBands.isEmpty {
                        Picker("Baterija", selection: $selectedBattery) {
                            ForEach(batteryBands) { b in
                                Text(b.safeLabel).tag(b.key)
                            }
                        }
                    }
                }

                if !adjustments.isEmpty {
                    Section("Dodatno") {
                        ForEach(adjustments) { adj in
                            let checked = selectedAdjustments.contains(adj.key)
                            Button {
                                if checked { selectedAdjustments.remove(adj.key) }
                                else { selectedAdjustments.insert(adj.key) }
                            } label: {
                                HStack {
                                    Image(systemName: checked ? "checkmark.square.fill" : "square")
                                        .foregroundStyle(checked ? KtTheme.green : .secondary)
                                    Text(adj.safeLabel)
                                        .foregroundStyle(.primary)
                                    Spacer()
                                }
                            }
                        }
                    }
                }

                Section {
                    Button {
                        Task { await calculate() }
                    } label: {
                        if isCalculating {
                            ProgressView()
                        } else {
                            Text("Izračunaj procenu cene")
                                .fontWeight(.bold)
                                .frame(maxWidth: .infinity)
                        }
                    }
                    .disabled(isCalculating || selectedModel == nil)
                }

                if let errorMessage {
                    Section {
                        Text(errorMessage).foregroundStyle(.red).font(.footnote)
                    }
                }

                if let res = result {
                    Section("Procenjena vrednost") {
                        if res.ok == true, let val = res.value, val > 0 {
                            VStack(alignment: .leading, spacing: 8) {
                                Text("\(val) €")
                                    .font(.largeTitle.weight(.heavy))
                                    .foregroundStyle(KtTheme.green)
                                HStack {
                                    Text("Opseg: \(res.low ?? val) € – \(res.high ?? val) €")
                                    Spacer()
                                    if let qs = res.quickSale, qs > 0 {
                                        Text("Brza prodaja: \(qs) €")
                                    }
                                }
                                .font(.caption)
                                .foregroundStyle(.secondary)
                            }
                            .padding(.vertical, 4)

                            if let lines = res.lines {
                                ForEach(lines, id: \.self) { l in
                                    HStack {
                                        Text(l.label ?? "").font(.caption).foregroundStyle(.secondary)
                                        Spacer()
                                        Text(l.value ?? "").font(.caption.weight(.semibold))
                                    }
                                }
                            }
                        } else {
                            Text(res.message ?? res.reason ?? "Nema dovoljno oglasa za ovaj model.")
                                .font(.footnote)
                                .foregroundStyle(.secondary)
                        }
                    }
                }
            }
        }
        .navigationTitle("Procena cene telefona")
        .navigationBarTitleDisplayMode(.inline)
        .sheet(isPresented: $showModelPicker) {
            ModelPickerSheet(models: models, selectedModel: $selectedModel, selectedStorage: $selectedStorage)
        }
        .task {
            await loadBootstrap()
        }
    }

    private func loadBootstrap() async {
        isLoading = true
        defer { isLoading = false }
        if let res = try? await APIClient.shared.getPriceEstimateBootstrap() {
            models = res.models ?? []
            conditions = res.conditions ?? []
            batteryBands = res.batteryBands ?? []
            adjustments = res.adjustments ?? []
            if let first = models.first {
                selectedModel = first
                selectedStorage = first.storages?.first ?? ""
            }
        }
    }

    private func calculate() async {
        guard let model = selectedModel else { return }
        isCalculating = true
        errorMessage = nil
        defer { isCalculating = false }
        do {
            result = try await APIClient.shared.calculatePriceEstimate(
                modelId: model.id,
                storage: selectedStorage,
                condition: selectedCondition,
                battery: selectedBattery,
                adjustments: Array(selectedAdjustments)
            )
        } catch {
            errorMessage = error.localizedDescription
        }
    }
}

private struct ModelPickerSheet: View {
    let models: [PriceEstimateModelOption]
    @Binding var selectedModel: PriceEstimateModelOption?
    @Binding var selectedStorage: String
    @Environment(\.dismiss) private var dismiss
    @State private var query = ""

    private var filtered: [PriceEstimateModelOption] {
        let q = query.trimmingCharacters(in: .whitespacesAndNewlines).lowercased()
        if q.isEmpty { return models }
        return models.filter { $0.safeLabel.lowercased().contains(q) }
    }

    var body: some View {
        NavigationStack {
            List(filtered) { item in
                Button {
                    selectedModel = item
                    selectedStorage = item.storages?.first ?? ""
                    dismiss()
                } label: {
                    HStack {
                        Text(item.safeLabel)
                            .foregroundStyle(.primary)
                        Spacer()
                        if item.id == selectedModel?.id {
                            Image(systemName: "checkmark").foregroundStyle(KtTheme.green)
                        }
                    }
                }
            }
            .searchable(text: $query, prompt: "Pretraži model…")
            .navigationTitle("Izaberi model")
            .navigationBarTitleDisplayMode(.inline)
            .toolbar {
                ToolbarItem(placement: .topBarTrailing) {
                    Button("Zatvori") { dismiss() }
                }
            }
        }
    }
}
