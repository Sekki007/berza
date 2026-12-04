import SwiftUI

struct NotificationsView: View {
    @State private var items: [AppNotification] = []
    @State private var isLoading = true

    var body: some View {
        List {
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
        }
    }
}
