# KupiTelefon — Native Android aplikacija (Kotlin + Jetpack Compose)

Prava native Android aplikacija (bez WebView-a) za **kupitelefon.rs**, urađena u **Kotlin 2 + Jetpack Compose + Material 3**.

## Šta aplikacija sadrži (v2.0.0)
- **Oglasi + Pretraga + Filteri** (`FeedScreen`): live autocomplete pretraga, brzi filteri kategorija, bottom-sheet filteri (namera, brend, grad, stanje, cena, baterija BH%), sortiranje, Lista / Mreža (2 kolone), pull-to-refresh i beskonačni skrol.
- **Detalj oglasa** (`AdDetailScreen`): swipe galerija + fullscreen zoom lightbox, specifikacije, opis, kartica prodavca (otvara Izlog), slični oglasi i brza kontakt traka (Poziv, WhatsApp, Viber, Poruka).
- **Izlog prodavca** (`ShopScreen`): verifikovan bedž, ocene, bio, brzi kontakt, pretraga u izlogu i 2-kolonski katalog (`/api/mobile_shop.php`).
- **Postavi oglas** (`CreateAdScreen`): 3 koraka, izbor fotografija iz Galerije ili direktno Kamerom sa automatskom kompresijom pre slanja, klizač zdravlja baterije, auto-naslov.
- **Poruke uživo** (`InboxScreen` + `ChatScreen`): lista razgovora sa bedžom nepročitanih i live chat.
- **Nalog, prijava, registracija i obaveštenja**: prijava korisničkim imenom / telefonom / emailom, registracija sa SMS/Email kodom, Moji oglasi (Označi kao prodato), Omiljeni, Obaveštenja.
- **FCM Push notifikacije + Deep Links**: automatska registracija tokena na `/api/push_token.php` čim se doda `app/google-services.json`.

## Build komande

```bash
cd android-app
# Debug APK za direktno instaliranje na telefon:
gradle assembleDebug
# Fajl: app/build/outputs/apk/debug/app-debug.apk

# Release AAB za Google Play Store (kad dodaš keystore.properties):
gradle bundleRelease
# Fajl: app/build/outputs/bundle/release/app-release.aab
```

## Uključivanje Firebase Push notifikacija
1. Iz Firebase Console-a preuzmi `google-services.json` za paket `rs.kupitelefon.app`.
2. Stavi ga u `android-app/app/google-services.json` (gitignorisan je).
3. Pokreni build ponovo — Gradle automatski aktivira `com.google.gms.google-services` i FCM token sinhronizaciju.
