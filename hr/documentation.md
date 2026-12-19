---
title: Dokumentacija
description: Postavite dodatak, a zatim povežite svoje stranice
---

Ova stranica opisuje verziju 3.1 za Galette 1.3.

## Postavljanje

Preuzmite dodatak i stavite ga u mapu `plugins` u Galette, kako je objašnjeno u
[Galetteovom priručniku](https://doc.galette.eu/en/master/plugins/index.html).

Samo ako umjesto objavljene arhive koristite izvorni kod, instalirajte njegove
ovisnosti:

```
cd plugin-oauth2
composer install --no-dev
```

## Podešavanje

Sve datoteke navedene u nastavku nalaze se u mapi `config` dodatka. Sačuvajte
njihovu kopiju: morat ćete ih vratiti kad ažurirate dodatak.

### Izrada ključeva

```
cd plugin-oauth2/config
openssl genrsa -out private.key 2048
openssl rsa -in private.key -pubout -out public.key
chmod 660 *.key
php ../vendor/bin/generate-defuse-key
```

Web-poslužitelj mora moći čitati obje `.key` datoteke. Posljednja naredba
ispisuje dugačak niz: kopirajte ga u `encryption-key.php`, umjesto `KEY`.

### Prijava vaših stranica

Preimenujte `config.yml.dist` u `config.yml` i napišite po jedan unos za svaku
stranicu:

```
global:
    title: 'Galette'

galette_flarum:
    password: 'a-long-random-secret'
    title: 'Our forum'
    redirect_uri: 'https://forum.example.org/auth/passport'
    redirect_logout: 'https://forum.example.org'
    authorize: active
galette_nc:
    password: 'another-long-random-secret'
    title: 'Our files'
    redirect_uri: 'https://cloud.example.org/apps/sociallogin/custom_oauth2/galette'
    redirect_logout: 'https://cloud.example.org'
    authorize: uptodate
    scopes:
        - member:groups
```

Naziv unosa mora počinjati s `galette_`. To je identifikator (client ID) koji
unosite na stranici, a `password` je tajna. Ove su postavke obavezne:

* `password`: različit za svaku stranicu. Vrijednost `abc123` iz starijih
  primjera odbija se.
* `redirect_uri`: adresa na koju stranica vraća članove, točno onako kako je
  stranica navodi. Ako ih ima više, koristite popis.

Ostale su neobavezne:

* `title`: naziv stranice koji se članovima prikazuje pri prijavi.
* `redirect_logout`: kamo poslati članove nakon odjave. Bez te postavke odlaze
  na početnu stranicu Galette.
* `authorize`: tko se može prijaviti, vidi u nastavku.
* `scopes`: što Galette šalje stranici, vidi u nastavku.
* `legacy_data`: postavite na `true` za slanje podataka kao prije verzije 3.0.0.

### Tko se može prijaviti

* `active`: svi aktivni članovi.
* `uptodate`: aktivni članovi s podmirenom članarinom.
* `teamonly`: samo tim, odnosno administratori, članovi uprave i voditelji
  grupa. To je zadana vrijednost.

U svim slučajevima članovi u Galette moraju imati valjanu e-mail adresu.

### Što stranica prima

Opseg `member` uvijek se šalje. Dodajte ostale koje vaša stranica treba:

* `member`: identifikator, ime, korisničko ime, e-mail adresa, jezik i status.
* `member:personal`: datum i mjesto rođenja, spol, zanimanje i GPG
  identifikator.
* `member:localization`: država, regija, mjesto i poštanski broj.
* `member:localization:precise`: puna adresa.
* `member:phones`: brojevi fiksnog i mobilnog telefona.
* `member:socials`: društvene mreže.
* `member:groups`: grupe člana, s njihovim statusom, te `admin`, `staff`,
  `groupmanager` ili `uptodate` kad je primjenjivo.
* `member:due_date`: datum isteka članstva.

## Postavljanje vaših stranica

Svaka stranica treba četiri adrese. Početak zamijenite adresom svoje Galette:

* `https://galette.example.org/plugins/oauth2/authorize`: autorizacija.
* `https://galette.example.org/plugins/oauth2/access_token`: pristupni token.
* `https://galette.example.org/plugins/oauth2/user`: podaci o članu.
* `https://galette.example.org/plugins/oauth2/logout`: odjava.

Ovdje se postavljaju na nekim stranicama. Nemojte kopirati tajnu s ovih slika:
koristite onu koju ste upisali u `config.yml`.

Flarum:

![Primjer postavki Flaruma](examples/flarum.png)

Nextcloud:

![Primjer postavki Nextclouda](examples/nextcloud.png)

WordPress, s dodatkom Authorizer. Kao atribut koji sadrži korisničko ime upišite
`username` umjesto `login`:

![Primjer postavki WordPressa](examples/wordpress.png)

Drupal CMS:

![Primjer postavki Drupal CMS-a](examples/drupal.png)

DokuWiki:

![Primjer postavki DokuWikija](examples/dokuwiki.png)

## Ažuriranje sa starije verzije

### S verzije 3.0

* Svaka stranica mora imati vlastiti `password` i svoj `redirect_uri`, inače se
  odbija. Razlog je zapisan u Galetteovim zapisnicima.
* Vrijednost `password` u unosu `global` više se ne koristi.
* Članovi mogu isključiti ono što ne žele poslati stranici.
* Već prijavljeni članovi moraju se ponovno prijaviti.

### S verzije 2

Učinite i sve gore navedeno, a zatim:

* U `config.yml` preimenujte `options` u `authorize`.
* Dodajte `scopes` koje vaše stranice trebaju: neki podaci koje su primale mogu
  nedostajati.
* Grupe su sada one iz Galette. Redak `#GROUPS:…#` u podacima člana više se ne
  čita, osim ako je postavljen `legacy_data`.
* Status člana više nije prva grupa, a nazivi grupa šalju se onakvi kakvi su u
  Galette.
* Ako stranica ovisi o prijašnjim podacima, njezinu unosu dodajte
  `legacy_data: true`.

## Više o OAuth2

* [OAuth 2.0 Server](https://oauth2.thephpleague.com/), biblioteka koju dodatak
  koristi
