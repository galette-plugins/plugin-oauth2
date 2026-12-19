---
title: Galette OAuth2
description: Jedan račun za sve web-stranice vaše udruge
---

Vaša web-stranica, vaše dijeljene datoteke, vaš forum: članovi se svugdje
prijavljuju korisničkim imenom i lozinkom koje već imaju u Galette.

![Datoteke sportskog kluba, s jednim gumbom za prijavu putem
Galette](images/home/cloud-login.png)

## Ništa novo za pamćenje

* **Jedan gumb na vašoj stranici** Član klikne na njega i otvara se Galette.
* **Uobičajena lozinka** Uz drugi faktor, ako ga je član uključio u Galette.
* **Vrata su otvorena** Na većini stranica račun se stvara pri prvom posjetu.

![Galette traži uobičajeno korisničko ime i lozinku kako bi otvorila datoteke
kluba](images/home/galette-login.png)

## Što ćete otvoriti svojim članovima?

### Vašu web-stranicu

Stranice samo za članove ili članci koje piše više osoba, uz
[WordPress](https://wordpress.org/) ili [Drupal](https://www.drupal.org/).

### Vaše datoteke

Zapisnici, rasporedi i fotografije na jednom mjestu, uz
[Nextcloud](https://nextcloud.com/).

### Vaše rasprave

Forum bez još jedne registracije, uz [Flarum](https://flarum.org/).

### Vaše znanje

Vodiči koje članovi pišu zajedno, uz [DokuWiki](https://www.dokuwiki.org/).

![Stranica za prijavu na WordPress, s gumbom za prijavu putem
Galette](images/home/website-login.png)

## Vi odlučujete tko ulazi

* **Za svaku stranicu** Svi aktivni članovi, samo oni s podmirenom članarinom
  ili samo vaš tim.
* **Upravljanje na jednom mjestu** Član deaktiviran u Galette više se njome ne
  može prijaviti ni na jednu stranicu.
* **I grupe se mogu prenijeti** Treneri pronalaze mapu trenera, ako stranica
  podržava grupe.

![Mapa dijeljena s trenerima kluba u Nextcloudu](images/home/cloud-files.png)

## Članovi znaju što dijele

Prije prvog otvaranja stranice Galette prikazuje što ona traži: ime, e-mail
adresu, grupe… Član prihvaća ili odustaje.

Lozinka ostaje u Galette. Druge je stranice nikada ne vide.

![Stranica traži osnovne podatke i grupe člana, koji to može dopustiti ili
odustati](images/home/consent.png)

## Želite isprobati?

Dodatak je slobodan i besplatan. Preuzmite ga gumbom na vrhu ove stranice, a
zatim slijedite dokumentaciju.

**[Pročitajte dokumentaciju](documentation.html)** [Postavite
pitanje](https://github.com/galette-plugins/plugin-oauth2/issues)

### Tko ga može postaviti?

Netko tko se snalazi s hostingom vaših stranica: treba izraditi ključeve i
ispuniti datoteku. Svaka stranica treba i proširenje koje omogućuje prijavu
putem „OAuth2”, kako se ova tehnika zove. Kad je to gotovo, članovi ne moraju
ništa instalirati.
