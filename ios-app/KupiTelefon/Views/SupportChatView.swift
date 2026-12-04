import SwiftUI

struct SupportChatView: View {
    @State private var messages: [SupportMessage] = []
    @State private var selectedTopic = "Opšta podrška"
    @State private var draft = ""
    @State private var isLoading = true
    @State private var isSending = false
    @State private var errorMessage: String?

    private let topics = ["Opšta podrška", "Problem sa oglasom", "Krediti / uplata", "Prijava korisnika"]

    var body: some View {
        VStack(spacing: 0) {
            ScrollViewReader { proxy in
                ScrollView {
                    LazyVStack(spacing: 10) {
                        if isLoading && messages.isEmpty {
                            ProgressView("Povezivanje sa podrškom…")
                                .padding(.top, 40)
                        } else if messages.isEmpty {
                            VStack(spacing: 10) {
                                Image(systemName: "headphones.circle.fill")
                                    .font(.system(size: 46))
                                    .foregroundStyle(KtTheme.green)
                                Text("KupiTelefon Live Podrška")
                                    .font(.headline)
                                Text("Izaberi temu ispod i napiši poruku — administrator će ti odgovoriti direktno ovde.")
                                    .font(.subheadline)
                                    .foregroundStyle(.secondary)
                                    .multilineTextAlignment(.center)
                            }
                            .padding(.top, 40)
                            .padding(.horizontal, 20)
                        } else {
                            ForEach(messages) { msg in
                                let isUser = (msg.sender ?? "user") == "user"
                                HStack {
                                    if isUser { Spacer(minLength: 48) }
                                    VStack(alignment: .leading, spacing: 4) {
                                        if !isUser {
                                            Text("KupiTelefon Podrška")
                                                .font(.caption2.weight(.bold))
                                                .foregroundStyle(KtTheme.green)
                                        }
                                        Text(msg.text ?? "")
                                            .font(.subheadline)
                                            .foregroundStyle(isUser ? .white : .primary)
                                        Text(msg.createdAt ?? "")
                                            .font(.caption2)
                                            .foregroundStyle(isUser ? .white.opacity(0.75) : .secondary)
                                    }
                                    .padding(.horizontal, 12)
                                    .padding(.vertical, 8)
                                    .background(isUser ? KtTheme.green : KtTheme.cardBackground)
                                    .clipShape(RoundedRectangle(cornerRadius: 14))
                                    .overlay(
                                        RoundedRectangle(cornerRadius: 14)
                                            .stroke(isUser ? Color.clear : KtTheme.border, lineWidth: 1)
                                    )
                                    if !isUser { Spacer(minLength: 48) }
                                }
                                .id(msg.id)
                            }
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

            VStack(spacing: 8) {
                ScrollView(.horizontal, showsIndicators: false) {
                    HStack(spacing: 6) {
                        ForEach(topics, id: \.self) { topic in
                            let selected = selectedTopic == topic
                            Button {
                                selectedTopic = topic
                            } label: {
                                Text(topic)
                                    .font(.caption.weight(.semibold))
                                    .padding(.horizontal, 10)
                                    .padding(.vertical, 6)
                                    .background(selected ? KtTheme.green : KtTheme.cardBackground)
                                    .foregroundStyle(selected ? .white : .primary)
                                    .clipShape(Capsule())
                                    .overlay(Capsule().stroke(selected ? KtTheme.green : KtTheme.border))
                            }
                        }
                    }
                }

                HStack(spacing: 8) {
                    TextField("Napiši poruku podršci…", text: $draft, axis: .vertical)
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
            }
            .padding(10)
            .background(KtTheme.background)
        }
        .background(KtTheme.background)
        .navigationTitle("Podrška (Live Chat)")
        .navigationBarTitleDisplayMode(.inline)
        .task {
            await refresh()
            while !Task.isCancelled {
                try? await Task.sleep(nanoseconds: 3_500_000_000)
                await refresh(silent: true)
            }
        }
    }

    private func refresh(silent: Bool = false) async {
        if !silent { isLoading = true }
        do {
            let res = try await APIClient.shared.getSupportThread(markRead: 1)
            if let t = res.thread {
                messages = t.messages ?? []
                if let topic = t.topic, !topic.isEmpty {
                    selectedTopic = topic
                }
            }
            errorMessage = nil
        } catch {
            if !silent && messages.isEmpty {
                errorMessage = error.localizedDescription
            }
        }
        isLoading = false
    }

    private func send() async {
        let text = draft.trimmingCharacters(in: .whitespacesAndNewlines)
        guard !text.isEmpty, !isSending else { return }
        isSending = true
        defer { isSending = false }
        do {
            let res = try await APIClient.shared.sendSupportMessage(text: text, topic: selectedTopic)
            draft = ""
            if let t = res.thread {
                messages = t.messages ?? []
            }
            errorMessage = nil
        } catch {
            errorMessage = error.localizedDescription
        }
    }
}
