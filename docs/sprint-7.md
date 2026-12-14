# Sprint 7 · SIGLA 2.0 (TOS)

**Estado:** en planificación desde el 2026-12-14. Falta la aprobación del Scrum Master.
**Fechas:** lunes 14 al viernes 18 de diciembre de 2026 (1 semana; la planificación es el lunes 14). Por confirmar.
**Capacidad:** 30 horas en total, como en el Sprint 5 (propuesta de Claude Code, por confirmar). Unas 2 horas se reservan para los eventos del sprint; quedan unas 28 para tareas.
**Unidad de estimación:** horas.
**Repositorio:** https://github.com/Cerati1998/SIGLA-TOS.git
**Lienzo de Claude Design:** https://claude.ai/artifact/3zgDe8hgTDesp32V3Shhca
**Sprint anterior:** `docs/sprint-6.md` y su reporte `docs/sprint-6-report.md`.

## Dónde quedamos
Al cierre del Sprint 6 están en `main` 54 historias, y con H24 todas las del Product Goal están construidas. Del Sprint 6 pasan a este sprint:
- **Roles en producción** (T119): espera el despliegue de H24.
- **El cron de las tareas programadas** (T122), pasado por el usuario el 2026-12-11.
- **El manual de SIGLA 2.0** (T120 y T121), pasado por el usuario el 2026-12-11.
- **Las tablas con Desde y Hasta** (T123), todavía sin decisión del usuario.

La rama `docs/glosario-h53` del colega, que el reporte del Sprint 6 dejaba por decidir, ya entró a `main` con el PR #173.

El 2026-12-14, al planificar, el usuario sumó:
- **Un catálogo de naves.** Al importar la solicitud de retiro de SIGLA 1.0 en la asignación, la nave se busca y, si no existe, se crea (firstOrCreate), «igual que la línea naviera».
- **Los anuncios de nave**, en el grupo «Certificación» del menú, para guardar la nave, el viaje y la ETA que pide el reporte.
- **El reporte de dispositivos por nave con la plantilla GWF**, en el reporte de certificaciones: el desglose de todos los dispositivos de cada asignación, en la certificación y en el checkpoint, agrupado por nave y viaje, con un filtro nuevo por nave. Sale del archivo `documentation/REPORTES/56.  SEMANA 43_Reporte GWF CHECK POINT MN MAERSK JALAN 643N ETA 23.10.xlsx`. La hoja Resumen se suma si se puede.
- **El manual**, que entra a este sprint.

## Sprint Goal
Propuesta de Claude Code, por confirmar: que cada certificación quede enlazada a su nave y a su viaje, para entregarle a la naviera su reporte de dispositivos sin armarlo a mano; tener el manual de SIGLA 2.0, y dejar en producción los roles y las tareas programadas.

## Historias y trabajo del sprint
Orden propuesto por Claude Code, por confirmar: primero lo de producción, que es corto y frena a T119; después lo que el usuario sumó al planificar, en el orden en que una historia necesita a la otra (naves, anuncios y reporte); al final el manual y las tablas con Desde y Hasta.
- **Producción:** desplegar H24 y E11 (T139), los roles de cada usuario (T119) y el cron (T122).
- **H57 · Gestionar naves** y **H58 · Gestionar anuncios de nave:** armarlas y aprobarlas juntas (T134) y construirlas (T135 y T136).
- **H59 · Reporte de dispositivos por nave (plantilla GWF):** armarla y aprobarla (T137) y construirla (T138).
- **H52 · Manual de SIGLA 2.0:** armarla y aprobarla (T120) y escribirla (T121).
- **Tablas con Desde y Hasta:** decidir si se hace y, si va, hacerla (T123).

## Acuerdos de la retrospectiva del Sprint 6
Propuestos en `docs/sprint-6-report.md` (sección 9.2). Por confirmar con el Scrum Master.
1. **El viernes, solo para cerrar.** Mantener «nada de épicas nuevas el último día». Si el usuario decide saltarlo, se anota en el sprint con su razón.
2. **El colega también anota sus horas.** Cada tarea lleva su hora de inicio y de fin en la nota de la marca, quien sea que la haga.
3. **Decidir los pendientes que se arrastran al planificar.** T123 se decide en este Sprint Planning: se hace, con fecha, o se descarta.
4. **Un número no se reusa.** Si una historia o tarea se quita, su número queda retirado, y la nueva toma el siguiente libre.
5. **Desplegar primero.** El sprint empieza con el despliegue de H24 y E11, T119 y el cron (T122), antes de construir algo nuevo.

