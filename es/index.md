---
title: Galette OAuth2
description: Una sola cuenta para todos los sitios web de su asociación
---

Su sitio web, sus archivos compartidos, su foro: los miembros inician sesión en
todas partes con el usuario y la contraseña que ya tienen en Galette.

![Los archivos de un club deportivo, con un solo botón para iniciar sesión con
Galette](images/home/cloud-login.png)

## Nada nuevo que recordar

* **Un botón en su sitio** Los miembros hacen clic en él y se abre Galette.
* **Su contraseña habitual** Con el segundo factor, si lo han activado en
  Galette.
* **Ya están dentro** En la mayoría de los sitios, su cuenta se crea la primera
  vez que entran.

![Galette pide el usuario y la contraseña habituales para abrir los archivos del
club](images/home/galette-login.png)

## ¿Qué va a abrir a sus miembros?

### Su sitio web

Páginas solo para miembros, o artículos escritos entre varias personas, con
[WordPress](https://wordpress.org/) o [Drupal](https://www.drupal.org/).

### Sus archivos

Actas, calendarios y fotos en un mismo lugar, con
[Nextcloud](https://nextcloud.com/).

### Sus debates

Un foro sin un registro más, con [Flarum](https://flarum.org/).

### Sus conocimientos

Guías que los miembros escriben juntos, con
[DokuWiki](https://www.dokuwiki.org/).

![La página de inicio de sesión de un sitio WordPress, con el botón para iniciar
sesión con Galette](images/home/website-login.png)

## Usted decide quién entra

* **Para cada sitio** Todos los miembros activos, solo los que están al día con
  su cuota, o solo su equipo.
* **Un solo lugar que gestionar** Un miembro desactivado en Galette ya no puede
  iniciar sesión con ella en ningún sitio.
* **Los grupos también pueden servir** Los entrenadores encuentran la carpeta de
  los entrenadores, si el sitio gestiona grupos.

![Una carpeta compartida con los entrenadores del club, en
Nextcloud](images/home/cloud-files.png)

## Los miembros saben lo que comparten

Antes de abrir el sitio por primera vez, Galette muestra lo que este solicita:
nombre, correo electrónico, grupos… Los miembros aceptan o cancelan.

Su contraseña se queda en Galette. Los demás sitios nunca la ven.

![El sitio solicita la información básica y los grupos del miembro, que puede
aceptar o cancelar](images/home/consent.png)

## ¿Quiere probarlo?

El plugin es libre y gratuito. Descárguelo con el botón situado en la parte
superior de esta página y siga la documentación.

**[Leer la documentación](documentation.html)** [Hacer una
pregunta](https://github.com/galette-plugins/plugin-oauth2/issues)

### ¿Quién puede instalarlo?

Alguien que se maneje bien con el alojamiento de sus sitios: hay que crear unas
claves y rellenar un archivo. Cada sitio necesita también una extensión que
permita iniciar sesión con «OAuth2», el nombre de esta técnica. Una vez hecho,
los miembros no tienen que instalar nada.
