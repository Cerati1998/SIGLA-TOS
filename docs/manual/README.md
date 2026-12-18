# Manual de usuario de SIGLA 2.0

El original del manual (H52). Sigue la identidad visual de los manuales de Grupo Macromar: lienzo «Identidad visual institucional: Manuales Grupo Macromar», páginas «Identidad y reglas» y «Plantilla A4». El lienzo es la plantilla maestra y no se edita para armar el manual.

| Archivo | Qué es |
|---|---|
| `index.html` | El texto del manual: portada, secciones preliminares y los siete capítulos. |
| `manual.css` | Los estilos de impresión A4, con la paleta y los componentes de la identidad. |
| `manual.js` | Arma el índice, la lista de secciones de cada separador y el número de cada figura. |
| `capturas/` | Las capturas (`.jpg`), sin marcadores: lo que muestra cada una se explica en el texto. No se suben al repositorio (están en `.gitignore`): se toman con `capturar.mjs`, como se explica abajo. |
| `paginas.js` | Lo escribe `armar-pdf.mjs`. No se edita a mano. |
| `manual-sigla-2.0.pdf` | El manual general exportado, para el Administrador y el Supervisor. |
| `manual-sigla-2.0-bodega.pdf`, `manual-sigla-2.0-inspector-certificado.pdf`, `manual-sigla-2.0-inspector-checkpoint.pdf` | Los manuales por rol: salen del mismo `index.html` (`?rol=` en la dirección), con el capítulo 1 y solo los capítulos y secciones del rol (`data-roles` en cada capítulo y en los títulos que se apartan de él), renumerados. Ninguno de los PDF se sube al repositorio (están en `.gitignore`): se exportan y se comparten aparte. |
| `herramientas/` | Los scripts, en Node 22 y sin paquetes. |

## Cuándo se actualiza

Si una historia cambia una pantalla o un proceso que sale en el manual, su parte se actualiza en el mismo PR: el texto, y se vuelven a tomar las capturas y a exportar los PDF (el general y los de rol), que no se suben (Definition of Done, Parte 3, punto 7). Cada PDF publicado suma una fila al historial de versiones de la sección «Control de versiones».

## Cómo volver a tomar las capturas

Las capturas salen de una base aparte, `sigla_manual`, con datos inventados (`database/seeders/ManualSeeder.php`). La base de trabajo no se toca. Ningún dato real de clientes, embarcadores, conductores ni trabajadores va al manual.

```bash
# 1. Cargar los datos inventados en la base del manual (la crea de cero).
DB_DATABASE=sigla_manual php artisan migrate:fresh --seeder=ManualSeeder --no-interaction

# 2. En otra terminal: el SIGLA 1.0 falso, que responde solicitudes inventadas.
node docs/manual/herramientas/sigla1-falso.mjs

# 3. En otra terminal, desde la carpeta public: SIGLA contra la base del manual, en el puerto 8010.
cd public && DB_DATABASE=sigla_manual APP_URL=http://127.0.0.1:8010 SESSION_DOMAIN=null SESSION_SECURE_COOKIE=false \
  SIGLA1_API_URL=http://127.0.0.1:8011 SIGLA1_API_TOKEN=manual PHP_CLI_SERVER_WORKERS=4 \
  php -S 127.0.0.1:8010 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php

# 4. Tomar todas las capturas, o solo una por su nombre.
node docs/manual/herramientas/capturar.mjs
node docs/manual/herramientas/capturar.mjs 2-kits-lista
```

Si la base `sigla_manual` no existe, se crea una vez con `php artisan tinker --execute 'DB::statement("CREATE DATABASE sigla_manual CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");'`.

## Cómo exportar el PDF

```bash
node docs/manual/herramientas/armar-pdf.mjs
```

Imprime el manual con Chrome dos veces: la primera para saber en qué página queda cada título (con `pdftotext`, que trae Git para Windows), y la segunda para el PDF final, con el índice numerado. Para verlo sin exportar, abre `index.html` en Chrome y usa Imprimir: la vista previa muestra las páginas A4 con su cabecera y su pie.
