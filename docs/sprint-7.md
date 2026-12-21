# Sprint 7 · SIGLA 2.0 (TOS)

**Estado:** aprobado por el Scrum Master el 2026-12-14 («procede con implementar el sprint 7 con lo expuesto»).
**Cerrado:** lunes 21 de diciembre de 2026 (el reporte del viernes 18 se pasó a ese día, por decisión del usuario). Reporte en `docs/sprint-7-report.md`.
**Fechas:** lunes 14 al viernes 18 de diciembre de 2026 (1 semana; la planificación es el lunes 14). Toda la semana es hábil (dicho por el usuario el 2026-12-14).
**Capacidad:** 30 horas en total, como en el Sprint 5 (confirmado por el usuario el 2026-12-14). Unas 2 horas se reservan para los eventos del sprint; quedan unas 28 para tareas.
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
- **Un catálogo de embarcadores y la fecha de retiro.** Al asignar, la certificación guarda el embarcador con una FK a su catálogo, y la fecha de retiro. Los dos vienen hoy de SIGLA 1.0 y en el futuro saldrán del módulo de despachos de contenedor de SIGLA 2.0. Se sumó al aprobar el plan, como H60.

Al aprobar el plan, el usuario aclaró que SIGLA 2.0 todavía no se usa en producción: ninguna asignación real queda sin nave, y solo las de la base local quedan sin nave, sin anuncio y sin embarcador.

## Sprint Goal
Propuesto por Claude Code y aprobado con el plan el 2026-12-14: que cada certificación quede enlazada a su nave y a su viaje, para entregarle a la naviera su reporte de dispositivos sin armarlo a mano; tener el manual de SIGLA 2.0, y dejar en producción los roles y las tareas programadas.

## Historias y trabajo del sprint
Orden propuesto por Claude Code y aprobado con el plan: primero lo de producción, que es corto y frena a T119; después lo que el usuario sumó al planificar, en el orden en que una historia necesita a la otra (naves, anuncios y reporte); al final el manual y las tablas con Desde y Hasta.
- **Producción:** desplegar H24 y E11 (T139), los roles de cada usuario (T119) y el cron (T122).
- **H57 · Gestionar naves**, **H60 · Gestionar embarcadores** y **H58 · Gestionar anuncios de nave:** aprobar sus diseños juntos (T134) y construirlas (T135, T140 y T136).
- **H59 · Reporte de dispositivos por nave (plantilla GWF)** y **H61 · Gestionar secciones de reporte naviera:** aprobar sus diseños (T137) y construirlas (T141 y T138). H61 la sumó el usuario el 2026-12-14, al revisar el diseño de H59.
- **H52 · Manual de SIGLA 2.0:** armarla y aprobarla (T120) y escribirla (T121).
- **Tablas con Desde y Hasta:** decidir si se hace y, si va, hacerla (T123).

## Acuerdos de la retrospectiva del Sprint 6
Propuestos en `docs/sprint-6-report.md` (sección 9.2). Aprobados con el plan el 2026-12-14; T123 sigue esperando la decisión del acuerdo 3.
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

