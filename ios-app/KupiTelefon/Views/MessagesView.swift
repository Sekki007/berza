import SwiftUI

struct MessagesView: View {
    @EnvironmentObject private var appState: AppState
    @State private var threads: [MessageThread] = []
    @State private var isLoading = true
    @State private var errorMessage: String?

    var body: some View {
        NavigationStack {
            Group {
                if appState.user == nil {
                    VStack(spacing: 12) {
                        Image(systemName: "bubble.left.and.bubble.right")
                            .font(.largeTitle)
                            .foregroundStyle(.secondary)
                        Text("Prijavi se da vidiš poruke")
                            .font(.headline)
                        Text("Razgovori sa kupcima i prodavcima biće prikazani ovde.")
                            .font(.subheadline)
                            .foregroundStyle(.secondary)
                            .multilineTextAlignment(.center)
                    }
                    .padding()
                } else if isLoading && threads.isEmpty {
                    ProgressView("Učitavanje poruka…")
                } else if let errorMessage, threads.isEmpty {
                    VStack(spacing: 12) {
                        Text(errorMessage).foregroundStyle(.secondary)
                        Button("Pokušaj ponovo") {
                            Task { await loadThreads() }
                        }
                        .buttonStyle(.borderedProminent)
                    }
                    .padding()
                } else if threads.isEmpty {
                    VStack(spacing: 10) {
                        Image(systemName: "tray")
                            .font(.largeTitle)
                            .foregroundStyle(.secondary)
                        Text("Još nema poruka")
                            .font(.headline)
                    }
                    .padding()
                } else {
                    List(threads) { thread in
                        NavigationLink(value: thread) {
                            HStack(spacing: 12) {
                                Circle()
                                    .fill(KtTheme.greenSoft)
                                    .frame(width: 44, height: 44)
                                    .overlay(
                                        Text(String((thread.partnerName ?? "K").prefix(1)).uppercased())
                                            .font(.headline)
                                            .foregroundStyle(KtTheme.green)
                                    )
                                VStack(alignment: .leading, spacing: 4) {
                                    HStack {
                                        Text(thread.partnerName ?? "Korisnik")
                                            .font(.subheadline.weight(.bold))
                                        Spacer()
                                        Text(thread.relative ?? "")
                                            .font(.caption2)
                                            .foregroundStyle(.secondary)
                                    }
                                    if let adTitle = thread.adTitle, !adTitle.isEmpty {
                                        Text(adTitle)
                                            .font(.caption.weight(.semibold))
                                            .foregroundStyle(KtTheme.green)
                                            .lineLimit(1)
                                    }
                                    HStack {
                                        Text(thread.lastBody ?? "")
                                            .font(.caption)
                                            .foregroundStyle(.secondary)
                                            .lineLimit(1)
                                        Spacer()
                                        if let unread = thread.unread, unread > 0 {
                                            Text("\(unread)")
                                                .font(.caption2.weight(.bold))
                                                .padding(.horizontal, 7)
                                                .padding(.vertical, 2)
                                                .background(KtTheme.green)
                                                .foregroundStyle(.white)
                                                .clipShape(Capsule())
                                        }
                                    }
                                }
                            }
                            .padding(.vertical, 4)
                        }
                    }
                    .listStyle(.plain)
                    .refreshable {
                        await loadThreads()
                    }
                }
            }
            .background(KtTheme.background)
            .navigationTitle("Poruke")
            .navigationDestination(for: MessageThread.self) { thread in
                ChatThreadView(
                    adId: thread.adId ?? 0,
                    partnerId: thread.partnerId ?? 0,
                    partnerName: thread.partnerName ?? "Korisnik",
                    adTitle: thread.adTitle ?? ""
                )
            }
            .task(id: appState.user?.id) {
                if appState.user != nil {
                    await loadThreads()
                } else {
                    threads = []
                    isLoading = false
                }
            }
        }
    }

    private func loadThreads() async {
        isLoading = true
        errorMessage = nil
        do {
            let res = try await APIClient.shared.getThreads()
            threads = res.threads ?? []
        } catch {
            errorMessage = error.localizedDescription
        }
        isLoading = false
    }
}

struct ChatThreadView: View {
    let adId: Int
    let partnerId: Int
    let partnerName: String
    let adTitle: String

    @State private var messages: [ChatMessage] = []
    @State private var draft = ""
    @State private var isLoading = true
    @State private var isSending = false
    @State private var errorMessage: String?

