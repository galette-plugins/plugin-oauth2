Members can sign in on third party websites, like [Flarum](https://flarum.org/), [Nextcloud](https://nextcloud.com/), and so on, with their Galette account.

**Since Galette 2.0, this is a feature of Galette itself**, with OpenID Connect. Version 4 of this plugin only keeps the addresses of the previous ones alive, so that sites already set up go on working without any change. It has no server, no keys and no login page any more.

* New sites must be set up from the applications page of Galette; they do not need this plugin.
* This plugin is deprecated. Once all your sites use the addresses of Galette, you can remove it.
* Signing in on other sites stays enabled in Galette while this plugin is active. It needs the `openssl` PHP extension.

# Updating from version 3

As long as you do not follow those steps, members cannot sign in on your sites. Back up the `config` directory first.

1. Update the plugin, and keep your `config/config.yml` file.
2. Import your applications, from the button of the applications page of Galette, or with:
   ```
   bin/console oauth:import-plugin --dry-run
   bin/console oauth:import-plugin
   ```
   What cannot be imported is displayed, with the reason.
3. Sign in on each site to check it.
4. Remove from the `config` directory the files that are no longer used: `private.key`, `public.key` and `encryption-key.php`. `config.yml` is only used for `legacy_data` entries: remove it as well if you have none, it holds secrets.

## What changes

* Members sign in on the usual login page of Galette, with their second factor if they have one. Being logged in Galette already is enough.
* They agree once for each site, and can change their mind from their account.
* Sites get what is set on the applications page of Galette, whatever they ask for.
* Sites and members have to sign in again after the update: previous access tokens are no longer valid.
* Logging out from a site asks for a confirmation in Galette.
* Addresses must start with `https`; the only exception is `http://127.0.0.1`. Sites without it cannot be imported.
* Only the town, region and country of members (`member:localization`) can no longer be sent: it is their whole postal address, or nothing.
* The `plain` PKCE method is refused, use `S256`.

# Addresses

| Address | Use |
|---|---|
| `/plugins/oauth2/authorize` | authorization |
| `/plugins/oauth2/access_token` | access token |
| `/plugins/oauth2/user` | user information |
| `/plugins/oauth2/logout` | logout |

# User information

Names are the ones of the previous versions. What is sent depends on what is checked for the application in Galette:

* name, login and language: `id`, `sub`, `identifier`, `name`, `displayName`, `username`, `userName`, `locale`, `language` and `status`; this one is required,
* email address: `email`, `mail` and `email_verified`, true once the member has confirmed the address with the code Galette sends; members without a valid address are refused,
* phone number: `phone` and `mobile_phone`,
* postal address: `address`,
* groups: `groups`, with the status of the member, and `uptodate` if they are,
* role: `admin`, `staff` and `groupmanager`, in `groups` as well,
* membership: `due_date`,
* birth date and place, gender, job and GPG key: `birthdate`, `birthplace`, `gender`, `job` and `gpgid`,
* social networks: `socials`.

With `legacy_data: true` in the entry of an application in `config.yml`, login and groups are sent as they were before version 3.0.0.

# Move a site to the addresses of Galette

Most of sites can read their settings from `https://your-galette/.well-known/openid-configuration`. Identifier and secret do not change. Names of user information do, as well as those of scopes.

Examples of settings with the addresses of this plugin:

The corresponding Flarum configuration:

![Flarum configuration example](examples/flarum.png)

The corresponding NextCloud configuration:

![Nextcloud configuration example](examples/nextcloud.png)

The corresponding Wordpress configuration:

![Wordpress configuration example](examples/wordpress.png)

The corresponding Drupal CMS configuration:

![Drupal CMS configuration example](examples/drupal.png)

The corresponding DokuWiki configuration:

![DokuWiki configuration example](examples/dokuwiki.png)
