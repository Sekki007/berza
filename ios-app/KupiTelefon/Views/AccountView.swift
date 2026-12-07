import SwiftUI

struct AccountView: View {
    @EnvironmentObject private var appState: AppState
    @State private var identity = ""
    @State private var password = ""
    @State private var isSubmitting = false
    @State private var errorMessage: String?

    var body: some View {
        NavigationStack {
            Group {
                if appState.isCheckingSession {
                    ProgressView("Provera naloga…")
                } else if let user = appState.user {
                    ScrollView {
                        VStack(alignment: .leading, spacing: 14) {
                            // Top bar
                            HStack {
                                Text("Moj nalog")
                                    .font(.title3.weight(.bold))
                                Spacer()
                                Button {
                                    appState.themeMode = appState.themeMode == "dark" ? "light" : "dark"
                                } label: {
                                    Image(systemName: appState.themeMode == "dark" ? "sun.max.fill" : "moon.fill")
                                        .font(.headline)
                                        .foregroundStyle(KtTheme.green)
                                }
                                .padding(.trailing, 8)

                                NavigationLink {
                                    ProfileSettingsView()
                                } label: {
                                    Image(systemName: "pencil")
                                        .font(.headline)
                                        .foregroundStyle(KtTheme.green)
                                }
                            }

                            // Prekidač teme (Black / White / Sistem)
                            HStack(spacing: 8) {
                                Image(systemName: "circle.lefthalf.filled")
                                    .foregroundStyle(KtTheme.green)
                                Text("Izgled")
                                    .font(.subheadline.weight(.semibold))
                                Spacer()
                                Picker("Tema", selection: $appState.themeMode) {
                                    Text("Sistem").tag("system")
                                    Text("Svetla").tag("light")
                                    Text("Tamna").tag("dark")
                                }
                                .pickerStyle(.segmented)
                                .frame(width: 210)
                            }
                            .padding(10)
                            .background(KtTheme.cardBackground)
                            .clipShape(RoundedRectangle(cornerRadius: 12))
                            .overlay(RoundedRectangle(cornerRadius: 12).stroke(KtTheme.border))

                            // Profil kartica sa zelenim headerom (isti kao Android)
                            VStack(alignment: .leading, spacing: 0) {
                                HStack {
                                    Spacer()
                                    if let since = user.memberSince, !since.isEmpty {
                                        Text("Član od \(since)")
                                            .font(.caption2.weight(.semibold))
                                            .foregroundStyle(.white.opacity(0.9))
                                    }
                                }
                                .padding(.horizontal, 12)
                                .padding(.vertical, 8)
                                .background(KtTheme.green)

                                VStack(alignment: .leading, spacing: 12) {
                                    HStack(spacing: 12) {
                                        if let logoStr = user.logoUrl, let url = URL(string: logoStr) {
                                            AsyncImage(url: url) { phase in
                                                if case .success(let img) = phase {
                                                    img.resizable().scaledToFill()
                                                } else {
                                                    Image(systemName: "person.crop.circle.fill").foregroundStyle(KtTheme.green)
                                                }
                                            }
                                            .frame(width: 52, height: 52)
                                            .clipShape(Circle())
                                        } else {
                                            Circle()
                                                .fill(KtTheme.greenSoft)
                                                .frame(width: 52, height: 52)
                                                .overlay(
                                                    Text(String(user.displayName.prefix(1)).uppercased())
                                                        .font(.title3.weight(.bold))
                                                        .foregroundStyle(KtTheme.green)
                                                )
                                        }

                                        VStack(alignment: .leading, spacing: 4) {
                                            HStack(spacing: 4) {
                                                Text(user.displayName)
                                                    .font(.headline.weight(.bold))
                                                if user.verifiedSeller == true {
                                                    Image(systemName: "checkmark.seal.fill")
                                                        .foregroundStyle(KtTheme.blueVerified)
                                                        .font(.subheadline)
                                                }
                                            }
                                            if let un = user.username, !un.isEmpty {
                                                Text("@\(un)")
                                                    .font(.caption)
                                                    .foregroundStyle(.secondary)
                                            }
                                            HStack(spacing: 6) {
                                                if user.verifiedPhone == true {
                                                    Text("✓ Telefon")
                                                        .font(.system(size: 10, weight: .bold))
                                                        .padding(.horizontal, 7)
                                                        .padding(.vertical, 3)
                                                        .background(KtTheme.greenSoft)
                                                        .foregroundStyle(KtTheme.green)
                                                        .clipShape(RoundedRectangle(cornerRadius: 6))
                                                }
                                                if user.isBusiness == true {
                                                    Text("✓ PIB Firma")
                                                        .font(.system(size: 10, weight: .bold))
                                                        .padding(.horizontal, 7)
                                                        .padding(.vertical, 3)
                                                        .background(Color.blue.opacity(0.12))
                                                        .foregroundStyle(KtTheme.blueVerified)
                                                        .clipShape(RoundedRectangle(cornerRadius: 6))
                                                }
                                                if let rc = user.ratingCount, rc > 0 {
                                                    Text(String(format: "★ %.1f (%d)", user.ratingAvg ?? 0, rc))
                                                        .font(.system(size: 10, weight: .bold))
                                                        .padding(.horizontal, 7)
                                                        .padding(.vertical, 3)
                                                        .background(KtTheme.yellow.opacity(0.25))
                                                        .foregroundStyle(KtTheme.yellowText)
                                                        .clipShape(RoundedRectangle(cornerRadius: 6))
                                                }
                                            }
                                        }
                                    }

                                    // Kontakt blok
                                    VStack(alignment: .leading, spacing: 6) {
                                        if let phone = user.phoneDisplay ?? user.phone, !phone.isEmpty {
                                            Label(phone, systemImage: "phone")
                                        }
                                        if let email = user.email, !email.isEmpty {
                                            Label(email, systemImage: "envelope")
                                        }
                                        if let loc = user.location, !loc.isEmpty {
                                            Label(loc, systemImage: "mappin.and.ellipse")
                                        }
                                    }
                                    .font(.caption)
                                    .foregroundStyle(.secondary)
                                    .frame(maxWidth: .infinity, alignment: .leading)
                                    .padding(10)
                                    .background(KtTheme.background)
                                    .clipShape(RoundedRectangle(cornerRadius: 10))

                                    // 4 mini kartice statistike
                                    HStack(spacing: 8) {
                                        StatBox(value: "\(user.adsActive ?? 0)", label: "Aktivnih", color: KtTheme.green)
                                        StatBox(value: "\(user.totalViews ?? 0)", label: "Pregleda", color: .primary)
                                        StatBox(value: "\(appState.favoritesCount)", label: "Omiljenih", color: .red)
                                        StatBox(value: "\(user.credits ?? 0) din", label: "Krediti", color: .orange)
                                    }
                                }
                                .padding(12)
                                .background(KtTheme.cardBackground)
                            }
                            .clipShape(RoundedRectangle(cornerRadius: 16))
                            .overlay(RoundedRectangle(cornerRadius: 16).stroke(KtTheme.border))

                            // Žuta Krediti kartica
                            NavigationLink {
                                WalletView()
                            } label: {
                                HStack(spacing: 12) {
                                    RoundedRectangle(cornerRadius: 10)
                                        .fill(KtTheme.yellow)
                                        .frame(width: 40, height: 40)
                                        .overlay(Image(systemName: "wallet.pass.fill").foregroundStyle(KtTheme.yellowText))
                                    VStack(alignment: .leading, spacing: 2) {
                                        Text("Krediti i TOP isticanje")
                                            .font(.subheadline.weight(.bold))
                                            .foregroundStyle(.primary)
                                        Text("Stanje: \(user.credits ?? 0) din · Dopuni kredit ili istakni oglase")
                                            .font(.caption)
                                            .foregroundStyle(.secondary)
                                    }
                                    Spacer()
                                    Image(systemName: "chevron.right")
                                        .font(.caption)
                                        .foregroundStyle(.secondary)
                                }
                                .padding(12)
                                .background(KtTheme.yellow.opacity(0.18))
                                .clipShape(RoundedRectangle(cornerRadius: 14))
                                .overlay(RoundedRectangle(cornerRadius: 14).stroke(KtTheme.yellow.opacity(0.6)))
                            }
                            .buttonStyle(.plain)

                            // MOJA PRODAJA I IZLOG
                            Text("MOJA PRODAJA I IZLOG")
                                .font(.caption.weight(.bold))
                                .foregroundStyle(.secondary)
                                .padding(.top, 4)

                            VStack(spacing: 0) {
                                NavigationLink {
                                    MyAdsView()
                                } label: {
                                    AccountMenuRow(icon: "archivebox.fill", title: "Moji oglasi", subtitle: "\(user.adsActive ?? 0) aktivnih · \(user.adsSold ?? 0) prodatih · pretraga i izmena")
                                }
                                Divider().padding(.leading, 56)

                                NavigationLink {
                                    ShopView(sellerId: user.id, slug: user.shopSlug, initialTitle: user.displayName)
                                } label: {
                                    AccountMenuRow(icon: "storefront.fill", title: "Moj izlog", subtitle: "Pogledaj svoju radnju na KupiTelefon")
                                }
                                Divider().padding(.leading, 56)

                                if let shopUrlStr = user.shopUrl, !shopUrlStr.isEmpty, let shopUrl = URL(string: shopUrlStr) {
                                    ShareLink(item: shopUrl) {
                                        AccountMenuRow(icon: "square.and.arrow.up", title: "Podeli link mog izloga", subtitle: shopUrlStr.replacingOccurrences(of: "https://", with: ""))
                                    }
                                    Divider().padding(.leading, 56)
                                }

                                NavigationLink {
                                    ProfileSettingsView()
                                } label: {
                                    AccountMenuRow(icon: "pencil", title: "Izmeni profil i opis izloga", subtitle: "Ime, naziv radnje, grad, telefon i lozinka")
                                }
                            }
                            .background(KtTheme.cardBackground)
                            .clipShape(RoundedRectangle(cornerRadius: 14))
                            .overlay(RoundedRectangle(cornerRadius: 14).stroke(KtTheme.border))

                            // AKTIVNOST I KOMUNIKACIJA
                            Text("AKTIVNOST I KOMUNIKACIJA")
                                .font(.caption.weight(.bold))
                                .foregroundStyle(.secondary)
                                .padding(.top, 4)

                            VStack(spacing: 0) {
                                NavigationLink {
                                    MessagesView()
                                } label: {
                                    AccountMenuRow(icon: "bubble.left.and.bubble.right.fill", title: "Poruke", subtitle: "Razgovori sa kupcima i prodavcima")
                                }
                                Divider().padding(.leading, 56)

                                NavigationLink {
                                    SavedSearchesView()
                                } label: {
                                    AccountMenuRow(icon: "bookmark.fill", title: "Sačuvane pretrage", subtitle: "Alarmi za nove oglase po filterima")
                                }
                                Divider().padding(.leading, 56)

                                NavigationLink {
                                    NotificationsView()
                                } label: {
                                    AccountMenuRow(icon: "bell.fill", title: "Obaveštenja", subtitle: appState.unreadNotifications > 0 ? "\(appState.unreadNotifications) nepročitanih" : "Istorija i podešavanja alarma")
                                }
                                Divider().padding(.leading, 56)

                                NavigationLink {
                                    ImeiCheckView()
                                } label: {
                                    AccountMenuRow(icon: "barcode.viewfinder", title: "Provera IMEI broja", subtitle: "Proveri model, FMI, Blacklist i mrežu")
                                }
                                Divider().padding(.leading, 56)

                                NavigationLink {
                                    PriceEstimateView()
                                } label: {
                                    AccountMenuRow(icon: "chart.line.uptrend.xyaxis", title: "Procena cene telefona", subtitle: "Proveri tržišnu vrednost uređaja")
                                }
                                Divider().padding(.leading, 56)

                                NavigationLink {
                                    SupportChatView()
                                } label: {
                                    AccountMenuRow(icon: "headphones", title: "Podrška (Live Chat)", subtitle: "Razgovor sa administratorom")
                                }
                            }
                            .background(KtTheme.cardBackground)
                            .clipShape(RoundedRectangle(cornerRadius: 14))
                            .overlay(RoundedRectangle(cornerRadius: 14).stroke(KtTheme.border))

                            Button(role: .destructive) {
                                Task { await appState.logout() }
                            } label: {
                                Text("Odjavi se")
                                    .font(.subheadline.weight(.bold))
                                    .frame(maxWidth: .infinity)
                                    .padding(.vertical, 12)
                                    .background(KtTheme.cardBackground)
                                    .clipShape(RoundedRectangle(cornerRadius: 12))
                                    .overlay(RoundedRectangle(cornerRadius: 12).stroke(Color.red.opacity(0.3)))
                            }
                            .padding(.top, 4)
                        }
                        .padding(14)
                    }
                    .background(KtTheme.background)
                    .refreshable {
                        await appState.refreshSession()
                    }
                } else {
                    ScrollView {
                        VStack(spacing: 16) {
                            Image(systemName: "iphone.gen3")
                                .font(.system(size: 48))
                                .foregroundStyle(KtTheme.green)
                                .padding(.top, 20)

                            Text("Prijavi se na KupiTelefon")
                                .font(.title2.weight(.bold))

                            VStack(spacing: 12) {
                                TextField("Korisničko ime, e-mail ili telefon", text: $identity)
                                    .textInputAutocapitalization(.never)
                                    .autocorrectionDisabled()
                                    .padding(12)
                                    .background(KtTheme.cardBackground)
                                    .clipShape(RoundedRectangle(cornerRadius: 12))
                                    .overlay(RoundedRectangle(cornerRadius: 12).stroke(KtTheme.border))

                                SecureField("Lozinka", text: $password)
                                    .padding(12)
                                    .background(KtTheme.cardBackground)
                                    .clipShape(RoundedRectangle(cornerRadius: 12))
                                    .overlay(RoundedRectangle(cornerRadius: 12).stroke(KtTheme.border))
                            }

                            if let errorMessage {
                                Text(errorMessage)
                                    .font(.footnote)
                                    .foregroundStyle(.red)
                                    .frame(maxWidth: .infinity, alignment: .leading)
                            }

                            Button {
                                Task { await performLogin() }
                            } label: {
                                Group {
                                    if isSubmitting {
                                        ProgressView().tint(.white)
                                    } else {
                                        Text("Prijavi se").fontWeight(.bold)
                                    }
                                }
                                .frame(maxWidth: .infinity)
                                .padding(.vertical, 13)
                                .background(KtTheme.green)
                                .foregroundStyle(.white)
                                .clipShape(RoundedRectangle(cornerRadius: 12))
                            }
                            .disabled(isSubmitting || identity.trimmingCharacters(in: .whitespaces).isEmpty || password.isEmpty)

                            Divider().padding(.vertical, 4)

                            NavigationLink {
                                RegisterView()
                            } label: {
                                Text("Nemaš nalog? Registruj se")
                                    .font(.subheadline.weight(.semibold))
                                    .foregroundStyle(KtTheme.green)
                            }

                            NavigationLink {
                                ImeiCheckView()
                            } label: {
                                Label("Brza provera IMEI broja", systemImage: "barcode.viewfinder")
                                    .font(.subheadline.weight(.semibold))
                                    .frame(maxWidth: .infinity)
                                    .padding(.vertical, 12)
                                    .background(KtTheme.cardBackground)
                                    .clipShape(RoundedRectangle(cornerRadius: 12))
                                    .overlay(RoundedRectangle(cornerRadius: 12).stroke(KtTheme.border))
                            }

                            NavigationLink {
                                PriceEstimateView()
                            } label: {
                                Label("Procena cene telefona", systemImage: "chart.line.uptrend.xyaxis")
                                    .font(.subheadline.weight(.semibold))
                                    .frame(maxWidth: .infinity)
                                    .padding(.vertical, 12)
                                    .background(KtTheme.cardBackground)
                                    .clipShape(RoundedRectangle(cornerRadius: 12))
                                    .overlay(RoundedRectangle(cornerRadius: 12).stroke(KtTheme.border))
                            }
                        }
                        .padding(18)
                    }
                    .background(KtTheme.background)
                }
            }
            .toolbar(.hidden, for: .navigationBar)
        }
    }

