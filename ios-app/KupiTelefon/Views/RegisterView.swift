import SwiftUI

struct RegisterView: View {
    @EnvironmentObject private var appState: AppState
    @Environment(\.dismiss) private var dismiss

    @State private var fullName = ""
    @State private var username = ""
    @State private var phone = ""
    @State private var email = ""
    @State private var password = ""

    @State private var pendingUserId: Int?
    @State private var verifyCode = ""
    @State private var isSubmitting = false
    @State private var errorMessage: String?

    var body: some View {
        Form {
            if let userId = pendingUserId {
                Section("Potvrda registracije") {
                    Text("Unesi verifikacioni kod koji smo ti poslali:")
                        .font(.footnote)
                        .foregroundStyle(.secondary)
                    TextField("Kod", text: $verifyCode)
                        .keyboardType(.numberPad)

                    if let errorMessage {
                        Text(errorMessage).font(.footnote).foregroundStyle(.red)
                    }

                    Button {
                        Task { await verify(userId: userId) }
                    } label: {
                        if isSubmitting { ProgressView() }
                        else { Text("Potvrdi kod").fontWeight(.bold) }
                    }
                    .disabled(isSubmitting || verifyCode.trimmingCharacters(in: .whitespaces).isEmpty)
                }
            } else {
                Section("Novi nalog") {
                    TextField("Ime i prezime", text: $fullName)
                    TextField("Korisničko ime", text: $username)
                        .textInputAutocapitalization(.never)
                        .autocorrectionDisabled()
                    TextField("Telefon (npr. 06x xxx xxxx)", text: $phone)
                        .keyboardType(.phonePad)
                    TextField("E-mail adresa", text: $email)
                        .keyboardType(.emailAddress)
                        .textInputAutocapitalization(.never)
                        .autocorrectionDisabled()
                    SecureField("Lozinka (min 6 karaktera)", text: $password)
                }

                if let errorMessage {
                    Section {
                        Text(errorMessage).font(.footnote).foregroundStyle(.red)
                    }
                }

                Section {
                    Button {
                        Task { await submitRegister() }
                    } label: {
                        if isSubmitting { ProgressView() }
                        else { Text("Registruj se").fontWeight(.bold) }
                    }
                    .disabled(isSubmitting || fullName.isEmpty || username.isEmpty || password.count < 6)
                }
            }
        }
        .navigationTitle("Registracija")
        .navigationBarTitleDisplayMode(.inline)
    }

    private func submitRegister() async {
        isSubmitting = true
        errorMessage = nil
        defer { isSubmitting = false }
        do {
            let res = try await APIClient.shared.register(
                fullName: fullName.trimmingCharacters(in: .whitespacesAndNewlines),
                username: username.trimmingCharacters(in: .whitespacesAndNewlines),
                phone: phone.trimmingCharacters(in: .whitespacesAndNewlines),
                email: email.trimmingCharacters(in: .whitespacesAndNewlines),
                password: password
            )
            if res.phoneVerifyRequired == true, let uid = res.userId {
                pendingUserId = uid
            } else {
                await appState.refreshSession()
                dismiss()
            }
        } catch {
            errorMessage = error.localizedDescription
        }
    }

    private func verify(userId: Int) async {
        isSubmitting = true
        errorMessage = nil
        defer { isSubmitting = false }
        do {
            _ = try await APIClient.shared.verifyRegistrationCode(userId: userId, code: verifyCode.trimmingCharacters(in: .whitespacesAndNewlines))
            await appState.refreshSession()
            dismiss()
        } catch {
            errorMessage = error.localizedDescription
        }
    }
}
