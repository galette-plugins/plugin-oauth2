---
title: Dokumentation
description: Konfigurera insticksmodulen och anslut sedan dina webbplatser
---

Den här sidan gäller version 3.1 för Galette 1.3.

## Komma igång

Hämta insticksmodulen och lägg den i Galettes katalog `plugins` enligt [Galettes
handbok](https://doc.galette.eu/en/master/plugins/index.html).

Installera beroendena bara om du använder källkoden i stället för
utgivningsarkivet:

```
cd plugin-oauth2
composer install --no-dev
```

## Konfiguration

Alla filer nedan finns i insticksmodulens katalog `config`. Spara en kopia av
dem. Du måste lägga tillbaka dem när du uppdaterar insticksmodulen.

### Skapa nycklarna

```
cd plugin-oauth2/config
openssl genrsa -out private.key 2048
openssl rsa -in private.key -pubout -out public.key
chmod 660 *.key
php ../vendor/bin/generate-defuse-key
```

Webbservern måste kunna läsa båda filerna med ändelsen `.key`. Det sista
kommandot visar en lång sträng. Kopiera den till `encryption-key.php` i stället
för `KEY`.

### Registrera webbplatserna

Byt namn på `config.yml.dist` till `config.yml` och skriv en post för varje
webbplats:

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

Namnet på en post måste börja med `galette_`. Det är identifieraren (klient-ID)
som ska anges på webbplatsen, och `password` är hemligheten. Dessa inställningar
är obligatoriska:

* `password`: ett eget lösenord för varje webbplats. Det äldre exemplets
  `abc123` godtas inte.
* `redirect_uri`: adressen som webbplatsen skickar tillbaka medlemmarna till,
  exakt som webbplatsen anger den. Använd en lista om det finns flera.

Övriga är valfria:

* `title`: webbplatsens namn som visas för medlemmarna vid inloggning.
* `redirect_logout`: vart medlemmarna skickas efter utloggning. Utan den går de
  till Galettes startsida.
* `authorize`: vilka som får logga in, se nedan.
* `scopes`: vad Galette skickar till webbplatsen, se nedan.
* `legacy_data`: sätt till `true` för att skicka data som före version 3.0.0.

### Vilka får logga in?

* `active`: alla aktiva medlemmar.
* `uptodate`: aktiva medlemmar med giltigt medlemskap.
* `teamonly`: bara teamet, det vill säga administratörer, personal och
  gruppansvariga. Detta är standardvärdet.

I samtliga fall behöver medlemmarna en giltig e-postadress i Galette.

### Vad webbplatsen får

Omfånget `member` skickas alltid. Lägg till de andra som webbplatsen behöver:

* `member`: identifierare, namn, inloggningsnamn, e-postadress, språk och
  status.
* `member:personal`: födelsedatum och födelseort, kön, yrke och
  GPG-identifierare.
* `member:localization`: land, region, ort och postnummer.
* `member:localization:precise`: fullständig adress.
* `member:phones`: telefon- och mobilnummer.
* `member:socials`: sociala nätverk.
* `member:groups`: medlemmens grupper med status samt `admin`, `staff`,
  `groupmanager` eller `uptodate` när de gäller.
* `member:due_date`: medlemskapets slutdatum.

## Konfigurera webbplatserna

Varje webbplats behöver fyra adresser. Ersätt början med adressen till din
Galette-instans:

* `https://galette.example.org/plugins/oauth2/authorize`: auktorisering.
* `https://galette.example.org/plugins/oauth2/access_token`: åtkomsttoken.
* `https://galette.example.org/plugins/oauth2/user`: medlemsuppgifter.
* `https://galette.example.org/plugins/oauth2/logout`: utloggning.

Här visas var de anges på några webbplatser. Kopiera inte hemligheten från
bilderna. Använd den du skrivit i `config.yml`.

Flarum:

![Exempel på Flarum-konfiguration](examples/flarum.png)

Nextcloud:

![Exempel på Nextcloud-konfiguration](examples/nextcloud.png)

WordPress med insticksmodulen Authorizer. Skriv `username` i stället för `login`
som attribut för användarnamnet:

![Exempel på WordPress-konfiguration](examples/wordpress.png)

Drupal CMS:

![Exempel på Drupal CMS-konfiguration](examples/drupal.png)

DokuWiki:

![Exempel på DokuWiki-konfiguration](examples/dokuwiki.png)

## Uppdatera från en äldre version

### Från version 3.0

* Varje webbplats måste ha ett eget `password` och ett eget `redirect_uri`,
  annars avvisas den. Orsaken skrivs i Galettes loggar.
* `password` för posten `global` används inte längre.
* Medlemmarna kan avmarkera det de inte vill skicka till webbplatsen.
* Redan inloggade medlemmar måste logga in igen.

### Från version 2

Gör också det som beskrivs ovan och sedan följande:

* Byt i `config.yml` namn på `options` till `authorize`.
* Lägg till de `scopes` som webbplatserna behöver. Vissa uppgifter de tidigare
  fick kan saknas.
* Grupperna är nu Galettes grupper. Raden `#GROUPS:…#` i medlemsuppgifterna
  läses inte längre, såvida inte `legacy_data` anges.
* Medlemmens status är inte längre den första gruppen och gruppnamnen skickas
  som de är i Galette.
* Om en webbplats behöver tidigare data lägger du till `legacy_data: true` i
  dess post.

## Mer om OAuth2

* [OAuth 2.0 Server](https://oauth2.thephpleague.com/), biblioteket som
  insticksmodulen använder
