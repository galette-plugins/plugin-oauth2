---
title: Dokumentacija
description: Namestite vtičnik, nato povežite svoja spletna mesta
---

Ta stran opisuje različico 3.1 za Galette 1.3.

## Nastavitev

Prenesite vtičnik in ga postavite v mapo `plugins` v Galette, kot je opisano v
[priročniku Galette](https://doc.galette.eu/en/master/plugins/index.html).

Samo če namesto objavljenega arhiva uporabljate izvorno kodo, namestite njene
odvisnosti:

```
cd plugin-oauth2
composer install --no-dev
```

## Konfiguracija

Vse spodnje datoteke so v mapi `config` vtičnika. Shranite si njihovo kopijo: ob
posodobitvi vtičnika jih boste morali vrniti na mesto.

### Ustvarite ključe

```
cd plugin-oauth2/config
openssl genrsa -out private.key 2048
openssl rsa -in private.key -pubout -out public.key
chmod 660 *.key
php ../vendor/bin/generate-defuse-key
```

Spletni strežnik mora imeti možnost branja obeh datotek `.key`. Zadnji ukaz
izpiše dolg niz: kopirajte ga v `encryption-key.php` namesto `KEY`.

### Prijavite svoja spletna mesta

Preimenujte `config.yml.dist` v `config.yml` in za vsako spletno mesto vnesite
en zapis:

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

Ime vnosa se mora začeti z `galette_`. To je identifikator (client ID), ki ga
vnesete na spletnem mestu, `password` pa je skrivnost. Te nastavitve so obvezne:

* `password`: drugačno za vsako spletno mesto. Vrednost `abc123` iz starejših
  primerov je zavrnjena.
* `redirect_uri`: naslov, na katerega spletno mesto vrne člane, natanko tak, kot
  ga navaja spletno mesto. Če jih je več, uporabite seznam.

Druge so neobvezne:

* `title`: ime spletnega mesta, ki se članom prikaže ob prijavi.
* `redirect_logout`: kam usmeriti člane po odjavi. Če ta parameter ni določèn,
  so preusmerjeni na domačo stran sistema Galette.
* `authorize`: kdo se lahko prijavi, glejte spodaj.
* `scopes`: kaj Galette pošlje spletnemu mestu, glejte spodaj.
* `legacy_data`: nastavite na `true`, če želite podatke pošiljati kot pred
  različico 3.0.0.

### Kdo se lahko prijavi

* `active`: vsi aktivni člani.
* `uptodate`: aktivni člani s plačano članarino.
* `teamonly`: samo ekipa, torej skrbniki, člani osebja in vodje skupin. To je
  privzeta vrednost.

V vseh primerih morajo imeti člani v Galette veljaven e-poštni naslov.

### Kaj prejme spletno mesto

Obseg `member` se pošlje vedno. Dodajte druge, ki jih vaše spletno mesto
potrebuje:

* `member`: identifikator, ime, uporabniško ime, e-poštni naslov, jezik in
  status.
* `member:personal`: datum in kraj rojstva, spol, poklic in identifikator GPG.
* `member:localization`: država, regija, kraj in poštna številka.
* `member:localization:precise`: celoten naslov.
* `member:phones`: številki stacionarnega in mobilnega telefona.
* `member:socials`: družbena omrežja.
* `member:groups`: skupine člana z njihovim statusom ter `admin`, `staff`,
  `groupmanager` ali `uptodate`, kadar to velja.
* `member:due_date`: datum izteka članstva.

## Nastavite svoja spletna mesta

Vsako spletno mesto potrebuje štiri naslove. Začetek zamenjajte z naslovom svoje
Galette:

* `https://galette.example.org/plugins/oauth2/authorize`: pooblastitev.
* `https://galette.example.org/plugins/oauth2/access_token`: dostopni žeton.
* `https://galette.example.org/plugins/oauth2/user`: podatki o članu.
* `https://galette.example.org/plugins/oauth2/logout`: odjava.

Tukaj jih nastavite na nekaterih spletnih mestih. Ne kopirajte skrivnosti s teh
slik: uporabite tisto, ki ste jo zapisali v `config.yml`.

Flarum:

![Primer konfiguracije Flarum](examples/flarum.png)

Nextcloud:

![Primer konfiguracije Nextcloud](examples/nextcloud.png)

WordPress z vtičnikom Authorizer. Kot atribut, ki vsebuje uporabniško ime,
vpišite `username` namesto `login`:

![Primer konfiguracije WordPress](examples/wordpress.png)

Drupal CMS:

![Primer konfiguracije Drupal CMS](examples/drupal.png)

DokuWiki:

![Primer konfiguracije DokuWiki](examples/dokuwiki.png)

## Posodobitev s starejše različice

### Z različice 3.0

* Vsako spletno mesto mora imeti svoj `password` in svoj `redirect_uri`, sicer
  je zavrnjeno. Razlog je zapisan v dnevnikih Galette.
* Vrednost `password` v vnosu `global` se ne uporablja več.
* Člani lahko odznačijo, česar ne želijo poslati spletnemu mestu.
* Že prijavljeni člani se morajo znova prijaviti.

### Z različice 2

Naredite tudi vse zgoraj navedeno, nato:

* V `config.yml` preimenujte `options` v `authorize`.
* Dodajte `scopes`, ki jih vaša spletna mesta potrebujejo: nekateri podatki, ki
  so jih prejemala, lahko manjkajo.
* Skupine so zdaj skupine iz Galette. Vrstica `#GROUPS:…#` v podatkih člana se
  ne bere več, razen če je nastavljen `legacy_data`.
* Status člana ni več prva skupina, imena skupin pa se pošljejo takšna, kot so v
  Galette.
* Če je spletno mesto odvisno od prejšnjih podatkov, njegovemu vnosu dodajte
  `legacy_data: true`.

## Več o OAuth2

* [OAuth 2.0 Server](https://oauth2.thephpleague.com/), knjižnica, ki jo
  uporablja vtičnik
