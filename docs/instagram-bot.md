# Instagram bot (automatski odgovori u DM-u)

Bot odgovara na poruke u Instagram DM-u kao asistent KupiTelefon-a: procena vrednosti, cene i oglasi iz baze, linkovi ka sajtu, odgovori na česta pitanja. Kad korisnik traži čoveka, žali se ili bot ne zna, bot to javi korisniku, pošalje ti obaveštenje na Telegram i ćuti 24 h u tom razgovoru.

Kod: `config/instagram_bot.php`, `public/api/instagram-webhook.php`, admin `public/admin_instagram.php` (Admin → Instagram bot). Koristi isti OpenAI ključ i model kao AI specifikacije.

## 1. Instagram nalog

1. Instagram aplikacija → Podešavanja → **Tip naloga** → prebaci na **Profesionalni (Business)**.
2. Podešavanja → **Poruke i odgovori na priče** → **Kontrole poruka** → uključi **Dozvoli pristup porukama** (povezani alati).

## 2. Meta aplikacija (Instagram API with Unified Login)

Meta dokumentacija navodi **Instagram API with Unified Login** kao preporučeno podešavanje za nove integracije (nove funkcije izlaze samo za njega), a u novoj aplikaciji panel može da nudi samo **API setup with Unified login**. Prema dokumentaciji (Instagram Platform, Unified Login, verzija v27.0):

- API je na `graph.facebook.com`, token je **Business Integration System User Access Token** (u panelu „System-user access token (SUAT)“, počinje sa `EAA…`).
- Zahtevi koriste **ID Instagram naloga** u putanji; `/me` sa ovim tokenom vraća sistemskog korisnika, ne Instagram nalog. ID naloga: `GET /me/assigned_instagram_accounts`.
- Dozvole: `instagram_basic` i `instagram_manage_messages`.
- Webhook potpis (`X-Hub-Signature-256`) se računa sa **App Secret** iz **App settings → Basic** (ne „Instagram app secret“).
- Posle podešavanja webhook-a u panelu, **svaki Instagram nalog mora da se pretplati** na aplikaciju: `POST /<INSTAGRAM_ACCOUNT_ID>/subscribed_apps` sa `subscribed_fields=messages`. Bez toga Meta ne šalje poruke (admin pokazuje „Razgovora 0“ i prazan log).
- **Privremeno ograničenje (Meta: „Temporary limitation for messaging webhooks“):** ako je Instagram nalog povezan sa Facebook stranicom, a pri povezivanju nije podeljena i ta stranica, aplikacija možda **neće dobijati poruke**. Uspešna pretplata i probna poruka iz panela to ne potvrđuju. Rešenje po dokumentaciji: posebna Unified konfiguracija koja traži i povezanu Facebook stranicu i dozvolu `pages_show_list` (prijava preko Facebook-a), pa ponovno povezivanje sa izborom i naloga i stranice i novi token. Do tada bot može da čita poruke preko **Conversations API-ja** (`tools/instagram_poll.php`, cron svaki minut).
- Webhook poruke kod Unified Login-a stižu u obliku `entry[].changes[{field: "messages", value}]`; bot čita i taj i stari oblik `messaging`. Probni primer iz panela (`entry.id` = 0) se ne odgovara.
- Prema dokumentaciji, aplikacija mora biti **Live** da bi dobijala obaveštenja za korisnike aplikacije.
- Rok važenja tokena zavisi od konfiguracije (vidi se u pregledu konfiguracije u panelu); bot ga ne produžava sam.

Koraci:

1. https://developers.facebook.com → aplikacija → **API setup with Unified login**.
2. **Create new configuration** (podrazumevana uključuje `instagram_basic` i `instagram_manage_messages`) → sačuvaj.
3. **Generate access tokens** → **Add account** → pozovi svoj Instagram Business nalog kao **Instagram Tester**; prihvati poziv na webu: Instagram → Settings → Website permissions → Apps and websites → Tester Invites. Zatim **Generate token** i kopiraj token (prikazuje se samo jednom).
4. **App settings → Basic** → kopiraj **App secret**.
5. **Configure webhooks** (na tabu Unified login): Callback URL i Verify token iz admina → **Verify and save** → izaberi polje **messages**.
6. Admin → Instagram bot: nalepi token i App secret → **Pronađi ID naloga** → **Pretplati nalog na poruke**.

Za starije aplikacije sa „API setup with Instagram login“ i tokenom `IGAA…` bot i dalje radi (graph.instagram.com, Bearer, automatsko produženje tokena).

### Rezervna provera poruka (kad webhook ne stiže)

```bash
sudo -u www-data php tools/instagram_poll.php
crontab -u www-data -e
# * * * * * cd /var/www/berza && php tools/instagram_poll.php >> /tmp/instagram_poll.log 2>&1
```

Prvo pokretanje samo zapamti postojeće poruke (ne odgovara na stare). Posle toga, svakog minuta: nove poruke korisnika, na koje nalog još nije odgovorio, dobijaju odgovor bota. Ista poruka se ne obrađuje dvaput, ni ako kasnije stigne i preko webhook-a.

## 3. Admin → Instagram bot

1. Nalepi token i App secret. Za token `EAA…` bot sam koristi `https://graph.facebook.com/v27.0`; za `IGAA…` ostavi `https://graph.instagram.com/v27.0`.
2. Upiši dodatna uputstva (cene TOP isticanja, radno vreme podrške…).
3. **Probaj bota** – vidiš odgovor i podatke sa sajta koje je dobio, bez slanja na Instagram.
4. Uključi **Bot uključen** i sačuvaj.
5. Sa test naloga pošalji DM svom Business nalogu.

## 4. Za sve korisnike: App Review

Da bi bot odgovarao svima (ne samo testerima):

1. App settings → Basic: **Privacy policy URL** `https://kupitelefon.rs/privatnost`, ikonica, kategorija.
2. **Business verification** (podaci firme).
3. **App Review → Permissions**: zatraži **Advanced Access** za `instagram_business_manage_messages` (i `instagram_business_basic`). Uz zahtev: kratak opis („automatski odgovori na pitanja kupaca o cenama i oglasima, sa prosleđivanjem čoveku“) i snimak ekrana kako bot odgovara.
4. Posle odobrenja prebaci aplikaciju u **Live**.

## Pravila koja bot poštuje

- Odgovara samo na poruke korisnika (Meta dozvoljava odgovor u roku od 24 h); sam ne piše.
- Prva poruka kaže da je automatski asistent; ne predstavlja se kao čovek.
- Koristi samo podatke sa sajta; cene, oglasi i linkovi nisu izmišljeni.
- Ne traži lozinke, kodove ni uplate. Ne obećava otkup ni kupovinu.
- Prosleđuje tebi (Telegram admina) na ključne reči (čovek, operater, reklamacija, prevara…) ili kada AI proceni. „Vrati botu“ u adminu ponovo uključuje bota u tom razgovoru.
- Dnevni limit AI odgovora (podešava se).
- Instagram login token (`IGAA…`) se sam produžava (svakih 20 dana). Unified token (`EAA…`) se ne produžava automatski.
- Dijagnostika: admin → „Poslednji webhook zahtevi“ (poslednjih 50: potpis OK/ne, object, ID naloga, broj događaja, prvih 80 znakova; bez tokena i tajni).
- Ista poruka koju Meta pošalje dvaput ne dobija dva odgovora.

## Testovi

```bash
php tests/instagram_bot_test.php
```