- [x] **T139** · Producción · Desplegar H24 y E11. El usuario lanza el despliegue manual desde Actions, después de revisar que las pruebas de `main` pasaron. Corre las migraciones de H24 (roles, permisos y el admin actual como Administrador) y de E11 (el plazo de certificación y los permisos de los reportes), y se reinicia el worker de la cola (H50). Quién: Scrum Master. 0.25 h. Frena a T119. (Propuesta de Claude Code por el acuerdo 5, aprobada con el plan.) (Hecho por el usuario la semana del 2026-12-07, según dijo el 2026-12-14; se marca en el PR #178.)
- [x] **T119** · Roles en producción. Con T118 desplegada, el usuario asigna el rol a cada usuario real y prueba con un usuario de cada rol que vea solo lo suyo. Lo que se encuentre se anota como tarea propia. Quién: Scrum Master. 0.5 h. Empieza con T139. (Viene del Sprint 6.) (Hecho por el usuario la semana del 2026-12-07, según dijo el 2026-12-14; se marca en el PR #178.)
- [x] **T122** · Producción · Cron de las tareas programadas. El cPanel todavía no tiene el cron de `schedule:run`, así que `photos:purge-expired` (H43) no corre solo. Claude Code da la línea del cron, con el PHP de cPanel y la carpeta `current`; el usuario la agrega y comprueba que corre. Quién: Scrum Master con Claude Code. 0.25 h. (Viene del Sprint 6.) (Hecho el 2026-12-14, PR #178: el cron que había corría solo de 3:00 a 3:59 del servidor; el usuario lo cambió a cada minuto, con la salida en `shared/storage/logs/cron.log`.)

### Pedidos del 2026-12-14, al planificar
Sumados por el usuario el 2026-12-14. Cada historia se arma con el usuario, de a una pregunta, antes de construir.

**Naves, embarcadores y anuncios de nave (H57 y H60, E8, y H58, E5)**
- [x] **T134** · Armar y aprobar H57 · Gestionar naves, H60 · Gestionar embarcadores y H58 · Gestionar anuncios de nave. Las tres están escritas en el backlog; el usuario aceptó sus suposiciones el 2026-12-14, con los términos del glosario (`vessel`, `vessel_call` y `voyage`). Falta aprobar en el lienzo, como pide la rule «Diseño en el lienzo»:
  - la lista de naves y su modal, en «E8 · Maestros»;
  - la lista de embarcadores y su modal, en «E8 · Maestros»;
  - la lista de anuncios de nave y su modal, con el filtro por ETA, en «E5 · Certificación»;
  - el detalle de la certificación (H20) con la nave, el viaje, la ETA, el embarcador y la fecha de retiro.

  Quién: Scrum Master con Claude Code. 1 h. Frena a las pantallas de T135, T140 y T136; las tablas y el enlace al asignar se pueden construir antes. (Aprobado por el usuario el 2026-12-14, PR #174 y #175.)
- [x] **T135** · H57 · Gestionar naves. Incluye:
  - la tabla `vessels` y su pantalla en «Maestros», con alta, edición, desactivación y reactivación;
  - el firstOrCreate de la nave al asignar (H17), dentro de su transacción;
  - el permiso de H24, con su migración;
  - `docs/database.md` y el glosario;
  - pruebas.

  Quién: el usuario con Claude Code. 1.5 h. Empieza con T134 cerrada. Frena a T136. (Hecho el 2026-12-14, PR #175; suma el seeder de las naves de SIGLA 1.0, pedido por el usuario ese día.)
- [x] **T140** · H60 · Gestionar embarcadores. Incluye:
  - la tabla `shippers` y su pantalla en «Maestros» → «Terceros», con la consulta del RUC, como H21;
  - el firstOrCreate del embarcador al asignar (H17), por RUC, y la fecha de retiro en la certificación;
  - el embarcador y la fecha de retiro en el detalle de la certificación (H20);
  - el permiso de H24, con su migración;
  - `docs/database.md`;
  - pruebas.

  Quién: el colega del usuario, en paralelo (decisión del usuario del 2026-12-14, al aprobar los diseños; antes iba el usuario con Claude Code). El colega la hace desde cero, en su propia rama: la tabla `shippers`, sus permisos, la pantalla, el registro al asignar y la fecha de retiro. Lo que Claude Code había adelantado en `feature/E8-naves-anuncios` se quitó (decisión del usuario del 2026-12-14). Hasta que llegue, el archivo de H59 deja vacías las columnas «Embarcador» y «F. retiro». 1.5 h. Sumada por el usuario el 2026-12-14, al aprobar el plan. Empieza con T134 cerrada. Frena a T138. (Hecho el 2026-12-14, PR #179, de 15:00 a 17:00: 2 h, frente a 1.5 h estimadas.)
- [x] **T136** · H58 · Gestionar anuncios de nave. Incluye:
  - la tabla `vessel_calls` y el enlace de la certificación a su anuncio;
  - la entrada «Anuncios» en el grupo «Certificación» del menú, con su lista y su modal;
  - el firstOrCreate del anuncio al asignar (H17), por nave y viaje;
  - la nave, el viaje y la ETA en el detalle de la certificación (H20);
  - el permiso de H24, con su migración;
  - `docs/database.md`;
  - pruebas.

  Quién: el usuario con Claude Code. 2 h. Empieza con T135 y el diseño aprobado. Frena a T138. (Hecho el 2026-12-14, PR #175.)

**Reporte de dispositivos por nave (H59, E11) y secciones de reporte naviera (H61, E8)**
- [x] **T137** · Armar y aprobar H59 · Reporte de dispositivos por nave (plantilla GWF) y H61 · Gestionar secciones de reporte naviera. H59 ya está escrita en el backlog; el usuario aceptó sus suposiciones el 2026-12-14 (sin las columnas que SIGLA no tiene, la semana de la ETA, toda naviera, la hoja Resumen, el nombre del archivo y el filtro solo por nave). Las columnas de los dispositivos ya no salen de las secciones de SIGLA, sino de H61 (cambio del usuario del 2026-12-14). Al lienzo van:
  - en la página «E11 · Reportes y dashboard», el filtro Nave, el botón «Exportar plantilla GWF» y una muestra de las hojas con las columnas de H61;
  - en la página «E8 · Maestros», la lista de secciones de reporte naviera, su modal, su orden y el desplegable «Secciones» del menú.

  Se aprueban antes de construir. Quién: Scrum Master con Claude Code. 1 h. Frena a T141 y T138. (Aprobado por el usuario el 2026-12-14, PR #174 y #175.)
- [x] **T141** · H61 · Gestionar secciones de reporte naviera. Incluye:
  - la tabla `shipping_report_sections`, con las 19 secciones iniciales y sus permisos de H24;
  - la lista, el modal de crear y editar, el orden y la desactivación, como H11;
  - el desplegable «Secciones» del menú;
  - pruebas de las reglas y del orden.

  Quién: el usuario con Claude Code. 1.5 h. Sumada por el usuario el 2026-12-14, al revisar el diseño de H59. Empieza con T137 cerrada. Frena a T138. (Hecho el 2026-12-14, PR #175.)
- [x] **T138** · H59 · Reporte de dispositivos por nave. Incluye:
  - el filtro Nave en Reportes → Certificaciones (H55);
  - la exportación con Laravel Excel, con una hoja por cada parte del archivo: CERTIFICACIÓN, CHECK POINT, ACONDICIONAMIENTO y, si se aprueba, Resumen;
  - las columnas de los dispositivos con las secciones de H61, cada una con su dispositivo del kit, por serie de menor a mayor;
  - el embarcador y la fecha de retiro de H60;
  - pruebas del desglose, con reemplazos y reinspección.

  Quién: el usuario con Claude Code. 3 h. Empieza con T136, T140 y T141 en la misma rama o en `main`, y con T137 cerrada. (Hecho el 2026-12-14, PR #175, sin T140: «Embarcador» y «F. retiro» quedan vacías hasta que llegue H60.)

### Manual de SIGLA 2.0 (H52)
Entra a este sprint por decisión del usuario (2026-12-11 y 2026-12-14). Con H24 en `main`, puede ir por rol.

- [x] **T120** · Armar y aprobar H52 · Manual de SIGLA 2.0. Cerrar con el usuario:
  - para quién es: uno solo o uno por rol;
  - en qué formato: un PDF, páginas de ayuda dentro de SIGLA o un documento aparte;
  - qué módulos y procesos cubre (lotes y kits, certificación, checkpoint, candados GPS, reportes, maestros y administración);
  - si lleva capturas de pantalla, de qué tamaño de pantalla, y con qué datos de ejemplo;
  - quién lo mantiene cuando cambie una pantalla.

  Si el formato es una pantalla dentro de SIGLA, su diseño va al lienzo. Quién: Scrum Master con Claude Code. 0.5 h. Frena a T121. (Viene del Sprint 6.) (Hecho el 2026-12-16, PR #181: un solo PDF A4 para todos los roles, con la identidad de los manuales de Grupo Macromar; las decisiones quedaron en H52, en el backlog.)
- [x] **T121** · H52 · Manual de SIGLA 2.0. Escribir lo aprobado en T120. Si cubre naves, anuncios y el reporte de H59, va después de T138, para no escribirlo dos veces. Quién: Claude Code. 14 h (eran 4 h; el usuario lo subió a 8 h el 2026-12-16, en T120, por unas 40 capturas de escritorio y de teléfono, y a 14 h el mismo día por los manuales por rol: bodega, inspector certificado e inspector checkpoint). (Viene del Sprint 6.) (Hecho el 2026-12-17, PR #183: el manual general y los tres por rol, en `docs/manual/`; los cambios a H52 se proponen en el backlog.)

### Ajustes que vienen del Sprint 6
- [x] **T123** · Tablas que crecen con el tiempo. Pasar a la rule (Desde y Hasta, con los últimos 30 días al abrir) las tablas que ya existen: Asignaciones, Checkpoints, Despachos de kits y a granel, Kits y Anuncios de ingreso de lotes. Si va, también la lista de anuncios de nave (H58). Primero el usuario decide en este Sprint Planning si se hace y cómo se ven los pendientes de más de 30 días (acuerdo 3 propuesto); Retirados queda sin corte. Si no se hace, se descarta. Quién: Claude Code. 2 h. (Viene del Sprint 6.)
  Decidido por el usuario el 2026-12-14 («procede con T123», opción A y «confirmado»): se hace, y lo pendiente sale siempre, aunque sea anterior al «Desde», si cumple los demás filtros. Pendiente es, en Asignaciones, lo que no está cerrado ni anulado (o está en reinspección); en Checkpoints, lo que no está cerrado; en Kits, Armando, Armado y Despachado; en Ingreso de lotes, el que tiene algún dispositivo Inactivo. Los despachos no tienen pendientes. Desde y Hasta reemplazan los filtros de un día y de semana. Diseño: «T123 · Filtro Desde y Hasta en las tablas que crecen», página «Plantillas base» del lienzo, aprobado por el usuario el 2026-12-14. (Hecho el 2026-12-14, PR #176.)

### Pedido del 2026-12-17
- [x] **T142** · Descargar las fotos de una asignación en un zip. Pedida por el usuario el 2026-12-17. En la lista de Asignaciones (H20), un botón «Descargar fotos» en las acciones de cada fila, junto a «Ver», baja un zip del contenedor (`MSKU7654321-fotos.zip`) con tres carpetas: «1 Inspección interna», «2 Inspección externa» y «3 Checkpoint». Las fotos de la reinspección (H35) van dentro de «3 Checkpoint». Decisiones del usuario del 2026-12-17: un zip por asignación, no de varias a la vez, y la reinspección dentro de Checkpoint. Suposiciones por confirmar al aprobar el diseño:
  - el botón sale en cualquier estado y se desactiva si la asignación no tiene fotos;
  - las fotos vencidas (H43) no van; las de antes de un reemplazo (H38) van, marcadas «(antes del reemplazo)»;
  - cada archivo lleva el número y el nombre de su sección; en Checkpoint van también la foto del contenedor y las extra;
  - permiso propio de H24 (Definition of Done, punto 1.3), dado a los roles que hoy ven Asignaciones, y cada uno baja solo las asignaciones que ve;
  - si no se pueden leer las fotos, un aviso (toast) en la lista.

  Diseño: «T142 · Descargar las fotos de una asignación en un zip», escritorio y móvil, página «E5 · Certificación» del lienzo, para aprobar. Las fotos están en el S3 de SILO; hay que confirmar que el PHP de producción tiene la extensión `zip`. Quién: el usuario con Claude Code. 2 h, con la aprobación del diseño. (Hecho el 2026-12-17, PR #182: diseño aprobado ese día, con el botón en azul y, por la rule, las filas con cuatro o más acciones en el menú «Acciones».)

### Pedido del 2026-12-18
- [x] **T143** · Reporte de stock de dispositivos en PDF y Excel. Pedido por el usuario el 2026-12-18, con la referencia «Corte de inventario» de Bummock y el Excel de sellos de `documentation/REPORTES`. En la lista de Anuncios de ingreso de lotes (H37), un botón «Reporte de stock» junto a «Nuevo» con dos opciones: un PDF de existencias por naviera y tipo, con la firma del responsable, y un Excel con el aspecto de la plantilla GWF (H59), con las hojas «Resumen» y «Detalle». Decisiones del usuario del 2026-12-18:
  - entran los dispositivos Inactivos, Disponibles y En un kit; no entran los Usados, Despachados, Dañados ni Descartados;
  - el reporte es de la sucursal de la sesión. Como los dispositivos no tenían sucursal, el anuncio de ingreso guarda ahora la sucursal de la sesión y sus lotes y dispositivos la heredan; los anuncios que ya existían toman la sucursal de quien los registró (o la primera, si no tenía). La lista de anuncios muestra solo los de la sucursal de la sesión.

  Suposiciones confirmadas por el usuario el 2026-12-18: se agrupa por naviera y tipo; el detalle va en una sola tabla con filtro; la semana es la ISO (WK51); la firma lleva DNI; sin stock, los archivos salen con la línea «No hay dispositivos en stock en esta sucursal»; permiso propio de H24, dado a los roles que ven los anuncios. Diseño: «T143 · Reporte de stock», escritorio, móvil, PDF y muestra del Excel, página «E2 · Dispositivos de seguridad» del lienzo, aprobado por el usuario el 2026-12-18. Quién: el usuario con Claude Code. 3 h. (Hecho el 2026-12-18, PR #185: probado por el usuario ese día; la rule «Sucursal en los registros operativos» quedó en `.ai/rules/datos.md`.)
- [x] **T144** · Sucursal en los registros operativos. Pedido por el usuario el 2026-12-18, al decidir T143: todo registro debe guardar su `branch_id`. Agregar la sucursal de la sesión a las tablas operativas que no la tienen (kits, despachos de kits y a granel, certificaciones, checkpoints, reinspecciones, reportes de viaje GPS, anuncios de nave y las que salgan al revisarlas), con su migración, el alta de cada registro y el filtro de cada lista y reporte. Antes de construir, el usuario decide qué tablas entran, a qué sucursal van los registros que ya existen y si las pantallas cambian; si cambian, su diseño va al lienzo. Quién: el usuario con Claude Code. 8 h (estimadas con el usuario el 2026-12-18, con «Cambiar sucursal»). (Hecho el 2026-12-18, PR #186: probado por el usuario ese día.)
  Decisiones del usuario del 2026-12-18:
  - llevan `branch_id` las raíces (kits, despachos de kits y a granel, certificaciones, checkpoints, reinspecciones, reportes de viaje GPS, mantenimientos y movimientos GPS y anuncios de nave); lo demás la hereda de su raíz, como los lotes y dispositivos de su anuncio en T143;
  - los registros que ya existían toman la sucursal más cercana (la de su zona de patio, su certificación, su candado o su creador) y, si no hay, la primera;
  - las listas, los reportes (H55, H56 y GWF), el dashboard (sin su selector) y la búsqueda por serie muestran solo la sucursal de la sesión, y un registro de otra sucursal abierto por URL da 404; Candados GPS sigue con todas las sucursales;
  - el administrador cambia la sucursal de la sesión en «Cambiar sucursal», en el menú del perfil, entre «Perfil» y «Cerrar sesión», con la pantalla de referencia `branches-choose` (permiso propio, solo para el Administrador).

  Suposiciones confirmadas por el usuario el 2026-12-18: lo que crea el sistema sin sesión toma la sucursal de su certificación o su candado; el anuncio de nave es único por nave, viaje y sucursal; sin «Agregar sucursal»; al elegir, vuelve a Inicio con un aviso y solo cambia la sesión; al volver a entrar, cada uno vuelve a su sucursal; el menú del perfil muestra a todos la sucursal de la sesión. Diseño: «T144 · Cambiar sucursal» y «T144 · Menú del perfil», página E1 del lienzo, y el dashboard de H54 sin su selector, página E11, aprobados por el usuario el 2026-12-18 («sí, todo entra en este sprint, avancemos»).
- [x] **T145** · Dispositivos por sección según la hoja «SECCIONES INTERNAS-EXTERNAS BMK» (`documentation/SEEDERS`). Pedido por el usuario el 2026-12-18: equiparar sus secciones con el catálogo (H33) y darle a cada una los tipos de dispositivo de la columna D de sus hojas INTERNA y EXTERNA, con una migración para las bases que ya existen. Decisiones del usuario del 2026-12-18:
  - «Pared interna» y «Cintas de pared interna» siguen las dos; las 3 cintas van en «Cintas de pared interna»; «DIBUJOS MAPA» se omite; «PRECINTO VACÍO» es el sello plástico;
  - la migración aplica la hoja tal cual: quita lo que las secciones del catálogo llevaban y la hoja no dice;
  - la funda va en «Kit de precintos en piso», así que el reparto del kit ya no la deja fuera (cambia T76);
  - el checkpoint se ajusta: «Verificación de cintas de evaporadores» verifica los dos evaporadores y el ventilador; «Verificación de cinta de puerta» solo la cinta puerta full del kit en piso; «Verificación de sello cable» conserva su nombre y verifica el sello plástico de «Puerta cerrada y panorámica»;
  - cada paso de verificación elige, en el modal de Secciones, qué tipos de dispositivo verifica; sin marcar ninguno, todos.

  Fuera: las cantidades de fotos (columna C) y «GPS retorno». Diseño: «T145 · Tipos que verifica», escritorio y móvil, página E6 del lienzo, aprobado por el usuario el 2026-12-18. Quién: el usuario con Claude Code. 5 h. (Hecho el 2026-12-18, PR #187: el usuario rehízo su base con `migrate:fresh --seed` y pidió subirla ese día.)
- [x] **T146** · Consolidar las migraciones. Pedido por el usuario el 2026-12-18: había 107 migraciones y muchas cambiaban las mismas tablas. Cada tabla queda con una sola migración de creación, con su forma final; las que cambiaban tablas, pasaban datos de un formato viejo o daban permisos se quitan, y los datos iniciales (roles y permisos, catálogo de secciones y naves) se cargan en la migración de su tabla. Decisiones del usuario del 2026-12-18: se funde todo en las migraciones de creación, aunque cambien de nombre o de orden, porque la app todavía no está lanzada; producción y la base del colega se rehacen con `migrate:fresh --seed`. Fuera: cambiar columnas, tipos o reglas. Sin pantallas, sin diseño en el lienzo. Quién: el usuario con Claude Code. 4 h. (Hecho el 2026-12-18, PR #188: el usuario rehízo su base con `migrate:fresh --seed`, la probó ese día y la llevó a producción.)

## Total estimado
| Bloque | Tareas | Horas |
| --- | --- | --- |
| Producción | T139, T119, T122 | 1 h |
| Naves, embarcadores y anuncios de nave (H57, H60 y H58) | T134, T135, T140, T136 | 6 h |
| Reporte de dispositivos por nave y secciones de reporte naviera (H59 y H61) | T137, T141, T138 | 5.5 h |
| Manual de SIGLA 2.0 (H52) | T120, T121 | 14.5 h |
| Tablas con Desde y Hasta | T123 | 2 h |
| Descargar las fotos de una asignación (pedido del 2026-12-17) | T142 | 2 h |
| Reporte de stock de dispositivos (pedido del 2026-12-18) | T143 | 3 h |
| Sucursal en los registros operativos (pedido del 2026-12-18) | T144 | 8 h |
| Dispositivos por sección según la hoja BMK (pedido del 2026-12-18) | T145 | 5 h |
| Consolidar las migraciones (pedido del 2026-12-18) | T146 | 4 h |
| **Total** | | **51 h** |

Capacidad para tareas: unas 28 h, con las 30 h confirmadas. El plan ya no deja margen: pasa la capacidad en unas 3 h (eran 10.5 h de margen; T141 se sumó el 2026-12-14, T121 pasó de 4 h a 8 h y después a 14 h el 2026-12-16, y T142 se sumó el 2026-12-17) para lo que salga de la Review del Sprint 6, de la prueba de los roles en producción y de los pedidos del sprint; lo decide el usuario. Si el plan se atrasa, lo primero que sale es T123, y después la escritura del manual (T121). El 2026-12-18 el usuario sumó T143 (3 h) y T144 (8 h) a este sprint («todo entra en este sprint»): el plan pasa a 42 h sobre unas 28 h de capacidad, unas 14 h por encima. Ese mismo día sumó T145 (5 h) y T146 (4 h), como última tarea del sprint: 51 h, unas 23 h por encima.

## Orden de trabajo
Lo que frena el trabajo son el despliegue (T139) y las decisiones de T134, T137, T120 y T123.

El lunes 14 se planifica, se despliega y se hacen los roles y el cron (T139, T119 y T122). Después van las naves, los embarcadores y los anuncios (T134 a T136 y T140) y el reporte (T137 y T138). El manual (T120 y T121) va al final, para que cubra también lo nuevo. T123 se decide en la planificación.

| Orden | Tarea | Rama | Parte de | Espera |
| --- | --- | --- | --- | --- |
| 1 | T139 · Desplegar H24 y E11 | — | — | las pruebas de `main` |
| 2 | T119 · Roles en producción | — | — | T139 |
| 3 | T122 · Cron en el cPanel | — | — | nada |
| 4 | T134 · Aprobar H57, H60 y H58 | `docs/sprint-7-plan` | — | nada |
| 5 | T135 · H57 · Gestionar naves | `feature/E8-naves-anuncios` | `main` | T134 (las pantallas) |
| 6 | T140 · H60 · Gestionar embarcadores | `feature/E8-naves-anuncios` | — | T134 |
| 7 | T136 · H58 · Anuncios de nave | `feature/E8-naves-anuncios` | — | T135 y diseño aprobado |
| 8 | T137 · Aprobar H59 y H61 | `docs/sprint-7-plan` | — | nada |
| 9 | T141 · H61 · Secciones de reporte naviera | `feature/E8-naves-anuncios` | — | T137 |
| 10 | T138 · H59 · Reporte de dispositivos por nave | `feature/E8-naves-anuncios` | — | T136, T140, T141 y T137 |
| 11 | T120 · Aprobar H52 | `docs/T120-manual` | `main` | nada |
| 12 | T121 · H52 · Manual | `docs/H52-manual` o `feature/H52-manual` | `main` | T120; T138 si cubre lo nuevo |
| 13 | T123 · Tablas con Desde y Hasta | `fix/T123-tablas-desde-hasta` | `main` | decisión del usuario |
| 14 | T142 · Descargar las fotos de una asignación | `feature/T142-descargar-fotos` | `main` | diseño aprobado |
| 15 | T143 · Reporte de stock de dispositivos | `feature/T143-reporte-stock` | `main` | diseño aprobado |
| 16 | T144 · Sucursal en los registros operativos | `feature/T144-sucursal-registros` | `main` | T143 y diseño aprobado |
| 17 | T145 · Dispositivos por sección según la hoja BMK | `feature/T145-secciones-dispositivos` | `main` | T144 y diseño aprobado |
| 18 | T146 · Consolidar las migraciones | `refactor/T146-consolidar-migraciones` | `main` | T145 |

H57, H60, H58, H59 y H61 van en una sola rama y un solo PR, como E11 en el Sprint 6 (propuesta de Claude Code al empezar a construir, el 2026-12-14): tocan la misma asignación (H17) y el mismo reporte, y en ramas separadas chocarían. T134 y T137 se aprueban en el lienzo y quedan anotadas en la rama de este plan.

- **Orden de merge:** este plan va en el mismo PR que el reporte del Sprint 6, porque su rama parte de `docs/sprint-6-cierre`.
- **Viernes:** Sprint Review y Retrospectiva; reporte en `docs/sprint-7-report.md`, con las horas estimadas y las reales de cada tarea.

## Impedimentos y dependencias
- **Naves, anuncios y reporte van en cadena.** H59 agrupa por el anuncio de H58, y el anuncio necesita la nave de H57. Si T134 se atrasa, se atrasa todo el bloque.
- **Las asignaciones de antes no tienen nave.** Como SIGLA 2.0 todavía no se usa en producción, solo pasa en la base local: allí las asignaciones anteriores salen en «Sin nave».
- **La ETA no viene de SIGLA 1.0.** Un anuncio creado al asignar queda sin ETA hasta que alguien la completa en «Anuncios»; sin ETA, el reporte no puede calcular la semana (H59, suposición 4).
- **El archivo de la naviera usa nombres propios.** Sus columnas nombran las cintas por posición y SIGLA por sección (H11). El usuario aceptó el 2026-12-14 nombrarlas por sección de SIGLA; si la naviera pide sus nombres, cambia H11.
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
