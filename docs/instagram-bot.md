# Instagram bot (automatski odgovori u DM-u)

Bot odgovara na poruke u Instagram DM-u kao asistent KupiTelefon-a: procena vrednosti, cene i oglasi iz baze, linkovi ka sajtu, odgovori na česta pitanja. Kad korisnik traži čoveka, žali se ili bot ne zna, bot to javi korisniku, pošalje ti obaveštenje na Telegram i ćuti 24 h u tom razgovoru.

Kod: `config/instagram_bot.php`, `public/api/instagram-webhook.php`, admin `public/admin_instagram.php` (Admin → Instagram bot). Koristi isti OpenAI ključ i model kao AI specifikacije.

## 1. Instagram nalog

1. Instagram aplikacija → Podešavanja → **Tip naloga** → prebaci na **Profesionalni (Business)**.
2. Podešavanja → **Poruke i odgovori na priče** → **Kontrole poruka** → uključi **Dozvoli pristup porukama** (povezani alati).

## 2. Meta aplikacija

Nazivi u Meta panelu se povremeno menjaju; traži slične.

1. https://developers.facebook.com → **My Apps → Create app**. Namena: upravljanje porukama na Instagramu (Business).
2. U aplikaciji dodaj proizvod **Instagram** → **API setup with Instagram login**.
3. **Generate access tokens** → dodaj svoj Instagram nalog → kopiraj **token** (počinje sa `IGAA…`).
4. Na istoj stranici (ili App settings) nađi **Instagram app secret** → kopiraj.
5. **Configure webhooks**:
   - Callback URL i Verify token: prepiši iz Admin → Instagram bot.
   - Klikni **Verify and save** (sajt mora biti već ažuriran na serveru).
   - Uključi (subscribe) polje **messages**.
6. Dok je aplikacija u **Development** režimu, bot odgovara samo nalozima koji imaju ulogu u aplikaciji (dodaj svoj lični nalog kao Instagram tester i probaj).

## 3. Admin → Instagram bot

1. Nalepi token i app secret, ostavi API adresu `https://graph.instagram.com/v21.0`.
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
- Token se sam produžava (svakih 20 dana, važi ~60 dana).
- Ista poruka koju Meta pošalje dvaput ne dobija dva odgovora.

## Testovi

```bash
php tests/instagram_bot_test.php
```