    private func performLogin() async {
        isSubmitting = true
        errorMessage = nil
        defer { isSubmitting = false }
        do {
            _ = try await APIClient.shared.login(
                identity: identity.trimmingCharacters(in: .whitespacesAndNewlines),
                password: password
            )
            password = ""
            await appState.refreshSession()
        } catch {
            errorMessage = error.localizedDescription
        }
    }
}

private struct StatBox: View {
    let value: String
    let label: String
    let color: Color

    var body: some View {
        VStack(spacing: 2) {
            Text(value)
                .font(.caption.weight(.heavy))
                .foregroundStyle(color)
                .lineLimit(1)
            Text(label)
                .font(.system(size: 10))
                .foregroundStyle(.secondary)
        }
        .frame(maxWidth: .infinity)
        .padding(.vertical, 8)
        .background(KtTheme.background)
        .clipShape(RoundedRectangle(cornerRadius: 10))
    }
}

private struct AccountMenuRow: View {
    let icon: String
    let title: String
    let subtitle: String

    var body: some View {
        HStack(spacing: 12) {
            RoundedRectangle(cornerRadius: 10)
                .fill(KtTheme.greenSoft)
                .frame(width: 36, height: 36)
                .overlay(Image(systemName: icon).font(.subheadline).foregroundStyle(KtTheme.green))
            VStack(alignment: .leading, spacing: 2) {
                Text(title)
                    .font(.subheadline.weight(.bold))
                    .foregroundStyle(.primary)
                Text(subtitle)
                    .font(.caption2)
                    .foregroundStyle(.secondary)
                    .lineLimit(1)
            }
            Spacer()
            Image(systemName: "chevron.right")
                .font(.caption)
                .foregroundStyle(.secondary)
        }
        .padding(.horizontal, 12)
        .padding(.vertical, 11)
    }
}