Siguen vigentes los acuerdos del Sprint 4 (tareas sumadas en `main` primero, la marca en el mismo PR y nada de épicas nuevas el último día) y los del Sprint 5 (medir el trabajo previo, bajar las estimaciones de construcción, lo que sale al probar como tarea, el número del PR en la marca antes del merge y los pendientes de producción como tarea).

## Tareas
Marca de avance: `[ ]` pendiente, `[x]` terminada. Las tareas nuevas siguen desde T134; las que vienen del Sprint 6 conservan su número. Las horas son una propuesta de Claude Code, ya con el acuerdo 2 del Sprint 5.

### Producción
Al inicio del sprint (acuerdo 5 propuesto).

- [ ] **T139** · Producción · Desplegar H24 y E11. El usuario lanza el despliegue manual desde Actions, después de revisar que las pruebas de `main` pasaron. Corre las migraciones de H24 (roles, permisos y el admin actual como Administrador) y de E11 (el plazo de certificación y los permisos de los reportes), y se reinicia el worker de la cola (H50). Quién: Scrum Master. 0.25 h. Frena a T119. (Propuesta de Claude Code por el acuerdo 5, por confirmar.)
- [ ] **T119** · Roles en producción. Con T118 desplegada, el usuario asigna el rol a cada usuario real y prueba con un usuario de cada rol que vea solo lo suyo. Lo que se encuentre se anota como tarea propia. Quién: Scrum Master. 0.5 h. Empieza con T139. (Viene del Sprint 6.)
- [ ] **T122** · Producción · Cron de las tareas programadas. El cPanel todavía no tiene el cron de `schedule:run`, así que `photos:purge-expired` (H43) no corre solo. Claude Code da la línea del cron, con el PHP de cPanel y la carpeta `current`; el usuario la agrega y comprueba que corre. Quién: Scrum Master con Claude Code. 0.25 h. (Viene del Sprint 6.)

### Pedidos del 2026-12-14, al planificar
Sumados por el usuario el 2026-12-14. Cada historia se arma con el usuario, de a una pregunta, antes de construir.

**Naves y anuncios de nave (H57, E8, y H58, E5)**
- [ ] **T134** · Armar y aprobar H57 · Gestionar naves y H58 · Gestionar anuncios de nave. Las dos historias ya están escritas en el backlog, con sus suposiciones por confirmar. Quedan por cerrar con el usuario:
  - qué datos lleva la nave (solo el nombre, o también código, IMO o naviera);
  - qué pasa al asignar con una nave desactivada;
  - si el anuncio lleva naviera, si la ETA lleva hora y si un anuncio se borra o se desactiva;
  - si el anuncio se crea solo al asignar, sin ETA, o si debe existir antes;
  - quién gestiona cada pantalla, con sus permisos de H24;
  - los nombres en inglés para el glosario: nave → `vessel` y anuncio de nave → `vessel_call`.

  La lista de anuncios y su modal van al lienzo, en la página «E5 · Certificación», y se aprueban antes de construir; las naves usan la plantilla «Lista con tabla», como H09 (por confirmar). Quién: Scrum Master con Claude Code. 1 h. Frena a T135 y T136.
- [ ] **T135** · H57 · Gestionar naves. Incluye:
  - la tabla `vessels` y su pantalla en «Maestros», con alta, edición, desactivación y reactivación;
  - el firstOrCreate de la nave al asignar (H17), dentro de su transacción;
  - el permiso de H24, con su migración;
  - `docs/database.md` y el glosario;
  - pruebas.

  Quién: el usuario con Claude Code. 1.5 h. Empieza con T134 cerrada. Frena a T136.
- [ ] **T136** · H58 · Gestionar anuncios de nave. Incluye:
  - la tabla `vessel_calls` y el enlace de la certificación a su anuncio;
  - la entrada «Anuncios» en el grupo «Certificación» del menú, con su lista y su modal;
  - el firstOrCreate del anuncio al asignar (H17), por nave y viaje;
  - la nave, el viaje y la ETA en el detalle de la certificación (H20);
  - el permiso de H24, con su migración;
  - `docs/database.md`;
  - pruebas.

  Quién: el usuario con Claude Code. 2 h. Empieza con T135 y el diseño aprobado. Frena a T138.

