import SwiftUI
import UIKit

struct ImeiCheckView: View {
    @State private var imeiInput = ""
    @State private var services: [ImeiServiceItem] = []
    @State private var selectedKeys: Set<String> = []
    @State private var showServicePicker = false
    @State private var freeRemaining = 0
    @State private var userCredits = 0
    @State private var isChecking = false
    @State private var result: ImeiCheckResponse?
    @State private var errorMessage: String?

    private var cleanDigits: String {
        String(imeiInput.filter(\.isNumber).prefix(15))
    }

    var body: some View {
        ScrollView {
            VStack(spacing: 14) {
                VStack(alignment: .leading, spacing: 12) {
                    Label("Unesi 15-cifreni IMEI (*#06#)", systemImage: "barcode.viewfinder")
                        .font(.headline)

                    HStack {
                        TextField("IMEI broj (\(cleanDigits.count)/15)", text: $imeiInput)
                            .keyboardType(.numberPad)
                            .onChange(of: imeiInput) { val in
                                let filtered = String(val.filter(\.isNumber).prefix(15))
                                if filtered != val { imeiInput = filtered }
                            }

                        Button {
                            if let clip = UIPasteboard.general.string {
                                imeiInput = String(clip.filter(\.isNumber).prefix(15))
                            }
                        } label: {
                            Image(systemName: "doc.on.clipboard")
                                .foregroundStyle(KtTheme.green)
                        }
                    }
                    .padding(12)
                    .background(KtTheme.background)
                    .clipShape(RoundedRectangle(cornerRadius: 12))
                    .overlay(RoundedRectangle(cornerRadius: 12).stroke(KtTheme.border))

                    if !services.isEmpty {
                        Text("Dodatne provere (besplatno preostalo: \(freeRemaining) · krediti: \(userCredits) din)")
                            .font(.caption)
                            .foregroundStyle(.secondary)

                        Button {
                            showServicePicker = true
                        } label: {
                            HStack {
                                Image(systemName: "magnifyingglass")
                                    .foregroundStyle(KtTheme.green)
                                Text(selectedKeys.isEmpty ? "Pretraži i izaberi servis…" : "Izabrano servisa: \(selectedKeys.count) (promeni)")
                                    .fontWeight(.semibold)
                                    .foregroundStyle(.primary)
                                Spacer()
                                Image(systemName: "chevron.right")
                                    .font(.caption)
                                    .foregroundStyle(.secondary)
                            }
                            .padding(12)
                            .background(KtTheme.background)
                            .clipShape(RoundedRectangle(cornerRadius: 12))
                            .overlay(RoundedRectangle(cornerRadius: 12).stroke(selectedKeys.isEmpty ? KtTheme.border : KtTheme.green))
                        }

                        let selectedList = services.filter { selectedKeys.contains($0.key) }
                        if !selectedList.isEmpty {
                            ScrollView(.horizontal, showsIndicators: false) {
                                HStack(spacing: 6) {
                                    ForEach(selectedList) { srv in
                                        Button {
                                            selectedKeys.remove(srv.key)
                                        } label: {
                                            HStack(spacing: 4) {
                                                Text(srv.safeLabel)
                                                    .font(.caption.weight(.semibold))
                                                Image(systemName: "xmark.circle.fill")
                                                    .font(.caption)
                                            }
                                            .padding(.horizontal, 10)
                                            .padding(.vertical, 6)
                                            .background(KtTheme.greenSoft)
                                            .foregroundStyle(KtTheme.green)
                                            .clipShape(Capsule())
                                        }
                                    }
                                }
                            }
                        }
                    }

                    if let errorMessage {
                        Text(errorMessage)
                            .font(.footnote)
                            .foregroundStyle(.red)
                    }

                    Button {
                        Task { await runCheck() }
                    } label: {
                        Group {
                            if isChecking {
                                ProgressView().tint(.white)
                            } else {
                                Text("Proveri IMEI")
                                    .fontWeight(.bold)
                            }
                        }
                        .frame(maxWidth: .infinity)
                        .padding(.vertical, 13)
                        .background(cleanDigits.count == 15 ? KtTheme.green : Color.gray.opacity(0.4))
                        .foregroundStyle(.white)
                        .clipShape(RoundedRectangle(cornerRadius: 12))
                    }
                    .disabled(isChecking || cleanDigits.count != 15)
                }
                .padding(14)
                .background(KtTheme.cardBackground)
                .clipShape(RoundedRectangle(cornerRadius: 16))
                .overlay(RoundedRectangle(cornerRadius: 16).stroke(KtTheme.border))

                if let res = result {
                    VStack(alignment: .leading, spacing: 10) {
                        Text("Rezultat za \(res.imei ?? cleanDigits)")
                            .font(.headline)
                            .foregroundStyle(KtTheme.green)

                        if let basic = res.result {
                            if let brand = basic.brand, !brand.isEmpty {
                                HStack { Text("Brend").foregroundStyle(.secondary); Spacer(); Text(brand).fontWeight(.semibold) }
                            }
                            if let model = basic.model, !model.isEmpty {
                                HStack { Text("Model").foregroundStyle(.secondary); Spacer(); Text(model).fontWeight(.semibold) }
                            }
                            if let name = basic.name, !name.isEmpty {
                                HStack { Text("Naziv").foregroundStyle(.secondary); Spacer(); Text(name).fontWeight(.semibold) }
                            }
                        }

                        if let info = res.billingInfo, !info.isEmpty {
                            Text(info)
                                .font(.caption)
                                .foregroundStyle(.secondary)
                        }

                        if let extErr = res.extendedError, !extErr.isEmpty {
                            Text(extErr)
                                .font(.footnote)
                                .foregroundStyle(.red)
                        }

                        if let ext = res.extended, !ext.isEmpty {
                            Divider()
                            ForEach(ext.keys.sorted(), id: \.self) { k in
                                VStack(alignment: .leading, spacing: 2) {
                                    Text(k)
                                        .font(.caption.weight(.bold))
                                        .foregroundStyle(KtTheme.green)
                                    Text(ext[k] ?? "")
                                        .font(.footnote)
                                }
                                .padding(.vertical, 2)
                            }
                        }
                    }
                    .padding(14)
                    .background(KtTheme.cardBackground)
                    .clipShape(RoundedRectangle(cornerRadius: 16))
                    .overlay(RoundedRectangle(cornerRadius: 16).stroke(KtTheme.border))
                }
            }
            .padding(14)
        }
        .background(KtTheme.background)
        .navigationTitle("Provera IMEI broja")
        .navigationBarTitleDisplayMode(.inline)
        .sheet(isPresented: $showServicePicker) {
            ImeiServicePickerSheet(services: services, selectedKeys: $selectedKeys)
        }
        .task {
            if let res = try? await APIClient.shared.getImeiConfig() {
                services = res.services ?? []
                freeRemaining = res.freeRemaining ?? 0
                userCredits = res.userCredits ?? 0
            }
        }
    }

