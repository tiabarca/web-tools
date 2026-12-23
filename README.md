# Web tools

Web de herramientas en PHP y MySQL, sin framework. Primera herramienta: amigo invisible.

## Instalar
1. Requisitos: PHP 8.1 o superior con `pdo_mysql`, `mbstring` y `sodium`, y MySQL 5.7+ o MariaDB.
2. Crea una base de datos vacía y un usuario con permisos sobre ella.
3. Copia `inc/config.example.php` como `inc/config.php` y pon los datos. No lo compartas.
4. Sube la carpeta al alojamiento, en la raíz o en una subcarpeta. Las tablas se crean en la primera visita al amigo invisible que use la base de datos.
5. Sírvela con https: los enlaces llevan la clave de cada resultado.

En Apache, `inc/.htaccess` cierra esa carpeta y el `.htaccess` de la raíz oculta `.git` y el README (hace falta `AllowOverride All` o, al menos, `FileInfo AuthConfig`). En nginx añade `location ~ /inc/ { deny all; }`, `location ~ /\.(?!well-known/) { deny all; }` y `location ~ /README\.md$ { deny all; }`.

## Añadir otra herramienta
Crea una carpeta con su `index.php`, carga `../inc/base.php`, pinta con `page()` y añade su bloque en `index.php`.

## Estructura
```
index.php           Portada
amigo-invisible/    Herramienta: amigo invisible
inc/                Código común, lógica, esquema SQL y configuración
assets/             CSS y JavaScript
```
