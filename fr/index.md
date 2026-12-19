---
title: Galette OAuth2
description: Un seul compte pour tous les sites de l'association
---

Votre site, vos fichiers partagés, votre forum : les adhérents se connectent
partout avec l'identifiant et le mot de passe qu'ils ont déjà dans Galette.

![Les fichiers d'un club de sport, avec un seul bouton pour se connecter avec
Galette](images/home/cloud-login.png)

## Rien de nouveau à retenir

* **Un bouton sur votre site** L'adhérent clique dessus, et Galette s'ouvre.
* **Son mot de passe habituel** Avec la double authentification, s'il l'a
  activée dans Galette.
* **C'est ouvert** Sur la plupart des sites, son compte est créé à la première
  visite.

![Galette demande l'identifiant et le mot de passe habituels, pour ouvrir les
fichiers du club](images/home/galette-login.png)

## Qu'allez-vous ouvrir à vos adhérents ?

### Votre site

Des pages réservées aux adhérents, ou des articles écrits à plusieurs, avec
[WordPress](https://wordpress.org/) ou [Drupal](https://www.drupal.org/).

### Vos fichiers

Comptes rendus, plannings et photos au même endroit, avec
[Nextcloud](https://nextcloud.com/).

### Vos discussions

Un forum sans inscription de plus, avec [Flarum](https://flarum.org/).

### Vos savoir-faire

Des guides que les adhérents écrivent ensemble, avec
[DokuWiki](https://www.dokuwiki.org/).

![La page de connexion d'un site WordPress, avec le bouton pour se connecter
avec Galette](images/home/website-login.png)

## Vous décidez qui entre

* **Pour chaque site** Tous les adhérents actifs, seulement ceux à jour de
  cotisation, ou seulement votre équipe.
* **Un seul endroit à gérer** Un adhérent désactivé dans Galette ne peut plus se
  connecter avec, sur aucun site.
* **Les groupes peuvent suivre** Les entraîneurs trouvent le dossier des
  entraîneurs, si le site gère les groupes.

![Un dossier partagé avec les entraîneurs du club, dans
Nextcloud](images/home/cloud-files.png)

## Chacun sait ce qu'il partage

Avant d'ouvrir le site, Galette affiche ce qu'il demande : nom, adresse de
courriel, groupes… L'adhérent accepte ou annule.

Son mot de passe reste dans Galette. Les autres sites ne le voient jamais.

![Le site demande les informations de base et les groupes de l'adhérent, qui
peut accepter ou annuler](images/home/consent.png)

## Envie d'essayer ?

Le plugin est libre et gratuit. Téléchargez-le avec le bouton en haut de cette
page, puis suivez la documentation.

**[Lire la documentation](documentation.html)** [Poser une
question](https://github.com/galette-plugins/plugin-oauth2/issues)

### Qui peut l'installer ?

Quelqu'un d'à l'aise avec l'hébergement de vos sites : il y a des clés à créer
et un fichier à remplir. Chaque site a aussi besoin d'une extension qui sait se
connecter en « OAuth2 », le nom de cette technique. Ensuite, les adhérents n'ont
rien à installer.
