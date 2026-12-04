# KupiTelefon iOS — Podešavanje za TestFlight & App Store (bez Mac-a)

## 1. Apple Developer Account
1. Otvori nalog na [developer.apple.com](https://developer.apple.com) (\$99/god).
2. U **App Store Connect** → **Apps** → **+** kreiraj novu aplikaciju:
   - Platform: `iOS`
   - Name: `KupiTelefon`
   - Bundle ID: `rs.kupitelefon.app` (prvo ga registruj u *Certificates, Identifiers & Profiles → Identifiers*)

## 2. App Store Connect API ključ (`.p8`)
1. U App Store Connect idi na **Users and Access → Integrations → App Store Connect API**.
2. Klikni **Generate API Key** (Role: `App Manager` ili `Admin`).
3. Preuzmi `.p8` fajl i zabeleži:
   - **Key ID**
   - **Issuer ID**
   - **Team ID** (nalazi se na `developer.apple.com/account` pod *Membership details*)

## 3. Dodaj GitHub Secrets
U GitHub repozitorijumu **Settings → Secrets and variables → Actions → New repository secret** dodaj:
- `APPLE_TEAM_ID` — tvoj Apple Team ID (npr. `A1B2C3D4E5`)
- `APP_STORE_CONNECT_KEY_ID` — Key ID od `.p8` ključa
- `APP_STORE_CONNECT_ISSUER_ID` — Issuer ID
- `APP_STORE_CONNECT_PRIVATE_KEY` — ceo tekst iz `.p8` fajla (`-----BEGIN PRIVATE KEY----- ...`)

## 4. Slanje na TestFlight jednim klikom
1. Na GitHub-u idi na **Actions → iOS TestFlight Release → Run workflow**.
2. Unesi `build_number` (npr. `1`, pa za sledeći `2`, `3`...) i pokreni.
3. Nakon par minuta aplikacija stiže u **TestFlight** i možeš je instalirati na svoj iPhone preko TestFlight aplikacije.
