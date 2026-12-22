---
title: Documentation
description: Update from version 3, then move your sites to Galette
---

This page is about version 4, for Galette 1.4. If you use Galette 1.3, see the
[documentation of version 3](https://github.com/galette-plugins/plugin-oauth2/blob/3.1.1/README.md).

Version 4 has no server, no keys and no login page any more: Galette does all of
that. There is nothing to install with `composer`, and nothing to generate.

## Update from version 3

Galette 1.4 disables version 3 of the plugin: from the update of Galette until
the end of these steps, members cannot sign in on your sites. Plan a moment for
it, and try it on a test instance first if you can.

1. Back up the `config` directory of the plugin. Its `config.yml` file holds your
   applications and their secrets.
2. Update Galette, then the plugin. Put your `config.yml` file back in the
   `config` directory.
3. Check that the `openssl` PHP extension is loaded on your server: Galette needs it.
   There is nothing to enable, signing in on other sites always is while this
   plugin is active.
4. Import your applications. Go to **Configuration > Applications**, and click on
   **Import applications of the OAuth2 plugin**: Galette displays what will be
   imported, and why some applications cannot be, before you confirm. The command
   line does the same:

   ```
   php bin/console oauth:import-plugin --dry-run
   php bin/console oauth:import-plugin
   ```

5. Sign in on each of your sites to check it.
6. Remove `private.key`, `public.key` and `encryption-key.php` from the `config`
   directory: they are no longer used. Remove `config.yml` as well, unless one of
   your applications uses `legacy_data`.

There is nothing to change on your sites, unless they use the `plain` PKCE method:
it is now refused, choose `S256`.

### What cannot be imported

* **Addresses that start with `http`**: sites must use `https`. The only
  exception is `http://127.0.0.1`, to try things on your own computer. An
  application with no valid `redirect_uri` left is not imported.
* **Applications with no `password` of their own**, or with the `abc123` one of
  the examples. Version 3.1 already refused them.
* **The town, region and country alone** (`member:localization`): a site now gets
  the whole postal address, or nothing.

You can fix `config.yml` and import again: applications already imported are left
as they are.

### What changes for members

* They sign in on the usual login page of Galette, with their second factor if
  they have one. If they are already logged in to Galette, they have nothing to
  type.
* They have to sign in again on each site after the update.
* They agree once for each site. They can change their mind from **Connected
  applications**, in the **My Account** menu. You can also choose not to ask them,
  from the page of the application.
* Galette asks for a confirmation when they log out from a site.

## What sites receive

The names of the information sent have not changed. What a site gets is now chosen
on its page in **Configuration > Applications**, whatever the site asks for:

| Checked in Galette | Scope in version 3 | What the site receives |
|---|---|---|
| Name, login and language (required) | `member` | `id`, `sub`, `identifier`, `name`, `displayName`, `username`, `userName`, `locale`, `language`, `status` |
| Email address | `member` | `email`, `mail`, `email_verified` |
| Phone number | `member:phones` | `phone`, `mobile_phone` |
| Postal address | `member:localization:precise` | `address` |
| Groups | `member:groups` | `groups`: groups and status of the member, and `uptodate` if their dues are |
| Role | `member:groups` | `admin`, `staff` and `groupmanager`, added to `groups` |
| Membership | `member:due_date` | `due_date` |
| Birth date and place, gender, job and GPG key | `member:personal` | `birthdate`, `birthplace`, `gender`, `job`, `gpgid` |
| Social networks | `member:socials` | `socials` |

When the email address is checked, members without a valid one cannot sign in on
the site. `email_verified` is new: it tells whether the member has confirmed the
address with the code Galette sends to it.

If an application has `legacy_data: true` in `config.yml`, login and groups are
still sent to it as they were before version 3.0.0. Keep the file in that case.

## Move your sites to Galette

Nothing is urgent, but this plugin will not be maintained forever. One site at a
time:

1. Fill in **Galette base URL** in the preferences of Galette, if it is not set yet.
   It must start with `https`. Sites that use the addresses of the plugin do not
   need it, the others do.
2. Open the settings of the site, and replace the addresses of the plugin with
   those of Galette. Most sites find them by themselves from
   `https://galette.example.org/.well-known/openid-configuration`. The identifier
   and the secret do not change.
3. Replace the names of scopes and fields: they are not the same. The
   [Galette manual](https://doc.galette.eu/en/master/usermanual/openid_connect.html)
   lists them, with the settings of common applications.
4. Sign in, and check that you get your existing account on the site, not a new
   one.

Some sites know their accounts by the plugin used to sign in. If you change that
plugin as well, try with a single account first.

Once no site uses the addresses below any more, remove this plugin. Then check
**Enable signing in on other sites** in the security parameters of the preferences
of Galette, or run the command below: without the plugin, members can only sign in
on your sites if this setting is on.

```
php bin/console openid:enable
```

## Addresses of the plugin

| Address | Use |
|---|---|
| `/plugins/oauth2/authorize` | authorization |
| `/plugins/oauth2/access_token` | access token |
| `/plugins/oauth2/user` | user information |
| `/plugins/oauth2/logout` | logout |

Here is where they are set on some sites. These examples are for sites that
already use the plugin; do not follow them to add a new one. The `abc123` secret
they show is refused: each application has its own.

Flarum:

![Flarum configuration example](examples/flarum.png)

Nextcloud:

![Nextcloud configuration example](examples/nextcloud.png)

WordPress:

![WordPress configuration example](examples/wordpress.png)

Drupal CMS:

![Drupal CMS configuration example](examples/drupal.png)

DokuWiki:

![DokuWiki configuration example](examples/dokuwiki.png)

## If something goes wrong

* **"Signing in on other sites is not available"**: the `openssl` PHP extension is
  not loaded on the server.
* **Members can no longer sign in once the plugin is removed**: check **Enable
  signing in on other sites** in the security parameters of Galette.
* **"Unknown client application"**: the application has not been imported, is
  disabled, or "Name, login and language" is not checked on its page.
* **The redirect address is refused**: the one the site sends must be exactly the
  same as on the page of the application, down to the final slash.
* **WordPress says "Email address must be verified to log in"**: recent versions of
  the Authorizer plugin refuse members who have not confirmed their address. They
  can do it from their card in Galette, with **Confirm this address**. To let the
  others in, uncheck **Require verified email** in the settings of the plugin: it
  then emails members a link the first time, to check their address.
* **The site refuses the sign in, with a PKCE error**: choose the `S256` method in
  its settings, `plain` is refused.