**Reporte de dispositivos por nave (H59, E11)**
- [ ] **T137** · Armar y aprobar H59 · Reporte de dispositivos por nave (plantilla GWF). Ya está escrita en el backlog, con sus suposiciones por confirmar. Quedan por cerrar con el usuario:
  - cómo se nombran las columnas de los dispositivos: por sección de SIGLA o con los nombres del archivo de la naviera (Damper1 Superior, Interior Centro…);
  - qué columnas del archivo se quitan porque SIGLA no las tiene (CST, horas de despacho, OBS 2, comentario);
  - si la asignación guarda desde ahora el embarcador y la fecha de retiro que trae SIGLA 1.0;
  - de dónde sale la semana y cómo se escribe cada observación;
  - si la plantilla es solo para Chiquita o para toda naviera, y el nombre del archivo;
  - si va la hoja Resumen.

  El filtro Nave, el botón «Exportar plantilla GWF» y una muestra de las hojas van al lienzo, en la página «E11 · Reportes y dashboard», y se aprueban antes de construir. Quién: Scrum Master con Claude Code. 1 h. Frena a T138.
- [ ] **T138** · H59 · Reporte de dispositivos por nave. Incluye:
  - el filtro Nave en Reportes → Certificaciones (H55);
  - la exportación con Laravel Excel, con una hoja por cada parte del archivo: CERTIFICACIÓN, CHECK POINT, ACONDICIONAMIENTO y, si se aprueba, Resumen;
  - lo que se apruebe en T137 sobre el embarcador y la fecha de retiro;
  - pruebas del desglose, con reemplazos y reinspección.

  Quién: el usuario con Claude Code. 3 h. Empieza con T136 en la misma rama o en `main`, y con T137 cerrada.

### Manual de SIGLA 2.0 (H52)
Entra a este sprint por decisión del usuario (2026-12-11 y 2026-12-14). Con H24 en `main`, puede ir por rol.

- [ ] **T120** · Armar y aprobar H52 · Manual de SIGLA 2.0. Cerrar con el usuario:
  - para quién es: uno solo o uno por rol;
  - en qué formato: un PDF, páginas de ayuda dentro de SIGLA o un documento aparte;
  - qué módulos y procesos cubre (lotes y kits, certificación, checkpoint, candados GPS, reportes, maestros y administración);
  - si lleva capturas de pantalla, de qué tamaño de pantalla, y con qué datos de ejemplo;
  - quién lo mantiene cuando cambie una pantalla.

  Si el formato es una pantalla dentro de SIGLA, su diseño va al lienzo. Quién: Scrum Master con Claude Code. 0.5 h. Frena a T121. (Viene del Sprint 6.)
- [ ] **T121** · H52 · Manual de SIGLA 2.0. Escribir lo aprobado en T120. Si cubre naves, anuncios y el reporte de H59, va después de T138, para no escribirlo dos veces. Quién: Claude Code. 4 h (por confirmar en T120: depende del formato y de las capturas). (Viene del Sprint 6.)

### Ajustes que vienen del Sprint 6
- [ ] **T123** · Tablas que crecen con el tiempo. Pasar a la rule (Desde y Hasta, con los últimos 30 días al abrir) las tablas que ya existen: Asignaciones, Checkpoints, Despachos de kits y a granel, Kits y Anuncios de ingreso de lotes. Si va, también la lista de anuncios de nave (H58). Primero el usuario decide en este Sprint Planning si se hace y cómo se ven los pendientes de más de 30 días (acuerdo 3 propuesto); Retirados queda sin corte. Si no se hace, se descarta. Quién: Claude Code. 2 h. (Viene del Sprint 6.)

## Total estimado
| Bloque | Tareas | Horas |
| --- | --- | --- |
| Producción | T139, T119, T122 | 1 h |
| Naves y anuncios de nave (H57 y H58) | T134, T135, T136 | 4.5 h |
| Reporte de dispositivos por nave (H59) | T137, T138 | 4 h |
| Manual de SIGLA 2.0 (H52) | T120, T121 | 4.5 h |
| Tablas con Desde y Hasta | T123 | 2 h |
| **Total** | | **16 h** |

Capacidad para tareas: unas 28 h, si se confirman las 30 h. El plan deja unas 12 h de margen para lo que salga de la Review del Sprint 6, de la prueba de los roles en producción y de los pedidos del sprint; lo decide el usuario. Si el plan se atrasa, lo primero que sale es T123, y después la escritura del manual (T121).

## Orden de trabajo
Lo que frena el trabajo son el despliegue (T139) y las decisiones de T134, T137, T120 y T123.

El lunes 14 se planifica, se despliega y se hacen los roles y el cron (T139, T119 y T122). Después van las naves y los anuncios (T134 a T136) y el reporte (T137 y T138). El manual (T120 y T121) va al final, para que cubra también lo nuevo. T123 se decide en la planificación.

