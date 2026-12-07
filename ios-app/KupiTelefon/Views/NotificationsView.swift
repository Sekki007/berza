import SwiftUI

struct NotificationsView: View {
    @State private var items: [AppNotification] = []
    @State private var availableBrands: [String] = []
    @State private var newAdAlerts = false
    @State private var priceDropAlerts = true
    @State private var selectedBrands: Set<String> = []
    @State private var alertCity = ""

    @State private var isLoading = true
    @State private var isSavingPrefs = false
    @State private var prefsMessage: String?

    var body: some View {
        List {
            Section("Podešavanja alarma") {
                Toggle("Novi oglasi (brend / grad)", isOn: $newAdAlerts)
                Toggle("Pad cene omiljenih oglasa", isOn: $priceDropAlerts)

                if newAdAlerts {
                    TextField("Grad (opciono, npr. Beograd)", text: $alertCity)
                    if !availableBrands.isEmpty {
                        ScrollView(.horizontal, showsIndicators: false) {
                            HStack(spacing: 6) {
                                ForEach(availableBrands, id: \.self) { b in
                                    let sel = selectedBrands.contains(b)
                                    Button {
                                        if sel { selectedBrands.remove(b) }
                                        else { selectedBrands.insert(b) }
                                    } label: {
                                        Text(b)
                                            .font(.caption.weight(.semibold))
                                            .padding(.horizontal, 10)
                                            .padding(.vertical, 5)
                                            .background(sel ? KtTheme.green : KtTheme.background)
                                            .foregroundStyle(sel ? .white : .primary)
                                            .clipShape(Capsule())
                                            .overlay(Capsule().stroke(sel ? KtTheme.green : KtTheme.border))
                                    }
                                    .buttonStyle(.plain)
                                }
                            }
                            .padding(.vertical, 4)
                        }
                    }
                }

                if let prefsMessage {
                    Text(prefsMessage)
                        .font(.caption)
                        .foregroundStyle(KtTheme.green)
                }

                Button {
                    Task { await savePrefs() }
                } label: {
                    if isSavingPrefs { ProgressView() }
                    else { Text("Sačuvaj podešavanja").fontWeight(.semibold) }
                }
                .disabled(isSavingPrefs)
            }

            Section("Istorija obaveštenja") {
                if isLoading && items.isEmpty {
                    ProgressView("Učitavanje obaveštenja…")
                } else if items.isEmpty {
                    Text("Nema novih obaveštenja.")
                        .foregroundStyle(.secondary)
                } else {
                    ForEach(items) { item in
                        VStack(alignment: .leading, spacing: 4) {
                            HStack {
                                Text(item.title ?? "Obaveštenje")
                                    .font(.subheadline.weight(item.isRead == true ? .regular : .bold))
                                Spacer()
                                Text(item.relative ?? "")
                                    .font(.caption2)
                                    .foregroundStyle(.secondary)
                            }
                            if let body = item.body, !body.isEmpty {
                                Text(body)
                                    .font(.caption)
                                    .foregroundStyle(.secondary)
                            }
                        }
                        .padding(.vertical, 3)
                    }
                }
            }
        }
        .navigationTitle("Obaveštenja")
        .navigationBarTitleDisplayMode(.inline)
        .toolbar {
            ToolbarItem(placement: .topBarTrailing) {
                if !items.isEmpty {
                    Button("Pročitano sve") {
                        Task {
                            try? await APIClient.shared.markAllNotificationsRead()
                            await load()
                        }
                    }
                }
            }
        }
        .refreshable {
            await load()
        }
        .task {
            await load()
        }
    }

    private func load() async {
        isLoading = true
        defer { isLoading = false }
        if let res = try? await APIClient.shared.getNotifications() {
            items = res.items ?? []
            availableBrands = res.availableBrands ?? []
            if let p = res.prefs {
                newAdAlerts = p.newAdAlertsEnabled ?? false
                priceDropAlerts = p.priceDropAlertsEnabled ?? true
                selectedBrands = Set(p.alertBrands ?? [])
                alertCity = p.alertCity ?? ""
            }
        }
    }

    private func savePrefs() async {
        isSavingPrefs = true
        prefsMessage = nil
        defer { isSavingPrefs = false }
        if let res = try? await APIClient.shared.saveNotificationPrefs(
            newAdAlerts: newAdAlerts,
            priceDropAlerts: priceDropAlerts,
            brands: Array(selectedBrands),
            city: alertCity.trimmingCharacters(in: .whitespacesAndNewlines)
        ) {
            prefsMessage = res.message ?? "Podešavanja su sačuvana."
        }
    }
}