    var body: some View {
        VStack(spacing: 0) {
            if !adTitle.isEmpty {
                HStack {
                    Image(systemName: "tag")
                        .font(.caption)
                        .foregroundStyle(KtTheme.green)
                    Text(adTitle)
                        .font(.caption.weight(.semibold))
                        .lineLimit(1)
                    Spacer()
                }
                .padding(.horizontal, 14)
                .padding(.vertical, 8)
                .background(KtTheme.greenSoft)
            }

            ScrollViewReader { proxy in
                ScrollView {
                    LazyVStack(spacing: 8) {
                        if isLoading && messages.isEmpty {
                            ProgressView().padding(.top, 40)
                        }
                        ForEach(messages) { msg in
                            let isMine = msg.mine == true
                            HStack {
                                if isMine { Spacer(minLength: 48) }
                                VStack(alignment: .leading, spacing: 4) {
                                    Text(msg.body ?? "")
                                        .font(.subheadline)
                                        .foregroundStyle(isMine ? .white : .primary)
                                    Text(msg.relative ?? msg.createdAt ?? "")
                                        .font(.caption2)
                                        .foregroundStyle(isMine ? .white.opacity(0.75) : .secondary)
                                }
                                .padding(.horizontal, 12)
                                .padding(.vertical, 8)
                                .background(isMine ? KtTheme.green : KtTheme.cardBackground)
                                .clipShape(RoundedRectangle(cornerRadius: 14))
                                .overlay(
                                    RoundedRectangle(cornerRadius: 14)
                                        .stroke(isMine ? Color.clear : KtTheme.border, lineWidth: 1)
                                )
                                if !isMine { Spacer(minLength: 48) }
                            }
                            .id(msg.id)
                        }
                    }
                    .padding(12)
                }
                .onChange(of: messages.count) { _ in
                    if let lastId = messages.last?.id {
                        withAnimation {
                            proxy.scrollTo(lastId, anchor: .bottom)
                        }
                    }
                }
            }

            if let errorMessage {
                Text(errorMessage)
                    .font(.caption)
                    .foregroundStyle(.red)
                    .padding(.horizontal, 12)
            }

            Divider()
            HStack(spacing: 8) {
                TextField("Napiši poruku…", text: $draft, axis: .vertical)
                    .lineLimit(1...4)
                    .padding(10)
                    .background(KtTheme.cardBackground)
                    .clipShape(RoundedRectangle(cornerRadius: 12))
                    .overlay(RoundedRectangle(cornerRadius: 12).stroke(KtTheme.border))

                Button {
                    Task { await send() }
                } label: {
                    if isSending {
                        ProgressView().tint(.white)
                    } else {
                        Image(systemName: "paperplane.fill")
                    }
                }
                .padding(12)
                .background(draft.trimmingCharacters(in: .whitespacesAndNewlines).isEmpty ? Color.gray.opacity(0.4) : KtTheme.green)
                .foregroundStyle(.white)
                .clipShape(RoundedRectangle(cornerRadius: 12))
                .disabled(isSending || draft.trimmingCharacters(in: .whitespacesAndNewlines).isEmpty)
            }
            .padding(10)
            .background(KtTheme.background)
        }
        .background(KtTheme.background)
        .navigationTitle(partnerName)
        .navigationBarTitleDisplayMode(.inline)
        .task {
            await loadMessages()
            while !Task.isCancelled {
                try? await Task.sleep(nanoseconds: 4_000_000_000)
                await loadMessages(silent: true)
            }
        }
    }

    private func loadMessages(silent: Bool = false) async {
        if !silent { isLoading = true }
        do {
            let res = try await APIClient.shared.getMessages(adId: adId, partnerId: partnerId)
            messages = res.messages ?? []
            errorMessage = nil
        } catch {
            if !silent { errorMessage = error.localizedDescription }
        }
        isLoading = false
    }

    private func send() async {
        let text = draft.trimmingCharacters(in: .whitespacesAndNewlines)
        guard !text.isEmpty, !isSending else { return }
        isSending = true
        defer { isSending = false }
        do {
            let res = try await APIClient.shared.sendMessage(adId: adId, toUserId: partnerId, message: text)
            draft = ""
            if let sent = res.message {
                messages.append(sent)
            } else {
                await loadMessages(silent: true)
            }
            errorMessage = nil
        } catch {
            errorMessage = error.localizedDescription
        }
    }
}
