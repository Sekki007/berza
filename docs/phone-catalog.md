# Katalog telefona

Javne adrese su `/katalog` i `/katalog/{marka}/{model}`, na primer `/katalog/apple/iphone-15`. Iste putanje važe i kroz `router.php` i kroz `public/index.php`, koji Nginx koristi kao rezervu.

Javni `/katalog` prikazuje **samo telefone** (satovi se ne listaju) i podrazumevano **samo modele sa aktivnim oglasima**. Ceo spisak je na `?with_ads=0` (čekboks „Samo modeli sa oglasima“). Sitemap sadrži samo modele sa aktivnim oglasima. Filteri i brojanje oglasa važe samo za telefonske oglase. Lista je paginirana (24 po strani, `?page=`).

Katalog čita aktivne oglase u trenutku otvaranja stranice. Promena cene ili stanja, novi oglas sa izabranim modelom i obrisan ili prodat oglas odmah menjaju broj i raspon. Nema posebnog keša cena.

## Šta je u prvoj verziji

U `data/phone_catalog_seed.json` je kontrolisan skup modela. To nije spisak svih telefona.

- **iPhone 15** ima specifikacije i kapacitete 128/256/512 GB iz Apple Support stranice [iPhone 15 - Tech Specs](https://support.apple.com/en-us/111831), preuzete 2026-11-06. U katalog je prenet skraćen izvod, ne cela stranica. Radna memorija nije navedena jer je Apple na toj stranici ne objavljuje.
- **Ostali modeli** iz seeda imaju identitet (marka i naziv) potvrđen ranije preko Wikidata stavke (izvori `kind: wikidata` ostaju u podacima). Wikidata sync je uklonjen; specifikacije se sada pune preko AI (vidi niže).
- Nema službenih fotografija. Kartica koristi fotografiju iz povezanog oglasa ili prazan znak marke.
- Nisu korišćeni GSMArena, Mobilni svet, tuđe baze ni plaćeni API. Proizvođačka stranica je navedena kao izvor jednog modela, nije meta masovnog skidanja.

Model koji nije u seedu vraća 404. Cena se ne izmišlja: ako nema aktivnog oglasa, stranica to kaže. „Po dogovoru“ i „Na kontakt“ ulaze u broj oglasa, ali ne u minimum, medijanu i maksimum. Kupovina, zamena, prodati i neaktivni oglasi se ne računaju.

## Skladište

Živi podaci i dalje idu kroz postojeći sloj:

- `STORAGE_DRIVER=json` čuva dokumente u `data/`
- `STORAGE_DRIVER=mysql` čuva iste dokumente u tabeli `json_documents`

Uvoz pravi dokument `phone_models.json`. Dok tog dokumenta nema, sajt čita seed iz repoa. Oglasi dobijaju samo dodatna polja:

| Polje | Značenje |
| --- | --- |
| `phone_model_id` | Model iz kataloga, na primer `apple-iphone-15` |
| `phone_variant_id` | Službena varijanta memorije, samo kad je ima u izvoru i poklapa se sa oglasom |
| `phone_storage_norm` | Kapacitet pročitan iz polja ili naslova oglasa (`128GB`) |
| `phone_model_link` | Kako je veza nastala: `seller`, `manual` ili `migration` |

`database/phone_catalog_upgrade.sql` dodaje relacione tabele izvora, modela, varijanti i specifikacija. Ne menja postojeće kolone oglasa. Relaciona šema je opcioni ogled; stranice je ne traže.

## Uvoz

Iz korena repoa:

```bash
php tools/import_phone_catalog.php
php tools/import_phone_catalog.php --apply
php tools/import_phone_catalog.php --apply --sql
```

Bez `--apply` ništa se ne upisuje. Provera odbija specifikaciju bez izvora i sliku bez licence `cc0`, `cc-by` ili `cc-by-sa`. `--sql` traži MySQL iz `.env`. Ako baza nije dostupna, JSON uvoz i dalje prolazi, a SQL se preskače.

Novi model se dodaje u seed: `id`, marka, slugovi, bar jedan `source_ids` zapis i aliasi. Specifikacija mora imati `source_id` koji postoji u `sources`. Posle izmene seeda ponovo pokrenuti `--apply` ako dokument `phone_models.json` već postoji, jer on ima prednost nad seedom.

## Modeli sa sajta → katalog (admin)

Na `/admin_phone_catalog.php` sekcija **Modeli sa sajta → katalog**:

1. Lista jedinstvenih `brand` + `model` sa oglasa **telefona i satova** (ne delovi, oprema, servis, tableti, slušalice).
2. Prikazuje koje već postoje u katalogu, koje nedostaju, i koje su u katalogu bez spekova.
3. **Dodaj izabrane / sve koje nedostaju** pravi stub modele (identitet + izvor `site-ads`, bez spekova) u `phone_models.json`.
4. Opciono odmah **poveže oglase** (`phone_model_id` …).

Redosled punjenja: (1) stubovi sa oglasa (automatski pri objavi), (2) AI (OpenAI) za modele bez specifikacija, (3) ručno / proizvođač za top modele.

## Automatski pri objavi oglasa + AI specifikacije

Kad se objavi ili izmeni oglas telefona (web forma i mobilni API), posle slanja odgovora korisniku (`fastcgi_finish_request`):

1. Oglas se poveže sa modelom iz kataloga. Ako modela nema, pravi se stub iz `brand` + `model` oglasa (`site-ads`) i oglas dobija `phone_model_link.method = auto`.
2. Ako model nema nijednu specifikaciju, a OpenAI ključ je podešen (admin → **Katalog telefona → AI specifikacije → ChatGPT API veza**, ili `OPENAI_API_KEY` u `.env` kao rezerva), specifikacije se traže od OpenAI (`OPENAI_MODEL`, podrazumevano `gpt-4o-mini`) kroz structured output (JSON šema).
3. AI redovi dobijaju izvor `ai-{model_id}` sa `kind: ai`. Stranica modela prikazuje napomenu da su podaci generisani AI i da mogu imati greške.

Ključ, model, dnevni limit i uključeno/isključeno se podešavaju u adminu (dugme „Sačuvaj i testiraj“ proverava ključ). Čuvaju se u dokumentu `ai_settings.json` (baza ili `data/`, nije u git-u), imaju prednost nad `.env` i ključ se u adminu prikazuje samo maskiran.

**Pretraga weba** (podrazumevano uključena, admin → „Pretraga interneta pre odgovora“): poziv ide na OpenAI Responses API sa alatom `web_search` (rezerva `web_search_preview`) i JSON šemom. Model pre odgovora pretraži internet, pa zna i telefone novije od svog znanja (iPhone 17, Galaxy S26…). Linkovi koje je koristio upisuju se u izvor modela (prvi link je URL izvora, domeni u napomeni). Bez pretrage weba, `gpt-4o-mini` ne zna modele posle 2023.

Modeli koje AI nije prepoznao vide se u adminu („AI nije prepoznao“) sa dugmetom **Pitaj ponovo nepoznate**; CLI: `php tools/ai_fill_phone_specs.php --apply --retry-unknown --limit=500`. Čišćenje kataloga više ne briše model samo zato što ga AI ne zna.

Pravila:

- Postojeće (proizvođačke i ručne) specifikacije se **nikad** ne prepisuju; AI puni samo modele bez specifikacija.
- Ako AI ne prepozna model (`known=false`) ili vrati manje od 3 reda, ništa se ne upisuje i model se ne pita ponovo 30 dana. Greška mreže/kvote: ponovni pokušaj posle 6 h.
- Dnevni limit poziva: `PHONE_CATALOG_AI_DAILY_LIMIT` (podrazumevano 50). Evidencija je u dokumentu `phone_catalog_ai.json`.
- Varijante memorije i boje iz AI se upisuju samo ako ih model još nema.

Za **sve postojeće oglase** (pravi modele koji nedostaju, povezuje oglase, puni specifikacije):

```bash
php tools/ai_fill_phone_specs.php
php tools/ai_fill_phone_specs.php --apply --limit=500
```

Ili u adminu: **Katalog telefona → AI specifikacije → Popuni specifikacije (AI)** (5–25 modela po kliku).

Napomena: masovni alat povezuje i stare oglase gde je prodavac ostavio „Ručni unos“ (bez izabranog modela). Komanda `link_phone_models.php` to i dalje ne radi.

## Povezivanje postojećih oglasa

```bash
php tools/link_phone_models.php
php tools/link_phone_models.php --apply
```

Dry-run ispisuje brojeve i pregled. `--apply` menja samo četiri polja veze. Naslov, opis, cena, telefon, grad, slike i ostala javna polja ostaju. Alat preskače satove, tablete, AirPods, maske, ekrane, flex i rezervne delove. Veza koju je prodavac izabrao (`seller`) ili ručni unos (`manual`) ne prepisuje se. Ako se poklapanje razlikuje od već upisane migracije, prijavljuje se sukob i oglas se ne menja.

Poklapanje je tačan naziv, ne približna pretraga. „iPhone 15“ ne uzima „iPhone 15 Pro“. Posle izmene kataloga komanda se može ponoviti.

## Forma oglasa

Na telefonu prodavac bira model ili ostavlja „Ručni unos“. Izbor upisuje marku, naziv i, ako je izabrana, službenu memoriju. Opis, stanje, cena, grad i fotografije se ne popunjavaju iz kataloga. Nepoznat `phone_model_id` se odbija. Tablet, sat i delovi ne dobijaju vezu. Stari oglas bez modela i dalje može da se sačuva.

## Testovi

```bash
php tests/phone_catalog_test.php
php tests/shop_catalog_test.php
php tests/listing_detail_test.php
```

Lokalni pregled:

```bash
php -S localhost:8080 router.php
```

Ova izmena se ne deploy-uje sama. Produkciju i oglase 1162/1167 ne treba dirati ovim korakom.

## Duplikati (isti telefon, različito ime)

- **Pri objavi:** ako prodavac ne izabere model nego ga ukuca („17 pro max 256gb e-sim“, „Iphone 17 PRO MAX“), naziv se očisti i traži se postojeći model po ključu (bez marke, „iPhone“/„Galaxy“, memorije, boje, stanja). Ako postoji, oglas se veže za njega (`phone_model_link.method = auto`) i marka/model se upisuju zvanično. „17 Pro“ se ne vezuje za „17 Pro Max“.
- **Novi model** iz oglasa se pravi samo ako takvog ključa nema; inače se postojećem dodaje alias.
- **Čišćenje** spaja postojeće duplikate: zadržava model sa specifikacijama / pravim izvorom / čistim nazivom / najviše oglasa, ostale briše, a njihove oglase prebacuje.

## Čišćenje kataloga

```bash
php tools/cleanup_phone_catalog.php
php tools/cleanup_phone_catalog.php --apply
php tools/cleanup_phone_catalog.php --apply --junk-only
```

Ili u adminu: **Katalog telefona → Čišćenje kataloga**.

- **Smeće**: modeli iz loše upisanih oglasa — opšte reči („Telefon“, „Ostalo“), samo memorija („128GB“), samo serija bez broja („iPhone“, „Galaxy“), opis oglasa („Prodajem hitno…“), broj telefona/link, predugačak naziv, naziv jednak marki, ili stub koji AI ne prepoznaje. Takvi modeli se više i ne prave iz novih oglasa.
- **Ispravka**: pravi telefon sa prljavim nazivom („S25 12/256gb Dual Sim Novo Navy“, „Iphone 17 Pro 256gb Plavi Sim free“) se briše, a njegovi oglasi prelaze na čist model („Galaxy S25“, „iPhone 17 Pro“). Isto čišćenje naziva važi i pri objavi novog oglasa.
- **Bez oglasa**: svaki model bez ijednog oglasa (ni aktivan, ni prodat), uključujući i one sa proizvođačkim specifikacijama. `--junk-only` ih preskače.
- Oglasi kojima je veza skinuta (`cleanup`) ponovo se povezuju sa `php tools/ai_fill_phone_specs.php --apply`.
- Oglasi se ne menjaju, osim što se oglasu obrisanog modela skida veza (`phone_model_link.method = cleanup`).

## Procena vrednosti (`/procena`)

Procena se računa **samo iz oglasa na sajtu** (`config/price_estimate.php`):

1. Aktivni oglasi istog modela sa fiksnom cenom. Ne računaju se „po dogovoru“, prodati, „za delove/oštećeno“ i „kupujem“. Prvo ista memorija; ako je manje od 3 oglasa, sve memorije (niža pouzdanost).
2. Cena svakog oglasa svodi se na „kao novo, baterija 95%+“ prema stanju i bateriji iz tog oglasa, odbacuju se ekstremne cene (pri 5+ oglasa), uzima se medijana.
3. Primenjuje se stanje korisnika, baterija (90–94% −4%, 85–89% −9%, 80–84% −15%, ispod 80% −22%, ne znam −5%) i **odbici za oštećenja**: ekran −20%, staklo pozadi (kapak) −10%, Face ID/otisak −25%, kamera −15%, kućište −5%, neoriginalni deo −10%, voda −30%. Kutija +2%, račun/garancija +3%. Ukupni faktor oštećenja ne pada ispod 30%.
4. Zaključan telefon (iCloud/Google) se ne procenjuje. Bez oglasa nema procene.
5. Raspon: ±6% (8+ oglasa, visoka pouzdanost), ±9% (4–7, srednja), ±15% (1–3, niska); +4% kad se računa iz svih memorija.

Procenti su u funkcijama `priceEstimateConditions()`, `priceEstimateBatteryBands()` i `priceEstimateAdjustments()`. Dugme „Postavi oglas za X €“ otvara formu sa modelom, memorijom i cenom (`/postavi-oglas?katalog=…&cena=…&memorija=…`).

```bash
php tests/price_estimate_test.php
```

## Istorija cena (`config/price_history.php`)

Stranica modela prikazuje grafik „Koliko vredi … polovan — cena kroz vreme“ i rečenicu tipa „Pre 3 meseca 655 €, danas 575 € (−12%)“. Naslov stranice postaje „Koliko vredi {model} polovan? Cene i oglasi u Srbiji“ kad model ima oglase sa cenom.

- **Dnevni snimak** aktivnih oglasa po modelu (medijana, min, max, broj) u dokumentu `phone_price_history.json`. Pravi se pri prvom otvaranju stranice modela tog dana ili cronom.
- **Popuna unazad**: medijana cena oglasa po mesecu objave, iz svih oglasa u bazi (i prodatih). Radi se automatski jednom, ili ručno.
- Samo fiksne cene, bez „po dogovoru“, „za delove“ i „kupujem“; ekstremne cene se odbacuju kad ima 5+ oglasa. Sve memorije i stanja zajedno.

```bash
php tools/snapshot_prices.php --backfill
php tools/snapshot_prices.php
php tests/price_history_test.php
```

Cron: `7 3 * * * cd /var/www/berza && php tools/snapshot_prices.php >> /tmp/price_history.log 2>&1` (kao `www-data`).
