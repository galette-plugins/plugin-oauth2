---
title: Documentación
description: Instalar el plugin y conectar sus sitios
---

Esta página trata de la versión 3.1, para Galette 1.3.

## Instalación

Descargue el plugin y colóquelo en el directorio `plugins` de Galette, como se
explica en el [manual de
Galette](https://doc.galette.eu/en/master/plugins/index.html).

Solo si utiliza el código fuente en lugar del archivo publicado, instale sus
dependencias:

```
cd plugin-oauth2
composer install --no-dev
```

## Configuración

Todos los archivos siguientes están en el directorio `config` del plugin. Guarde
una copia: tendrá que volver a ponerlos cuando actualice el plugin.

### Crear las claves

```
cd plugin-oauth2/config
openssl genrsa -out private.key 2048
openssl rsa -in private.key -pubout -out public.key
chmod 660 *.key
php ../vendor/bin/generate-defuse-key
```

El servidor web debe poder leer los dos archivos `.key`. El último comando
muestra una cadena larga: cópiela en `encryption-key.php`, en lugar de `KEY`.

### Declarar sus sitios

Cambie el nombre de `config.yml.dist` a `config.yml` y escriba una entrada para
cada sitio:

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

El nombre de una entrada debe empezar por `galette_`. Es el identificador
(client ID) que debe indicar al sitio, y `password` es el secreto. Estos ajustes
son obligatorios:

* `password`: uno diferente para cada sitio. El `abc123` de los ejemplos
  antiguos se rechaza.
* `redirect_uri`: la dirección a la que el sitio devuelve a los miembros,
  exactamente como la indica el sitio. Utilice una lista si hay varias.

Los demás son opcionales:

* `title`: el nombre del sitio, que se muestra a los miembros cuando inician
  sesión.
* `redirect_logout`: adónde enviar a los miembros cuando cierran la sesión. Sin
  él, van a la página de inicio de Galette.
* `authorize`: quién puede iniciar sesión, véase más abajo.
* `scopes`: lo que Galette envía al sitio, véase más abajo.
* `legacy_data`: póngalo en `true` para enviar los datos como antes de la
  versión 3.0.0.

### Quién puede iniciar sesión

* `active`: todos los miembros activos.
* `uptodate`: los miembros activos que están al día con su cuota.
* `teamonly`: solo el equipo, es decir, los administradores, los miembros de la
  junta y los responsables de grupos. Es el valor predeterminado.

En todos los casos, los miembros necesitan una dirección de correo electrónico
válida en Galette.

### Lo que recibe el sitio

El scope `member` se envía siempre. Añada los demás que necesite su sitio:

* `member`: identificador, nombre, usuario, correo electrónico, idioma y estado.
* `member:personal`: fecha y lugar de nacimiento, género, profesión e
  identificador GPG.
* `member:localization`: país, región, ciudad y código postal.
* `member:localization:precise`: dirección completa.
* `member:phones`: números de teléfono fijo y móvil.
* `member:socials`: redes sociales.
* `member:groups`: grupos del miembro, con su estado, y `admin`, `staff`,
  `groupmanager` o `uptodate` cuando corresponda.
* `member:due_date`: fecha de fin de la afiliación.

## Configurar sus sitios

Cada sitio necesita cuatro direcciones. Sustituya el principio por la dirección
de su Galette:

* `https://galette.example.org/plugins/oauth2/authorize`: autorización.
* `https://galette.example.org/plugins/oauth2/access_token`: token de acceso.
* `https://galette.example.org/plugins/oauth2/user`: información sobre el
  miembro.
* `https://galette.example.org/plugins/oauth2/logout`: cierre de sesión.

Aquí se indican en algunos sitios. No copie el secreto de estas imágenes:
utilice el que ha escrito en `config.yml`.

Flarum:

![Ejemplo de configuración de Flarum](examples/flarum.png)

Nextcloud:

![Ejemplo de configuración de Nextcloud](examples/nextcloud.png)

WordPress, con el plugin Authorizer. Escriba `username` en lugar de `login` como
atributo que contiene el nombre de usuario:

![Ejemplo de configuración de WordPress](examples/wordpress.png)

Drupal CMS:

![Ejemplo de configuración de Drupal CMS](examples/drupal.png)

DokuWiki:

![Ejemplo de configuración de DokuWiki](examples/dokuwiki.png)

## Actualizar desde una versión anterior

### Desde la versión 3.0

* Cada sitio debe tener su propio `password` y su `redirect_uri`, o se rechaza.
  El motivo queda escrito en los registros de Galette.
* El `password` de la entrada `global` ya no se utiliza.
* Los miembros pueden desmarcar lo que no quieren enviar al sitio.
* Los miembros que ya habían iniciado sesión tienen que volver a hacerlo.

### Desde la versión 2

Haga también lo anterior y, después:

* En `config.yml`, cambie el nombre de `options` a `authorize`.
* Añada los `scopes` que necesiten sus sitios: pueden faltar algunos datos que
  antes recibían.
* Los grupos son ahora los de Galette. La línea `#GROUPS:…#` en la información
  de un miembro ya no se lee, salvo si `legacy_data` está activado.
* El estado del miembro ya no es el primer grupo, y los nombres de los grupos se
  envían tal como están en Galette.
* Si un sitio depende de los datos antiguos, añada `legacy_data: true` a su
  entrada.

## Más información sobre OAuth2

* [OAuth 2.0 Server](https://oauth2.thephpleague.com/), la biblioteca que
  utiliza el plugin
