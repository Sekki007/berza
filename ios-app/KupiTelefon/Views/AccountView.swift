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
                    List {
                        Section {
                            HStack(spacing: 12) {
                                Image(systemName: "person.crop.circle.fill")
                                    .font(.system(size: 44))
                                    .foregroundStyle(KtTheme.green)
                                VStack(alignment: .leading, spacing: 4) {
                                    Text(user.displayName)
                                        .font(.headline)
                                    if let loc = user.location, !loc.isEmpty {
                                        Text(loc)
                                            .font(.subheadline)
                                            .foregroundStyle(.secondary)
                                    }
                                    if let phone = user.phoneDisplay, !phone.isEmpty {
                                        Text(phone)
                                            .font(.caption)
                                            .foregroundStyle(.secondary)
                                    }
                                }
                            }
                            .padding(.vertical, 4)
                        }

                        Section("Usluge i podrška") {
                            NavigationLink {
                                MyAdsView()
                            } label: {
                                HStack {
                                    Label("Moji oglasi", systemImage: "list.bullet.rectangle")
                                    Spacer()
                                    if let active = user.adsActive, active > 0 {
                                        Text("\(active)")
                                            .font(.caption.weight(.bold))
                                            .foregroundStyle(KtTheme.green)
                                    }
                                }
                            }

                            NavigationLink {
                                SupportChatView()
                            } label: {
                                Label("Podrška (Live Chat)", systemImage: "headphones")
                            }

                            NavigationLink {
                                ImeiCheckView()
                            } label: {
                                Label("Provera IMEI broja", systemImage: "barcode.viewfinder")
                            }

                            NavigationLink {
                                WalletView()
                            } label: {
                                HStack {
                                    Label("Novčanik i krediti", systemImage: "wallet.pass")
                                    Spacer()
                                    Text(user.creditsLabel?.isEmpty == false ? (user.creditsLabel ?? "") : "\(user.credits ?? 0) din")
                                        .font(.caption.weight(.bold))
                                        .foregroundStyle(KtTheme.green)
                                }
                            }

                            NavigationLink {
                                NotificationsView()
                            } label: {
                                Label("Obaveštenja", systemImage: "bell")
                            }

                            NavigationLink {
                                SavedSearchesView()
                            } label: {
                                Label("Sačuvane pretrage", systemImage: "bookmark")
                            }

                            NavigationLink {
                                PriceEstimateView()
                            } label: {
                                Label("Procena cene telefona", systemImage: "chart.line.uptrend.xyaxis")
                            }

                            NavigationLink {
                                ProfileSettingsView()
                            } label: {
                                Label("Podešavanja profila", systemImage: "gearshape")
                            }
                        }

                        Section("Statistika") {
                            HStack {
                                Text("Aktivni oglasi")
                                Spacer()
                                Text("\(user.adsActive ?? 0)")
                                    .fontWeight(.semibold)
                            }
                            HStack {
                                Text("Prodati oglasi")
                                Spacer()
                                Text("\(user.adsSold ?? 0)")
                                    .fontWeight(.semibold)
                            }
                        }

                        Section {
                            Button(role: .destructive) {
                                Task { await appState.logout() }
                            } label: {
                                Text("Odjavi se")
                            }
                        }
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
                                        Text("Prijavi se")
                                            .fontWeight(.bold)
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
            .navigationTitle("Nalog")
        }
    }

    private func performLogin() async {
        isSubmitting = true
        errorMessage = nil
        defer { isSubmitting = false }
        do {
            let res = try await APIClient.shared.login(
                identity: identity.trimmingCharacters(in: .whitespacesAndNewlines),
                password: password
            )
            appState.user = res.user
            password = ""
        } catch {
            errorMessage = error.localizedDescription
        }
    }
}