| Orden | Tarea | Rama | Parte de | Espera |
| --- | --- | --- | --- | --- |
| 1 | T139 · Desplegar H24 y E11 | — | — | las pruebas de `main` |
| 2 | T119 · Roles en producción | — | — | T139 |
| 3 | T122 · Cron en el cPanel | — | — | nada |
| 4 | T134 · Aprobar H57 y H58 | `docs/T134-naves-anuncios` | `main` | nada |
| 5 | T135 · H57 · Gestionar naves | `feature/H57-naves` | `main` | T134 |
| 6 | T136 · H58 · Anuncios de nave | `feature/H58-anuncios-nave` | `feature/H57-naves` | T135 y diseño aprobado |
| 7 | T137 · Aprobar H59 | `docs/T137-reporte-gwf` | `main` | nada |
| 8 | T138 · H59 · Reporte de dispositivos por nave | `feature/H59-reporte-gwf` | `feature/H58-anuncios-nave` | T136 y T137 |
| 9 | T120 · Aprobar H52 | `docs/T120-manual` | `main` | nada |
| 10 | T121 · H52 · Manual | `docs/H52-manual` o `feature/H52-manual` | `main` | T120; T138 si cubre lo nuevo |
| 11 | T123 · Tablas con Desde y Hasta | `fix/T123-tablas-desde-hasta` | `main` | decisión del usuario |

T136 y T138 parten de la rama anterior para no esperar su merge; sus PR van a `main` en orden, o juntos en uno si el usuario lo prefiere, como E11.

- **Orden de merge:** este plan va en el mismo PR que el reporte del Sprint 6, porque su rama parte de `docs/sprint-6-cierre`.
- **Viernes:** Sprint Review y Retrospectiva; reporte en `docs/sprint-7-report.md`, con las horas estimadas y las reales de cada tarea.

## Impedimentos y dependencias
- **Naves, anuncios y reporte van en cadena.** H59 agrupa por el anuncio de H58, y el anuncio necesita la nave de H57. Si T134 se atrasa, se atrasa todo el bloque.
- **Las asignaciones de antes no tienen nave.** El reporte de H59 solo agrupa por nave las asignaciones que se hagan después de desplegar H57 y H58; las anteriores salen en «Sin nave».
- **La ETA no viene de SIGLA 1.0.** Un anuncio creado al asignar queda sin ETA hasta que alguien la completa en «Anuncios»; sin ETA, el reporte no puede calcular la semana (H59, suposición 4).
- **El archivo de la naviera usa nombres propios.** Sus columnas nombran las cintas por posición y SIGLA por sección (H11). Se cierra en T137, antes de construir.
- **Permisos.** Cada pantalla y acción nueva suma su permiso de H24 con su propia migración (Definition of Done, punto 1.3).
- **Acceso al servidor.** T139, T119 y T122 los hace el usuario; Claude Code no tiene acceso al cPanel.
- **El manual depende de pantallas estables:** si una pantalla cambia después, su parte del manual se actualiza.

## Incertidumbres
- Licencia de la plantilla de ThemeForest: revisar qué permite antes de usarla como referencia en producción. Arrastrada del Sprint 1.
- Al terminar la prueba con el cliente: correr `migrate:fresh` en producción y solo los seeders necesarios (T57, T76 y T78). Los roles y permisos tienen que quedar también después de un `migrate:fresh`, y antes del primer despacho debe haber candados Disponibles en cada sucursal (H44).
- El documento «Proceso de certificación de contenedores»: falta decidir la cantidad de fotos por ítem, las fotos extra al final de cada inspección, las cintas numeradas y los tipos de dispositivo que nombra y aún no existen (bolsa de seguridad, precinto GPS y precintos de vacío). El archivo de la plantilla GWF trae bolsas de seguridad y precintos de candado: se revisa en T137.

## Temas a resolver durante el sprint
- Aprobar este plan, la capacidad, el Sprint Goal y los acuerdos de la retrospectiva del Sprint 6.
- Decidir T123 (acuerdo 3 propuesto).
- Lo que H24 dejó como pendiente: el DNI y el brevete en los modales de edición, en la búsqueda de conductores y trabajadores y en el PDF de la certificación (criterio 11).
- Confirmar si el usuario probó H44 (T107 en `docs/sprint-5.md` dice que sí, sin confirmar).
- Registrar las horas reales de cada tarea, también el trabajo previo a la rama y el del colega (acuerdo 2 propuesto).
- Pendientes que no entran como tarea: si las dos correcciones que salieron al probar T93 se anotan aparte; el recorrido de una asignación terminada en el mapa (idea de H51); el módulo de solicitudes de SIGLA 2.0, para pasar el origen a `web` (T81); los filtros de naviera de las tablas de kits, anuncios de ingreso de lotes y certificaciones, que muestran solo el código, y las horas estimadas de T78 a T92, T94 y T95.
