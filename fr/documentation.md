---
title: Documentation
description: Set up the plugin, then connect your sites
---

This page is about version 3.1, for Galette 1.3.

## Configuration

Download the plugin and put it in the `plugins` directory of Galette, as
explained in the [Galette
manual](https://doc.galette.eu/en/master/plugins/index.html).

Only if you use the source code instead of the released archive, install its
dependencies:

```
cd plugin-oauth2
composer install --no-dev
```

## Configuration

All the files below are in the `config` directory of the plugin. Keep a copy of
them: you will have to put them back when you update the plugin.

### Create the keys

```
cd plugin-oauth2/config
openssl genrsa -out private.key 2048
openssl rsa -in private.key -pubout -out public.key
chmod 660 *.key
php ../vendor/bin/generate-defuse-key
```

The web server must be able to read both `.key` files. The last command displays
a long string: copy it in `encryption-key.php`, in place of `KEY`.

### Declare your sites

Rename `config.yml.dist` to `config.yml`, and write one entry for each site:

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

The name of an entry must start with `galette_`. It is the identifier (client
ID) to give to the site, and `password` is the secret. These settings are
mandatory:

* `password`: a different one for each site. The `abc123` one of older examples
  is refused.
* `redirect_uri`: the address the site sends members back to, exactly as the
  site gives it. Use a list if there are several.

The others are optional:

* `title`: the name of the site, displayed to members when they log in.
* `redirect_logout`: where to send members after they log out. Without it, they
  go to the home page of Galette.
* `authorize`: who can log in, see below.
* `scopes`: what Galette sends to the site, see below.
* `legacy_data`: set it to `true` to send data as before version 3.0.0.

### Who can log in

* `active`: all active members.
* `uptodate`: active members whose membership is up to date.
* `teamonly`: the team only, that is administrators, staff members and group
  managers. This is the default.

In all cases, members need a valid email address in Galette.

### What the site receives

The `member` scope is always sent. Add the others your site needs:

* `member`: identifier, name, login, email address, language and status.
* `member:personal`: birth date and place, gender, job and GPG identifier.
* `member:localization`: country, region, town and zip code.
* `member:localization:precise`: full address.
* `member:phones`: phone and mobile phone numbers.
* `member:socials`: social networks.
* `member:groups`: groups of the member, with their status, and `admin`,
  `staff`, `groupmanager` or `uptodate` when they apply.
* `member:due_date`: end date of the membership.

## Set up your sites

Each site needs four addresses. Replace the beginning with the address of your
Galette:

* `https://galette.example.org/plugins/oauth2/authorize`: authorization.
* `https://galette.example.org/plugins/oauth2/access_token`: access token.
* `https://galette.example.org/plugins/oauth2/user`: information about the
  member.
* `https://galette.example.org/plugins/oauth2/logout`: logout.

Here is where to set them on some sites. Do not copy the secret of these
pictures: use the one you have written in `config.yml`.

Flarum:

![Exemple de configuration Flarum](examples/flarum.png)

Nextcloud:

![Exemple de configuration Nextcloud](examples/nextcloud.png)

WordPress, with the Authorizer plugin. Write `username` instead of `login` as
the attribute containing the username:

![WordPress configuration example](examples/wordpress.png)

Drupal CMS:

![Drupal CMS configuration example](examples/drupal.png)

DokuWiki:

![DokuWiki configuration example](examples/dokuwiki.png)

## Update from an older version

### From version 3.0

* Every site must have its own `password` and its `redirect_uri`, or it is
  refused. The reason is written in the logs of Galette.
* The `password` of the `global` entry is no longer used.
* Members can uncheck what they do not want to send to the site.
* Members already logged in have to log in again.

### From version 2

Do the above as well, then:

* In `config.yml`, rename `options` to `authorize`.
* Add the `scopes` your sites need: some data they received may be missing.
* Groups are now those of Galette. The `#GROUPS:…#` line in the information of a
  member is no longer read, unless `legacy_data` is set.
* The status of the member is no longer the first group, and group names are
  sent as they are in Galette.
* If a site relies on the former data, add `legacy_data: true` to its entry.

## More about OAuth2

* [OAuth 2.0 Server](https://oauth2.thephpleague.com/), the library the plugin
  uses
