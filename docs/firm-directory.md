# Imenik firmi (servisi i prodavnice telefona)

`/servisi` prikazuje dve vrste firmi:

1. **Verifikovane firme**: korisnički nalozi tipa firma (kao do sada).
2. **Firme iz javnih podataka**: zapisi u dokumentu `firm_listings.json` (baza ili `data/`). Prikazuju se sa oznakom „nepotvrđeno“, ispod verifikovanih.

## Izvori

- **OpenStreetMap** (Overpass API), licenca ODbL. Na stranici grada stoji navod „© OpenStreetMap saradnici“. Uvoze se `shop=mobile_phone`, `craft/shop=electronics_repair` vezan za telefone, `repair=*phone*`, `service:mobile_phone:repair=yes`. Servisi televizora i bele tehnike se preskaču.
- **Ručni unos** u adminu (odmah javno).
- **CSV** (`naziv,grad,tip,adresa,telefon,sajt`), samo spisak koji imaš pravo da objaviš.
- Ne koristi se Google Maps, KupujemProdajem ni drugi tuđi imenici. AI ne izmišlja firme.

## Tok

1. Uvoz grada → firme dobijaju status **čeka odobrenje**.
2. Admin → **Imenik firmi**: pregled, izmena, odobri / sakrij / obriši (pojedinačno ili sve izabrane).
3. Javno: `/servisi/{grad}`. Svaka firma ima linkove:
   - **„Vaša firma? Preuzmite profil“**: prijavljen korisnik šalje zahtev; posle potvrde zapis postaje „preuzeto“ i sklanja se, a firmu prikazuje njen nalog.
   - **„Netačno / ukloni“**: zapis se **odmah sakriva**; admin ga briše ili vraća.
4. Stranica grada ide u Google (sitemap, bez `noindex`) ako ima bar jednu verifikovanu firmu ili bar 3 firme iz imenika.

Duplikati se ne uvoze: isti OSM objekat ili isti naziv (bez „d.o.o.“, znakova, ćirilica/latinica) u istom gradu, uključujući registrovane firme.

## Dnevni uvoz (jedan grad dnevno)

```bash
php tools/import_firms_city.php --list
php tools/import_firms_city.php --next
php tools/import_firms_city.php --next --apply
php tools/import_firms_city.php --city="Novi Sad" --apply
```

Cron kao web korisnik:

```bash
crontab -u www-data -e
# 23 6 * * * cd /var/www/berza && php tools/import_firms_city.php --next --apply >> /tmp/firm_import.log 2>&1
```

Redosled: veliki gradovi prvo (Beograd, Novi Sad, Niš…), zatim ostali gradovi iz podešavanja sajta. `FIRM_OVERPASS_URL` u `.env` menja Overpass server.

## Testovi

```bash
php tests/firm_listings_test.php
```
