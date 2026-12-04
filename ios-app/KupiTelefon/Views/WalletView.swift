import SwiftUI

struct WalletView: View {
    @State private var wallet: WalletResponse?
    @State private var isLoading = true
    @State private var isRequesting = false
    @State private var statusMessage: String?

    var body: some View {
        List {
            if isLoading && wallet == nil {
                ProgressView("Učitavanje novčanika…")
            } else if let w = wallet {
                Section {
                    VStack(alignment: .leading, spacing: 6) {
                        Text("Trenutno stanje")
                            .font(.caption)
                            .foregroundStyle(.secondary)
                        Text("\(w.balance ?? 0) \(w.currencyLabel ?? "din")")
                            .font(.largeTitle.weight(.heavy))
                            .foregroundStyle(KtTheme.green)
                    }
                    .padding(.vertical, 6)
                }

                if let info = w.paymentInfo, !info.isEmpty {
                    Section("Uputstvo za uplatu") {
                        Text(info)
                            .font(.footnote)
                    }
                }

                let amounts = w.topupAmounts ?? []
                if w.creditsEnabled == true && !amounts.isEmpty {
                    Section("Zatraži dopunu kredita") {
                        ScrollView(.horizontal, showsIndicators: false) {
                            HStack(spacing: 8) {
                                ForEach(amounts, id: \.self) { amount in
                                    Button {
                                        Task { await requestTopup(amount) }
                                    } label: {
                                        Text("+\(amount) \(w.currencyLabel ?? "din")")
                                            .font(.subheadline.weight(.bold))
                                            .padding(.horizontal, 14)
                                            .padding(.vertical, 9)
                                            .background(KtTheme.greenSoft)
                                            .foregroundStyle(KtTheme.green)
                                            .clipShape(RoundedRectangle(cornerRadius: 10))
                                    }
                                    .disabled(isRequesting)
                                }
                            }
                            .padding(.vertical, 4)
                        }
                        if let statusMessage {
                            Text(statusMessage)
                                .font(.footnote)
                                .foregroundStyle(KtTheme.green)
                        }
                    }
                }

                let deposits = w.deposits ?? []
                if !deposits.isEmpty {
                    Section("Zahtevi za dopunu") {
                        ForEach(deposits) { dep in
                            HStack {
                                VStack(alignment: .leading, spacing: 2) {
                                    Text("\(dep.amount ?? 0) \(w.currencyLabel ?? "din")")
                                        .fontWeight(.semibold)
                                    if let ref = dep.reference, !ref.isEmpty {
                                        Text("Poziv: \(ref)")
                                            .font(.caption)
                                            .foregroundStyle(.secondary)
                                    }
                                }
                                Spacer()
                                Text(dep.status ?? "pending")
                                    .font(.caption.weight(.bold))
                                    .foregroundStyle(.secondary)
                            }
                        }
                    }
                }

                let txs = w.transactions ?? []
                if !txs.isEmpty {
                    Section("Transakcije") {
                        ForEach(txs) { tx in
                            HStack {
                                VStack(alignment: .leading, spacing: 2) {
                                    Text(tx.note ?? tx.type ?? "Transakcija")
                                        .font(.subheadline)
                                    Text(tx.createdAt ?? "")
                                        .font(.caption2)
                                        .foregroundStyle(.secondary)
                                }
                                Spacer()
                                let amt = tx.amount ?? 0
                                Text((amt > 0 ? "+" : "") + "\(amt)")
                                    .fontWeight(.bold)
                                    .foregroundStyle(amt >= 0 ? KtTheme.green : .red)
                            }
                        }
                    }
                }
            }
        }
        .navigationTitle("Novčanik i krediti")
        .navigationBarTitleDisplayMode(.inline)
        .refreshable {
            await loadWallet()
        }
        .task {
            await loadWallet()
        }
    }

    private func loadWallet() async {
        isLoading = true
        defer { isLoading = false }
        if let res = try? await APIClient.shared.getWallet() {
            wallet = res
        }
    }

    private func requestTopup(_ amount: Int) async {
        isRequesting = true
        statusMessage = nil
        defer { isRequesting = false }
        do {
            let res = try await APIClient.shared.requestCreditDeposit(amount: amount)
            wallet = res
            statusMessage = res.message ?? "Zahtev je evidentiran."
        } catch {
            statusMessage = error.localizedDescription
        }
    }
}
