import SwiftUI

struct SavedSearchesView: View {
    @State private var items: [SavedSearchItem] = []
    @State private var isLoading = true

    var body: some View {
        List {
            if isLoading && items.isEmpty {
                ProgressView("Učitavanje pretraga…")
            } else if items.isEmpty {
                Text("Nemaš sačuvanih pretraga. Sačuvaj pretragu iz filtera na ekranu Oglasi.")
                    .font(.subheadline)
                    .foregroundStyle(.secondary)
            } else {
                ForEach(items) { item in
                    VStack(alignment: .leading, spacing: 6) {
                        HStack {
                            Text(item.name ?? "Pretraga")
                                .font(.headline)
                            Spacer()
                            if let matches = item.matchCount, matches > 0 {
                                Text("\(matches) oglasa")
                                    .font(.caption.weight(.bold))
                                    .padding(.horizontal, 8)
                                    .padding(.vertical, 3)
                                    .background(KtTheme.greenSoft)
                                    .foregroundStyle(KtTheme.green)
                                    .clipShape(Capsule())
                            }
                        }

                        if let sum = item.summary, !sum.isEmpty {
                            Text(sum)
                                .font(.caption)
                                .foregroundStyle(.secondary)
                        }

                        HStack {
                            Toggle("Alarm za nove oglase", isOn: Binding(
                                get: { item.alertEnabled ?? true },
                                set: { newVal in
                                    Task {
                                        _ = try? await APIClient.shared.toggleSavedSearchAlert(id: item.id, enabled: newVal)
                                        await load()
                                    }
                                }
                            ))
                            .font(.caption)
                        }

                        Button("Obriši", role: .destructive) {
                            Task {
                                _ = try? await APIClient.shared.deleteSavedSearch(id: item.id)
                                await load()
                            }
                        }
                        .font(.caption)
                    }
                    .padding(.vertical, 4)
                }
            }
        }
        .navigationTitle("Sačuvane pretrage")
        .navigationBarTitleDisplayMode(.inline)
        .refreshable { await load() }
        .task { await load() }
    }

    private func load() async {
        isLoading = true
        defer { isLoading = false }
        if let res = try? await APIClient.shared.getSavedSearches() {
            items = res.items ?? []
        }
    }
}