    private func runCheck() async {
        isChecking = true
        errorMessage = nil
        defer { isChecking = false }
        do {
            let res = try await APIClient.shared.checkImei(imei: cleanDigits, services: Array(selectedKeys))
            result = res
            freeRemaining = res.freeRemaining ?? freeRemaining
            userCredits = res.userCredits ?? userCredits
        } catch {
            errorMessage = error.localizedDescription
        }
    }
}

private struct ImeiServicePickerSheet: View {
    let services: [ImeiServiceItem]
    @Binding var selectedKeys: Set<String>
    @Environment(\.dismiss) private var dismiss
    @State private var query = ""

    private var filtered: [ImeiServiceItem] {
        let q = query.trimmingCharacters(in: .whitespacesAndNewlines).lowercased()
        if q.isEmpty { return services }
        return services.filter {
            $0.safeLabel.lowercased().contains(q) || $0.key.lowercased().contains(q)
        }
    }

    var body: some View {
        NavigationStack {
            List(filtered) { srv in
                let checked = selectedKeys.contains(srv.key)
                Button {
                    if checked { selectedKeys.remove(srv.key) }
                    else { selectedKeys.insert(srv.key) }
                } label: {
                    HStack {
                        Image(systemName: checked ? "checkmark.square.fill" : "square")
                            .foregroundStyle(checked ? KtTheme.green : .secondary)
                        Text("\(srv.safeLabel) (\(srv.priceLabel))")
                            .font(.subheadline)
                            .foregroundStyle(.primary)
                        Spacer()
                    }
                }
            }
            .searchable(text: $query, prompt: "Pretraži (FMI, Apple, Blacklist…)")
            .navigationTitle("Izaberi IMEI servis")
            .navigationBarTitleDisplayMode(.inline)
            .toolbar {
                ToolbarItem(placement: .topBarLeading) {
                    if !selectedKeys.isEmpty {
                        Button("Očisti sve") {
                            selectedKeys.removeAll()
                        }
                    }
                }
                ToolbarItem(placement: .topBarTrailing) {
                    Button("Gotovo") {
                        dismiss()
                    }
                    .fontWeight(.bold)
                }
            }
        }
    }
}
