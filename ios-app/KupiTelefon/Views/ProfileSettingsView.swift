import SwiftUI

struct ProfileSettingsView: View {
    @EnvironmentObject private var appState: AppState
    @State private var fullName = ""
    @State private var phone = ""
    @State private var location = ""
    @State private var shopName = ""
    @State private var shopBio = ""
    @State private var isLoading = true
    @State private var isSaving = false
    @State private var statusMessage: String?

    @State private var currentPassword = ""
    @State private var newPassword = ""
    @State private var confirmPassword = ""
    @State private var isChangingPassword = false
    @State private var passwordMessage: String?

    var body: some View {
        Form {
            if isLoading {
                ProgressView("Učitavanje profila…")
            } else {
                Section("Podaci profila") {
                    TextField("Ime i prezime", text: $fullName)
                    TextField("Telefon (npr. 06x xxx xxxx)", text: $phone)
                        .keyboardType(.phonePad)
                    TextField("Grad / Lokacija", text: $location)
                    TextField("Naziv izloga / radnje", text: $shopName)
                    TextField("Opis izloga", text: $shopBio, axis: .vertical)
                        .lineLimit(2...4)

                    if let statusMessage {
                        Text(statusMessage)
                            .font(.footnote)
                            .foregroundStyle(KtTheme.green)
                    }

                    Button {
                        Task { await saveProfile() }
                    } label: {
                        if isSaving {
                            ProgressView()
                        } else {
                            Text("Sačuvaj izmene")
                                .fontWeight(.bold)
                        }
                    }
                    .disabled(isSaving)
                }

                Section("Promena lozinke") {
                    SecureField("Trenutna lozinka", text: $currentPassword)
                    SecureField("Nova lozinka (min 6 karaktera)", text: $newPassword)
                    SecureField("Potvrdi novu lozinku", text: $confirmPassword)

                    if let passwordMessage {
                        Text(passwordMessage)
                            .font(.footnote)
                            .foregroundStyle(.secondary)
                    }

                    Button {
                        Task { await updatePassword() }
                    } label: {
                        if isChangingPassword {
                            ProgressView()
                        } else {
                            Text("Promeni lozinku")
                                .fontWeight(.bold)
                        }
                    }
                    .disabled(isChangingPassword || currentPassword.isEmpty || newPassword.count < 6)
                }
            }
        }
        .navigationTitle("Podešavanja profila")
        .navigationBarTitleDisplayMode(.inline)
        .task {
            await loadProfile()
        }
    }

    private func loadProfile() async {
        isLoading = true
        defer { isLoading = false }
        if let res = try? await APIClient.shared.getProfile(), let p = res.profile {
            fullName = p.fullName ?? ""
            phone = p.phone ?? ""
            location = p.location ?? ""
            shopName = p.shopName ?? ""
            shopBio = p.shopBio ?? ""
        }
    }

    private func saveProfile() async {
        isSaving = true
        statusMessage = nil
        defer { isSaving = false }
        do {
            let res = try await APIClient.shared.saveProfile(
                fullName: fullName,
                phone: phone,
                location: location,
                shopName: shopName,
                shopBio: shopBio
            )
            statusMessage = res.message ?? "Profil je sačuvan."
            await appState.refreshSession()
        } catch {
            statusMessage = error.localizedDescription
        }
    }

    private func updatePassword() async {
        isChangingPassword = true
        passwordMessage = nil
        defer { isChangingPassword = false }
        do {
            let res = try await APIClient.shared.changePassword(
                currentPassword: currentPassword,
                newPassword: newPassword,
                confirmPassword: confirmPassword
            )
            passwordMessage = res.message ?? "Lozinka je promenjena."
            currentPassword = ""
            newPassword = ""
            confirmPassword = ""
        } catch {
            passwordMessage = error.localizedDescription
        }
    }
}
