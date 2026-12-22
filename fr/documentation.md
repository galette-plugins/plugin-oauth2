---
title: Documentation
description: Mettre à jour depuis la version 3, puis passer vos sites à Galette
---

Cette page concerne la version 4, pour Galette 1.4. Si vous utilisez Galette
1.3, voyez la [documentation de la version
3](https://github.com/galette-plugins/plugin-oauth2/blob/3.1.1/README.md).

La version 4 n'a plus ni serveur, ni clés, ni page de connexion : Galette s'en
charge. Il n'y a rien à installer avec `composer`, et rien à générer.

## Mettre à jour depuis la version 3

Galette 1.4 désactive la version 3 du plugin : de la mise à jour de Galette
jusqu'à la fin de ces étapes, les adhérents ne peuvent pas se connecter à vos
sites. Prévoyez un moment pour cela, et essayez d'abord sur une instance de test
si vous le pouvez.

1. Sauvegardez le dossier `config` du plugin. Son fichier `config.yml` contient
   vos applications et leurs secrets.
2. Mettez à jour Galette, puis le plugin. Remettez votre fichier `config.yml`
   dans le dossier `config`.
3. Vérifiez que l'extension PHP `openssl` est chargée sur votre serveur :
   Galette en a besoin. Il n'y a rien à activer : la connexion à d'autres sites
   l'est toujours tant que ce plugin est actif.
4. Importez vos applications. Allez dans **Configuration > Applications**, et
   cliquez sur **Importer les applications du plugin OAuth2** : avant que vous
   confirmiez, Galette affiche ce qui sera importé, et pourquoi certaines
   applications ne peuvent pas l'être. La ligne de commande fait la même chose :

   ```
   php bin/console oauth:import-plugin --dry-run
   php bin/console oauth:import-plugin
   ```

5. Connectez-vous à chacun de vos sites pour vérifier.
6. Supprimez `private.key`, `public.key` et `encryption-key.php` du dossier
   `config` : ils ne servent plus. Supprimez aussi `config.yml`, sauf si l'une
   de vos applications utilise `legacy_data`.

Il n'y a rien à changer sur vos sites, sauf s'ils utilisent la méthode PKCE
`plain` : elle est maintenant refusée, choisissez `S256`.

### Ce qui ne peut pas être importé

* **Les adresses qui commencent par `http`** : les sites doivent utiliser
  `https`. La seule exception est `http://127.0.0.1`, pour faire des essais sur
  votre ordinateur. Une application à qui il ne reste aucun `redirect_uri`
  valide n'est pas importée.
* **Les applications sans `password` à elles**, ou avec le `abc123` des
  exemples. La version 3.1 les refusait déjà.
* **La ville, la région et le pays seuls** (`member:localization`) : un site
  reçoit maintenant l'adresse postale entière, ou rien.

Vous pouvez corriger `config.yml` et recommencer l'import : les applications
déjà importées restent comme elles sont.

### Ce qui change pour les adhérents

* Ils se connectent sur la page de connexion habituelle de Galette, avec leur
  second facteur s'ils en ont un. S'ils sont déjà connectés à Galette, ils n'ont
  rien à saisir.
* Ils doivent se reconnecter à chaque site après la mise à jour.
* Ils donnent leur accord une fois pour chaque site. Ils peuvent changer d'avis
  depuis **Applications connectées**, dans le menu **Mon compte**. Vous pouvez
  aussi choisir de ne pas le leur demander, depuis la page de l'application.
* Galette demande une confirmation quand ils se déconnectent depuis un site.

## Ce que les sites reçoivent

Les noms des informations envoyées n'ont pas changé. Ce qu'un site reçoit se
choisit maintenant sur sa page, dans **Configuration > Applications**, quoi que
le site demande :

| Coché dans Galette | Scope dans la version 3 | Ce que le site reçoit |
|---|---|---|
| Nom, identifiant et langue (obligatoire) | `member` | `id`, `sub`, `identifier`, `name`, `displayName`, `username`, `userName`, `locale`, `language`, `status` |
| Adresse courriel | `member` | `email`, `mail`, `email_verified` |
| Numéro de téléphone | `member:phones` | `phone`, `mobile_phone` |
| Adresse postale | `member:localization:precise` | `address` |
| Groupes | `member:groups` | `groups` : groupes et statut de l'adhérent, et `uptodate` s'il est à jour de cotisation |
| Rôle | `member:groups` | `admin`, `staff` et `groupmanager`, ajoutés à `groups` |
| Adhésion | `member:due_date` | `due_date` |
| Date et lieu de naissance, genre, profession et clé GPG | `member:personal` | `birthdate`, `birthplace`, `gender`, `job`, `gpgid` |
| Réseaux sociaux | `member:socials` | `socials` |

Quand l'adresse de courriel est cochée, les adhérents qui n'en ont pas de valide
ne peuvent pas se connecter au site. `email_verified` est nouveau : il indique
si l'adhérent a confirmé l'adresse avec le code que Galette y envoie.

Si une application a `legacy_data: true` dans `config.yml`, l'identifiant et les
groupes lui sont toujours envoyés comme avant la version 3.0.0. Dans ce cas,
gardez le fichier.

## Passer vos sites à Galette

Rien ne presse, mais ce plugin ne sera pas maintenu éternellement. Un site à la
fois :

1. Renseignez **URL de Galette** dans les préférences de Galette, si ce n'est
   pas déjà fait. Elle doit commencer par `https`. Les sites qui utilisent les
   adresses du plugin n'en ont pas besoin, les autres si.
2. Ouvrez les réglages du site, et remplacez les adresses du plugin par celles
   de Galette. La plupart des sites les trouvent tout seuls à partir de
   `https://galette.example.org/.well-known/openid-configuration`. L'identifiant
   et le secret ne changent pas.
3. Remplacez les noms des scopes et des champs : ce ne sont pas les mêmes. Le
   [manuel de
   Galette](https://doc.galette.eu/en/master/usermanual/openid_connect.html) en
   donne la liste, avec les réglages d'applications courantes.
4. Connectez-vous, et vérifiez que vous retrouvez votre compte existant sur le
   site, et non un nouveau.

Certains sites reconnaissent leurs comptes d'après l'extension utilisée pour se
connecter. Si vous changez aussi d'extension, essayez d'abord avec un seul
compte.

Une fois que plus aucun site n'utilise les adresses ci-dessous, supprimez ce
plugin. Cochez ensuite **Activer la connexion à d'autres sites** dans les
paramètres de sécurité des préférences de Galette, ou lancez la commande
ci-dessous : sans le plugin, les adhérents ne peuvent se connecter à vos sites
que si ce réglage est activé.

```
php bin/console openid:enable
```

## Adresses du plugin

| Adresse | Usage |
|---|---|
| `/plugins/oauth2/authorize` | autorisation |
| `/plugins/oauth2/access_token` | jeton d'accès |
| `/plugins/oauth2/user` | informations sur l'adhérent |
| `/plugins/oauth2/logout` | déconnexion |

Voici où elles se règlent sur quelques sites. Ces exemples concernent les sites
qui utilisent déjà le plugin ; ne les suivez pas pour en ajouter un nouveau. Le
secret `abc123` qu'ils montrent est refusé : chaque application a le sien.

Flarum :

![Exemple de configuration Flarum](examples/flarum.png)

Nextcloud :

![Exemple de configuration Nextcloud](examples/nextcloud.png)

WordPress :

![Exemple de configuration WordPress](examples/wordpress.png)

Drupal CMS :

![Exemple de configuration Drupal CMS](examples/drupal.png)

DokuWiki :

![Exemple de configuration DokuWiki](examples/dokuwiki.png)

## En cas de problème

* **« Signing in on other sites is not available »** : l'extension PHP `openssl`
  n'est pas chargée sur le serveur.
* **Les adhérents ne peuvent plus se connecter une fois le plugin supprimé** :
  cochez **Activer la connexion à d'autres sites** dans les paramètres de
  sécurité de Galette.
* **« Application cliente inconnue »** : l'application n'a pas été importée, est
  désactivée, ou « Nom, identifiant et langue » n'est pas coché sur sa page.
* **L'adresse de redirection est refusée** : celle qu'envoie le site doit être
  exactement la même que sur la page de l'application, jusqu'à la barre oblique
  finale.
* **WordPress affiche « Email address must be verified to log in »** : les
  versions récentes de l'extension Authorizer refusent les adhérents qui n'ont
  pas confirmé leur adresse. Ils peuvent le faire depuis leur fiche dans
  Galette, avec **Confirmer cette adresse**. Pour laisser entrer les autres,
  décochez **Require verified email** dans les réglages de l'extension : elle
  leur envoie alors un lien par courriel la première fois, pour vérifier leur
  adresse.
* **Le site refuse la connexion, avec une erreur PKCE** : choisissez la méthode
  `S256` dans ses réglages, `plain` est refusée.
