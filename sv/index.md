---
title: Galette OAuth2
description: Ett konto för alla föreningens webbplatser
---

Din webbplats, era delade filer, ert forum: medlemmarna loggar in överallt med
inloggningsnamnet och lösenordet de redan har i Galette.

![En idrottsförenings filer med en enda knapp: Logga in med
Galette](images/home/cloud-login.png)

## Inget nytt att komma ihåg

* **En knapp på din webbplats** Medlemmarna klickar på den och Galette öppnas.
* **Deras vanliga lösenord** Med den andra faktorn om de har aktiverat den i
  Galette.
* **De är inne** På de flesta webbplatser skapas deras konto första gången de
  besöker dem.

![Galette ber om det vanliga inloggningsnamnet och lösenordet för att öppna
föreningens filer](images/home/galette-login.png)

## Vad vill du ge medlemmarna tillgång till?

### Din webbplats

Sidor bara för medlemmar eller artiklar som flera skriver tillsammans, med
[WordPress](https://wordpress.org/) eller [Drupal](https://www.drupal.org/).

### Era filer

Protokoll, scheman och foton på ett ställe, med
[Nextcloud](https://nextcloud.com/).

### Era diskussioner

Ett forum utan ännu en registrering, med [Flarum](https://flarum.org/).

### Er kunskap

Guider som medlemmarna skriver tillsammans, med
[DokuWiki](https://www.dokuwiki.org/).

![Inloggningssidan på en WordPress-webbplats med knappen Logga in med
Galette](images/home/website-login.png)

## Du bestämmer vem som får komma in

* **För varje webbplats** Alla aktiva medlemmar, bara de med giltigt medlemskap
  eller bara ert team.
* **Allt hanteras på ett ställe** En medlem som inaktiveras i Galette kan inte
  längre logga in med det på någon webbplats.
* **Grupperna kan följa med** Tränarna hittar tränarnas mapp om webbplatsen
  hanterar grupper.

![En mapp som delas med föreningens tränare i
Nextcloud](images/home/cloud-files.png)

## Medlemmarna vet vad de delar

Innan den första sidan öppnas listar Galette vad webbplatsen begär: namn,
e-postadress, grupper … Medlemmarna godkänner eller avbryter.

Deras lösenord stannar i Galette. De andra webbplatserna ser det aldrig.

![Webbplatsen begär grundläggande uppgifter och medlemmens grupper. Medlemmen
kan godkänna eller avbryta](images/home/consent.png)

## Redo att prova?

Insticksmodulen är fri och har öppen källkod. Hämta den med knappen högst upp på
sidan och följ sedan dokumentationen.

**[Läs dokumentationen](documentation.html)** [Ställ en
fråga](https://github.com/galette-plugins/plugin-oauth2/issues)

### Vem kan konfigurera det?

Någon som är bekant med driften av webbplatserna: nycklar ska skapas och en fil
fyllas i. Varje webbplats behöver också ett tillägg som kan logga in med
”OAuth2”, som tekniken heter. När det är klart behöver medlemmarna inte
installera något.
