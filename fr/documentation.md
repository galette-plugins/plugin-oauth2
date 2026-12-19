---
title: Documentation
description: Installer le plugin, puis connecter vos sites
---

Cette page concerne la version 3.1, pour Galette 1.3.

## Installation

Téléchargez le plugin et placez-le dans le dossier `plugins` de Galette, comme
expliqué dans le [manuel de
Galette](https://doc.galette.eu/en/master/plugins/index.html).

Seulement si vous utilisez le code source au lieu de l'archive publiée,
installez ses dépendances :

```
cd plugin-oauth2
composer install --no-dev
```

## Configuration

Tous les fichiers ci-dessous sont dans le dossier `config` du plugin. Gardez-en
une copie : il faudra les remettre en place à chaque mise à jour du plugin.

### Créer les clés

```
cd plugin-oauth2/config
openssl genrsa -out private.key 2048
openssl rsa -in private.key -pubout -out public.key
chmod 660 *.key
php ../vendor/bin/generate-defuse-key
```

Le serveur web doit pouvoir lire les deux fichiers `.key`. La dernière commande
affiche une longue chaîne : copiez-la dans `encryption-key.php`, à la place de
`KEY`.

### Déclarer vos sites

Renommez `config.yml.dist` en `config.yml`, et écrivez une entrée par site :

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

Le nom d'une entrée doit commencer par `galette_`. C'est l'identifiant (client
ID) à donner au site, et `password` est le secret. Ces réglages sont
obligatoires :

* `password` : différent pour chaque site. Le `abc123` des anciens exemples est
  refusé.
* `redirect_uri` : l'adresse où le site renvoie les adhérents, exactement comme
  le site la donne. Utilisez une liste s'il y en a plusieurs.

Les autres sont facultatifs :

* `title` : le nom du site, affiché aux adhérents quand ils se connectent.
* `redirect_logout` : où envoyer les adhérents après leur déconnexion. Sans ce
  réglage, ils arrivent sur l'accueil de Galette.
* `authorize` : qui peut se connecter, voir ci-dessous.
* `scopes` : ce que Galette envoie au site, voir ci-dessous.
* `legacy_data` : mettez `true` pour envoyer les données comme avant la version
  3.0.0.

### Qui peut se connecter

* `active` : tous les adhérents actifs.
* `uptodate` : les adhérents actifs et à jour de cotisation.
* `teamonly` : l'équipe seulement, c'est-à-dire les administrateurs, les membres
  du bureau et les responsables de groupes. C'est la valeur par défaut.

Dans tous les cas, l'adhérent doit avoir une adresse de courriel valide dans
Galette.

### Ce que le site reçoit

Le scope `member` est toujours envoyé. Ajoutez les autres selon les besoins de
votre site :

* `member` : identifiant, nom, login, adresse de courriel, langue et statut.
* `member:personal` : date et lieu de naissance, genre, profession et
  identifiant GPG.
* `member:localization` : pays, région, ville et code postal.
* `member:localization:precise` : adresse complète.
* `member:phones` : numéros de téléphone fixe et mobile.
* `member:socials` : réseaux sociaux.
* `member:groups` : groupes de l'adhérent, avec leur statut, ainsi que `admin`,
  `staff`, `groupmanager` ou `uptodate` le cas échéant.
* `member:due_date` : date de fin d'adhésion.

## Configurer vos sites

Chaque site a besoin de quatre adresses. Remplacez le début par l'adresse de
votre Galette :

* `https://galette.example.org/plugins/oauth2/authorize` : autorisation.
* `https://galette.example.org/plugins/oauth2/access_token` : jeton d'accès.
* `https://galette.example.org/plugins/oauth2/user` : informations sur
  l'adhérent.
* `https://galette.example.org/plugins/oauth2/logout` : déconnexion.

Voici où les indiquer sur quelques sites. Ne recopiez pas le secret de ces
images : utilisez celui que vous avez écrit dans `config.yml`.

Flarum :

![Exemple de configuration Flarum](examples/flarum.png)

Nextcloud :

![Exemple de configuration Nextcloud](examples/nextcloud.png)

WordPress, avec l'extension Authorizer. Écrivez `username` au lieu de `login`
pour l'attribut qui contient l'identifiant :

![Exemple de configuration WordPress](examples/wordpress.png)

Drupal CMS :

![Exemple de configuration Drupal CMS](examples/drupal.png)

DokuWiki :

![Exemple de configuration DokuWiki](examples/dokuwiki.png)

## Mettre à jour depuis une version plus ancienne

### Depuis la version 3.0

* Chaque site doit avoir son propre `password` et son `redirect_uri`, sinon il
  est refusé. La raison est écrite dans les journaux de Galette.
* Le `password` de l'entrée `global` n'est plus utilisé.
* Les adhérents peuvent décocher ce qu'ils ne veulent pas envoyer au site.
* Les adhérents déjà connectés devront se reconnecter.

### Depuis la version 2

Faites aussi ce qui précède, puis :

* Dans `config.yml`, renommez `options` en `authorize`.
* Ajoutez les `scopes` dont vos sites ont besoin : certaines données qu'ils
  recevaient peuvent manquer.
* Les groupes sont maintenant ceux de Galette. La ligne `#GROUPS:…#` dans les
  informations d'un adhérent n'est plus lue, sauf si `legacy_data` est activé.
* Le statut de l'adhérent n'est plus le premier groupe, et les noms des groupes
  sont envoyés tels qu'ils sont dans Galette.
* Si un site dépend des anciennes données, ajoutez `legacy_data: true` à son
  entrée.

## En savoir plus sur OAuth2

* [OAuth 2.0 Server](https://oauth2.thephpleague.com/), la bibliothèque utilisée
  par le plugin
