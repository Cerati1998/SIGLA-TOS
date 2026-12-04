# Sprint 5 · SIGLA 2.0 (TOS)

**Estado:** aprobado por el Scrum Master el 2026-12-01.
**Cerrado:** viernes 4 de diciembre de 2026. Reporte en `docs/sprint-5-report.md`.
**Fechas:** martes 1 al viernes 4 de diciembre de 2026 (1 semana; la planificación fue el martes 1).
**Capacidad:** 30 horas en total (10 del Scrum Master, 10 del asistente desarrollador y 10 del colega que construyó E6), por decisión del usuario del 2026-12-01 (acuerdo 1 propuesto en `docs/sprint-4-report.md`). Unas 2 horas se reservan para los eventos del sprint; quedan unas 28 para tareas.
**Unidad de estimación:** horas.
**Repositorio:** https://github.com/Cerati1998/SIGLA-TOS.git
**Lienzo de Claude Design:** https://claude.ai/artifact/3zgDe8hgTDesp32V3Shhca
**Sprint anterior:** `docs/sprint-4.md` y su reporte `docs/sprint-4-report.md`.

## Dónde quedamos
Al cierre del Sprint 4 están en `main` 40 historias. E6 quedó cerrada y, con ella, todas las épicas del Product Goal salvo H24 (roles y permisos). E10 (candados GPS) quedó abierta: tiene el catálogo de modelos (H39), el inventario (H40) y la conectividad (H42), pero el resto de lo conversado en la daily del 2026-11-27 todavía no tiene historias.

El 2026-12-01 el usuario armó el sprint con lo que quedó pendiente en `docs/sprint-4-report.md` (sección 10) y dos pedidos nuevos:
- **El inicio de sesión en el celular.** Hoy se ve estrecho y ajustado; debe ocupar más ancho de la pantalla.
- **Las fotos en el S3 de SILO.** Las fotos dejan el disco local y pasan a un almacenamiento compatible con S3 que el usuario gestiona en SILO: las de la certificación, el checkpoint, la evidencia de los dispositivos (descartes y reemplazos), las de los dispositivos GPS y las de los módulos que vengan.

H24 no entra en este sprint, aunque el backlog la dejaba para el Sprint 5 (decisión del usuario del 2026-12-01).

## Sprint Goal
Guardar las fotos de la app en el S3 de SILO, con su plazo de retención; dejar cómodo el inicio de sesión en el celular, y dejar armadas y aprobadas las historias de E10 que faltan para construirlas.

## Historias y trabajo del sprint
- **Inicio de sesión en el celular** (plantilla de acceso, H01) (T98).
- **Fotos en el S3 de SILO** (T99).
- **Retención de fotos:** una historia nueva, H43, que armar, aprobar y construir (T100 y T101).
- **Historias de E10:** armar y aprobar las de la daily del 2026-11-27, sin construirlas (T102).
- **Despachar el kit con su candado** (H44), sumada el 2026-12-02 (T107).
- **Instalar y retirar el candado** (H45), **su mantenimiento** (H47) y **su retorno** (H46), sumadas el 2026-12-02 (T108, T109 y T110).
- **Reasignar un candado** (H48), sumada el 2026-12-03 (T112).
- **Consultar los candados, sus movimientos y sus hitos** (H49), sumada el 2026-12-03 (T113).
- **Reporte GPS del candado en la certificación** (H50), sumada el 2026-12-03 (T114).
- **Ver en el mapa el candado de una asignación** (H51), sumada el 2026-12-04 como urgente (T116).
- **Revisiones pendientes a 390 px** del Sprint 4 (T103).

## Acuerdos de la retrospectiva del Sprint 4
Propuestos en `docs/sprint-4-report.md` (sección 9.2). Confirmados por el usuario el 2026-12-01.
1. **Capacidad con todo el equipo.** Sumar las horas del colega a la capacidad, y seguir bajando las estimaciones de Claude Code, sobre todo en las correcciones. (Confirmada la capacidad el 2026-12-01.)
2. **Número de tarea en `main` primero.** Antes de crear la rama de una tarea nueva, se suma la tarea al sprint en `main`, para que dos personas no tomen el mismo número.
3. **La marca en el mismo PR.** Después de abrir el PR, Claude Code suma la marca con su número en la misma rama, y el merge se hace después. Así no hace falta un PR solo para la marca.
4. **Épicas nuevas, no el último día.** Lo que llegue el último día pasa al siguiente sprint; si el Scrum Master lo marca urgente, entra solo si cabe en una historia chica, y una épica nueva se planifica en el sprint siguiente.
5. **Lo que sale al probar.** Una corrección que aparece en la prueba y no es un criterio de la historia se anota como tarea propia antes de construirla.

## Tareas
Marca de avance: `[ ]` pendiente, `[x]` terminada. Las tareas siguen desde T98. Las horas son una propuesta de Claude Code, más bajas que en el Sprint 4 por el acuerdo 1.

### Pedidos nuevos del 2026-12-01
- [x] **T98** · Plantilla de acceso y H01 · Inicio de sesión en el celular. A 390 px, la tarjeta del inicio de sesión ocupa casi todo el ancho de la pantalla, con el margen lateral de 16 px de la identidad visual, en vez de verse estrecha y ajustada. Aplica a todas las pantallas de la plantilla de acceso (iniciar sesión, olvidé mi contraseña, restablecer, confirmar la contraseña y la verificación en dos pasos), porque comparten el layout. Incluye corregir primero la versión móvil de la plantilla «Acceso» y el diseño de H01 en el lienzo, que el usuario aprueba antes de construir, y revisarlo en el navegador a 390 px y en escritorio (acuerdo 5 del Sprint 3). Además, por pedido del usuario del 2026-12-01: en escritorio, desde 1024 px, detrás de la tarjeta rota un carrusel de 5 fotos del patio de Grupo Macromar, a pantalla completa y bajo una capa del azul de la marca, con la tarjeta al medio; en el celular no se descarga ninguna foto. Incluye limpiar las fotos (algunos logos de Seatrade y, en la primera, CMA CGM y Hapag-Lloyd) y aprobar su diseño en el lienzo. Quién: Claude Code. 2.75 h (subida desde 0.75 h por el usuario el 2026-12-01, al sumar el carrusel de escritorio: 0.75 h del celular y 2 h del carrusel). (Hecho el 2026-12-01 con Claude Code, PR #147. Unas 3 h reales: unas 0.75 h del celular, hasta su commit a las 11:01, y unas 2.25 h del carrusel, desde la primera foto hasta subir la rama a las 16:24, con pausas. El usuario probó el celular y el escritorio. Se revisó en Chrome a 390, 1280 y 1920 px: a 390 px los campos miden 318 × 48 y no se descarga ninguna foto; en escritorio la tarjeta queda al medio y las fotos cambian cada 8 s. Pasan las 44 pruebas de acceso.)
- [x] **T99** · Fotos en el S3 de SILO. Todas las fotos que guarda `PhotoStorage` (certificación, checkpoint con su contenedor, anulación, descarte y reemplazo de dispositivos, y dispositivos GPS), con sus miniaturas, se guardan en un disco S3 propio, apuntado al almacenamiento de SILO, y se leen desde ahí: el visor, la descarga y el PDF de la certificación. Las fotos siguen privadas: se ven solo con sesión, a través de SIGLA, como hoy. El disco se configura solo por `.env` (endpoint de SILO, bucket, región, llaves y estilo de ruta), con el bloque que pega el usuario; nada de llaves en el código. Instala `league/flysystem-aws-s3-v3`, aprobado por el usuario el 2026-12-01. Se parte de cero: las fotos que ya están en el disco local no se mueven (decisión del usuario del 2026-12-01). Toda foto de un módulo nuevo va al mismo disco. No cambia la pantalla, así que no tiene diseño en el lienzo. Incluye anotar la decisión en «Decisiones de producto y técnicas» del backlog y probarlo con el S3 real de SILO. Quién: Claude Code. 2 h. Decisiones del usuario del 2026-12-01: el logo de la empresa y las fotos de perfil siguen en el disco `public`, porque no son fotos de la operación, y las fotos no se sirven con un enlace temporal de SILO, sino a través de SIGLA. (Hecho el 2026-12-01 con Claude Code, PR #140; la marca del PR va en el de T106, porque el #140 se fusionó antes de anotarla. Unas 0.35 h reales: del primer commit, a las 09:50, a la prueba con SILO, a las 10:10. Se probó en local contra el bucket de pruebas de SILO: guardar, ver, borrar y leer para el PDF. El primer endpoint, `https://publiperu.com`, era la web y no la API S3; el bueno es `https://s3-bucket.publiperu.com`. Guardar una foto con su miniatura tarda unos 5 s desde local, y leerla para el PDF, unos 0.2 s. La prueba en pantalla y la de la subida en producción pasan a T105, por decisión del usuario del 2026-12-01. Al construir, el disco `s3` reporta sus fallas al log.)

### Pendientes del Sprint 4 (`docs/sprint-4-report.md`, sección 10)
- [x] **T100** · Armar y aprobar H43 · Retención de fotos. Sale de la daily del 2026-11-27: cuánto se guardan las fotos de la app y una tarea programada que borre las más antiguas.
  - Decisión del usuario del 2026-12-01: el plazo es un dato de la empresa, «Retención de fotos (días)», y si se deja vacío vale 2 años (730 días). Así, el borrado lo hace SIGLA, no una regla de vencimiento del S3 de SILO.
  - Quedan por cerrar las suposiciones de H43 en el backlog:
    - qué fotos entran;
    - desde qué fecha se cuenta;
    - los límites del dato;
    - qué queda en el registro;
    - qué se ve en lugar de la foto, en la pantalla y en el PDF;
    - cada cuánto corre la tarea.
  - Quién: Scrum Master con Claude Code. 0.5 h. Frena a T101.
  - (Hecho el 2026-12-01, PR #144; la marca del PR va en el de T101, porque el #144 se fusionó antes de anotarla. El usuario cerró las seis suposiciones y aprobó H43 ese día. La tarea de borrado es el comando `photos:purge-expired`, que corre cada día a las 3:00 a. m. y también a mano.)
- [x] **T101** · H43 · Retención de fotos. Construir lo aprobado en T100:
  - el dato «Retención de fotos (días)» en la empresa, con su migración y su campo en la pantalla de la empresa (H27);
  - la tarea programada diaria que borra del S3 de SILO, con `PhotoStorage`, las fotos de evidencia vencidas, con sus miniaturas;
  - lo que se ve en lugar de una foto borrada, en la pantalla y en el PDF.
  El campo nuevo y el recuadro de la foto borrada van al lienzo y se aprueban antes de construir. Quién: Claude Code. 2.5 h (subida desde 1.5 h por el usuario el 2026-12-01, al aprobar H43: el campo, el comando, el recuadro «Foto vencida» en cinco pantallas y en el PDF, y su diseño). Empieza cuando T100 esté cerrada. Parte de `main`, porque T99 ya está ahí (PR #140).
  (Hecho el 2026-12-01 con Claude Code, PR #145. La marca del PR va en un PR aparte, porque el #145 se fusionó antes de anotarla.
  - Diseño: «H27 y H43 · Empresa» (escritorio y móvil) y «H43 · Estados del campo y «Foto vencida»», en la página E1 del lienzo, aprobados por el usuario el 2026-12-01.
  - Corrección del usuario al aprobar: el mínimo es de 360 días, con Alpine en el navegador y Livewire en el servidor.
  - Tiempo: la construcción, de la migración (15:48) al último commit (16:06, hora de Lima), tomó unas 0.3 h. El diseño en el lienzo no quedó medido.
  - Pruebas: pasan las 658 de la suite (10 se saltan desde antes), con Pint y Larastan.
  - Producción: el cPanel todavía no tiene el cron de `schedule:run`. Sin él, `photos:purge-expired` no corre solo (dicho por el usuario el 2026-12-01).)
- [x] **T102** · Armar y aprobar las historias de E10 que salieron de la daily del 2026-11-27, sin construirlas: el despacho del candado desde bodega, vinculado a un kit, y el candado como dato del despacho; reasignar un candado desde bodega si falla la inspección; el aviso en la certificación para instalar el candado y en el checkpoint para retirarlo, con su bitácora desde la instalación hasta el retiro, y la consulta con los hitos (certificación, instalación, checkpoint, reinspección, reasignación y retiro) y su detalle. Cada historia queda en el backlog con sus criterios y sus suposiciones cerradas. Quién: Scrum Master con Claude Code. 2 h.
  (Hecho el 2026-12-02 con Claude Code, PR #148. Quedaron seis historias, H44 a H49, con sus suposiciones cerradas y aprobadas por el usuario ese día. A las de la daily se suman el retorno a bodega y el mantenimiento, pedidos por el usuario el 2026-12-01, y sus diseños en la página E10 del lienzo, pedidos el 2026-12-02. El tiempo real no quedó medido.)
- [x] **T103** · Revisiones a 390 px pendientes del Sprint 4: las pantallas de H39 (T90) y H40 (T92), y la foto del contenedor del checkpoint (H34, T70) con un contenedor real. Lo que se encuentre se anota como tarea propia (acuerdo 5). Quién: Scrum Master. 0.5 h.
  (Hecho el 2026-12-03, PR #156. El usuario la revisó en producción y la dio por cerrada ese día. El tiempo real no quedó medido.)

### Corrección encontrada el 2026-12-01
Encontrada al intentar el merge del PR #139 (plan del sprint): la verificación de GitHub falló al migrar desde cero. Agregada al sprint el 2026-12-01 por el acuerdo 5. Las horas son una propuesta de Claude Code.
- [x] **T104** · H33 y T93 · El sistema vuelve a levantar desde cero. La migración que carga el catálogo de secciones (2026-11-24) corre `CertificationSectionCatalogSeeder`, que desde T93 marca `skips_reinspection`, una columna que recién crea la migración del 2026-11-27; en una base nueva, como la de la verificación de GitHub, fallaba con «Unknown column 'skips_reinspection'». El seeder marca la columna solo si ya existe: en una base nueva la marca la migración del 2026-11-27, que ya marca «Verificación de cinta de puerta» por su nombre. Producción no cambia, porque esa migración ya corrió. No cambia la pantalla. Quién: Claude Code. 0.25 h. (Hecho el 2026-12-01 con Claude Code, PR #139, en la rama del plan, porque sin ella el PR no pasa la verificación. Unas 0.2 h reales. Se probó con `migrate` desde cero en una base aparte: corren las 79 migraciones, quedan las 45 secciones y solo la cinta de puerta lleva la marca. El error venía de `main` desde T93, PR #132.)

### Pedido del 2026-12-01, al probar T99
Pedido por el usuario el 2026-12-01, al ver cuánto tarda en guardarse una foto en SILO. Las horas son una propuesta de Claude Code.
- [x] **T105** · Fotos en el S3 de SILO · Subida más rápida. Con T99, guardar una foto tarda unos 5 s desde local: la foto y su miniatura (unos 700 KB) suben una tras otra de SIGLA a SILO, y antes, con el disco local, era casi inmediato. Primero se prueba en producción, con T99 desplegada y desde el celular: tomar, ver y borrar fotos en la inspección, el checkpoint, el descarte y los dispositivos GPS, y el PDF, midiendo cuánto tarda la subida. Con esa medida, el usuario elige la mejora y se construye: subir la foto y su miniatura a la vez, guardarlas primero en el disco local y pasarlas a SILO con una tarea en cola (el worker con Supervisor ya existe en producción) o subirlas directo del navegador a SILO con un enlace firmado. La pantalla no debería cambiar; si cambia, su diseño va al lienzo antes de construir. Quién: Claude Code. 1.5 h. Empieza con T99 en producción. (Hecho el 2026-12-01: el usuario probó en producción, con T99 y T106 desplegadas, la subida y la gestión de fotos, y todo anduvo bien, así que no hizo falta construir ninguna de las mejoras. Sin horas de Claude Code: la prueba la hizo el usuario. La medida de la subida en producción no quedó anotada.)

### Corrección encontrada el 2026-12-01, al desplegar T99
Encontrada al desplegar el PR #140 (T99) y agregada al sprint por el acuerdo 5. Las horas son una propuesta de Claude Code.
- [x] **T106** · Despliegue · El SDK de AWS solo con S3. El deploy de T99 falló en «Upload files»: rsync se quedó sin memoria en el servidor («out of memory in flist_expand»), porque `aws/aws-sdk-php` trae los modelos de todos los servicios de AWS (3669 archivos, 71 MB). Producción siguió con la release anterior, sin T99. `composer.json` corre el script oficial de AWS `removeUnusedServices` antes de armar el autoload y deja solo S3, más los servicios que el script nunca borra (Kms, SSO, SSOOIDC, Sts y Signin): 451 archivos, 5.2 MB. No cambia la pantalla. Quién: Claude Code. 0.25 h. (Hecho el 2026-12-01 con Claude Code, PR #141; la marca del PR va en el de T105, porque el #141 se fusionó antes de anotarla. Se probó reinstalando el SDK desde cero, como el deploy, y contra el S3 de SILO: guardar, leer y borrar.)

### Historia de E10 sumada el 2026-12-02
Sumada por el usuario el 2026-12-02, al cerrar T102, con las horas propuestas por Claude Code. H45 a H49 no entraban por ahora; H45, H47 y H46 se sumaron después ese mismo día.
- [x] **T107** · H44 · Despachar el kit con su candado. Construir los criterios de H44: los estados y los movimientos de los dispositivos GPS, con su migración; el candado obligatorio por cada kit en «Despacho masivo de kits» (H15), con su selector que busca en el servidor; el candado en el detalle y el PDF del despacho, en la asignación (H17) y en el detalle de la certificación (H20), en solo lectura; y el límite para desactivar un dispositivo y cambiar su sucursal (H40). Diseño: «H44 · …», página E10 del lienzo, aprobado por el usuario el 2026-12-02. Quién: Claude Code. 3 h. Parte de `main`, con T102 fusionada (PR #148).
  (Hecho el 2026-12-02 con Claude Code, PR #150.
  - Tiempo: de la rama (15:48) al último commit de la construcción (16:14, hora de Lima), unas 0.45 h; las correcciones de documentación y la prueba del usuario van aparte.
  - Pruebas: pasan 662 de la suite (10 se saltan desde antes), con Pint y Larastan. El usuario probó y dio su visto bueno ese día.
  - Corregido por el usuario al empezar: sin página de detalle del despacho, el candado se ve en el PDF y en la página del kit.
  - Despliegue: sin H45, H47 y H46, un candado Despachado no vuelve a Disponible y el despacho de kits se bloquea cuando se acaban. Se recomienda no desplegarla sola.)

### Historias de E10 sumadas el 2026-12-02, al cerrar T107
Sumadas por el usuario el 2026-12-02, con las horas propuestas por Claude Code, para que el candado complete su ciclo y `main` se pueda desplegar. H48 y H49 no entran en este sprint por ahora. Diseños: página E10 del lienzo, aprobados por el usuario el 2026-12-02. Quién: Claude Code.
- [x] **T108** · H45 · Instalar y retirar el candado. Construir los criterios de H45: los estados Instalado y Retirado con sus movimientos; el botón opcional «Candado instalado» en el detalle de la certificación y la instalación asumida al cerrarla; el aviso y el botón opcional «Candado retirado» en el checkpoint, también en la segunda vuelta, y el retiro asumido al cerrarlo; y lo que pasa con el candado al anular la asignación. 1.5 h.
  (Hecho el 2026-12-02 con Claude Code, PR #153.
  - Tiempo: de la rama (16:40) al último commit de la construcción (16:49, hora de Lima), unas 0.15 h. El diseño de la tarjeta 10, la prueba y los datos de ejemplo van aparte.
  - Pruebas: antes de traer T111 pasaban 678 de la suite (10 se saltan desde antes), con Pint y Larastan; con T111 dentro pasan las 217 relacionadas. El usuario dio su visto bueno ese día.
  - Sumado por el usuario: el ID de 24HM en cada asignación y el candado que sigue en el detalle después del retiro.)
- [x] **T109** · H47 · Mantenimiento de un candado. Construir los criterios de H47: el estado En mantenimiento, la salida con su fecha, motivo, retorno previsto y proveedor, el retorno con su fecha real y la marca «Atrasado». 1 h. Empieza con T108 en `main`.
  (Hecho el 2026-12-02 con Claude Code, PR #154.
  - Tiempo: de la rama (18:27) al último commit (18:47, hora de Lima), unas 0.35 h, con la revisión en el navegador y los documentos.
  - Pruebas: pasan 702 de la suite completa (10 se saltan desde antes), con Pint y Larastan. El usuario dio su visto bueno ese día.
  - Precisiones en H47 del backlog: «Atrasado» y la fecha prevista en la columna Estado hasta H49, «+ Agregar» en el proveedor y el menú desplegable de acciones (H49, criterio 2b).)
- [x] **T110** · H46 · Confirmar el retorno de un candado. Construir los criterios de H46: la vista Retirados, la confirmación del retorno a Disponible o En mantenimiento y el retiro manual. 1 h. Empieza con T109 en `main`.
  (Hecho el 2026-12-03 con Claude Code, PR #155.
  - Tiempo: de la rama (09:31) al último commit (09:49, hora de Lima), unas 0.3 h, con la revisión en el navegador y los documentos.
  - Pruebas: pasan 725 de la suite completa (10 se saltan desde antes), con Pint y Larastan. El usuario dio su visto bueno ese día.
  - Precisiones en H46 del backlog: las pestañas Inventario y Retirados ya van (H49 suma Movimientos), un solo movimiento por retorno y cuándo se puede retirar a mano.)

### Pedido del 2026-12-02, sección del catálogo
Pedido por el usuario el 2026-12-02, al ver que en producción ya no estaba la sección «Candado satelital y sello», tal vez después de levantar la base desde cero. Las horas son una propuesta de Claude Code, aprobada por el usuario.
- [x] **T111** · H33 · La sección «Candado satelital y sello» en el catálogo. Es una sección de checkpoint de fotos, sin dispositivos, que se creó a mano el 2026-11-26 y no estaba en `CertificationSectionCatalogSeeder`, así que se pierde cada vez que la base se levanta desde cero. Va en el catálogo después de «Verificación de sello cable» y antes de «Cintas de puerta y checkpoint». Una migración nueva la crea en producción, en ese mismo lugar, solo si no existe; donde ya está, no hace nada. No cambia la pantalla. Quién: Claude Code. 0.5 h. (Hecho el 2026-12-02 con Claude Code, PR #152. Se anotó primero como T107, pero ese número ya lo tenía H44 en `main` (PR #149), así que pasó a T111 al resolver el conflicto; la rama y sus primeros commits conservan «T107». Unas 0.25 h reales. Se probó en una base aparte: desde cero, la sección sale en el lugar 11 de 13 del checkpoint; con el catálogo cargado y sin la sección, como producción, la migración la crea en ese mismo lugar. En la base local, que ya la tenía, la migración no cambió nada. Pasan las 650 pruebas de la suite (10 se saltan desde antes), con Pint y Larastan. La sección vuelve sin dispositivos: si llevaba alguno, se asigna otra vez desde la pantalla.)

### Historia de E10 sumada el 2026-12-03
Sumada por el usuario el 2026-12-03, al cerrar T110, con las horas propuestas por Claude Code. H49 no entra por ahora. Diseño: tarjetas «H48 · …» de la página E10 del lienzo, aprobadas por el usuario el 2026-12-02. Quién: Claude Code.
- [x] **T112** · H48 · Reasignar un candado. Construir los criterios de H48: la acción «Reasignar» de los candados Despachados e Instalados, con el que entra, el motivo y la confirmación; el estado del nuevo según la certificación, y el que sale en Retirados con el origen «Reasignación». 1 h. Empieza con T110 en `main`.
  (Hecho el 2026-12-03 con Claude Code, PR #157.
  - Tiempo: de la rama (11:20) al último commit (11:28, hora de Lima), unas 0.15 h, con la revisión en el navegador y los documentos.
  - Pruebas: pasan 745 de la suite completa (10 se saltan desde antes), con Pint y Larastan. El usuario dio su visto bueno ese día.
  - Precisiones en H48 del backlog: el PDF del despacho conserva el candado que se entregó y cómo queda el nuevo según la certificación.)

### Historia de E10 sumada el 2026-12-03, al cerrar T112
Sumada por el usuario el 2026-12-03, con las horas propuestas por Claude Code. Con ella se completan las historias de E10. Diseño: tarjetas «H49 · …» de la página E10 del lienzo, aprobadas por el usuario el 2026-12-02. Quién: Claude Code.
- [x] **T113** · H49 · Consultar los candados, sus movimientos y sus hitos. Construir los criterios de H49: los contadores y «Dónde está» en Inventario, la vista Movimientos y la ficha de solo consulta con el recorrido del candado. 2 h. Empieza con T112 en `main`.
  (Hecho el 2026-12-03 con Claude Code, PR #158.
  - Tiempo: de la rama (12:10) al último commit (12:47, hora de Lima), unas 0.6 h, con la revisión en el navegador, los documentos, el cambio de los filtros de fecha y la rule.
  - Pruebas: pasan 773 de la suite completa (10 se saltan desde antes), con Pint y Larastan. El usuario dio su visto bueno ese día.
  - Pedido por el usuario al probar: Movimientos se filtra por Desde y Hasta y abre con los últimos 30 días. Queda como rule para las tablas que crecen con el tiempo; las que ya existen no se cambiaron.)

### Historia de E10 sumada el 2026-12-03, al cerrar T113
Sumada por el usuario el 2026-12-03, con las horas propuestas por Claude Code. Su diseño va al lienzo y se aprueba antes de construir. Quién: Claude Code.
- [x] **T114** · H50 · Reporte GPS del candado en la certificación. Cerrar los "por confirmar" de H50 y aprobar su diseño; construir la consulta del histórico a 24HM, el modelo y la migración, la consulta en segundo plano al retirar el candado, la sección del PDF y el estado con el botón en el detalle. 4 h. Empieza con T113 en `main`.
  (Hecho el 2026-12-03 con Claude Code, PR #159.
  - Tiempo: de la rama (15:02) al último commit de la construcción (15:47, hora de Lima), unas 0.75 h, con el diseño en el lienzo, la revisión en el navegador y los documentos. La evaluación de 24HM fue antes de la rama, y la prueba del usuario, después.
  - Pruebas: pasan 801 de la suite completa (10 se saltan desde antes), con Pint y Larastan. Con 24HM real, un viaje simulado de HBR187 trajo 413 posiciones y 6 eventos. El usuario dio su visto bueno ese día.
  - Al probar, el usuario instaló HBR187 42 minutos y salió «Sin datos»: el candado quieto reporta cada 62 minutos y no reportó en ese período, como comprobó en SoapUI. Decidió dejar el período de la instalación al retiro, sin puntos de antes ni de después, y sin repetir la consulta sola.)

### Pedido del 2026-12-03, marcas al instante
Pedido por el usuario el 2026-12-03, al notar que las marcas de las series tardan en verse en el checkpoint. Las horas son una propuesta de Claude Code.
- [x] **T115** · H34 · Las marcas de verificación del checkpoint se ven al instante. Al tocar «Correcta» o «Incorrecta», el botón y el recuadro de la serie cambian de color hasta que el servidor guarda la marca y vuelve a pintar todo el checkpoint, y mientras tanto todos los botones de marcar quedan desactivados. Alpine muestra la marca al tocarla, con el contador, la etiqueta «Completo» o «Falta marcar» y el aviso de series incorrectas; el guardado sigue en el servidor, en segundo plano, y si el servidor no la guarda (checkpoint cerrado o en reinspección, o sin conexión) la marca vuelve a como estaba. Los botones ya no se bloquean mientras se guarda. La pantalla se ve igual. Solo las marcas de verificación: las demás acciones que llaman al servidor lo necesitan (decisión del usuario del 2026-12-03). Quién: Claude Code. 0.5 h.
  (Hecho el 2026-12-03 con Claude Code, PR #160.
  - Tiempo: de la rama (17:09) al commit de la construcción (17:15, hora de Lima), unas 0.1 h; con las pruebas y la preparación del checkpoint de prueba, unas 0.5 h.
  - Pruebas: pasan las 29 de checkpoint y reinspección, que ahora comprueban lo que responde la marca, con Pint y Larastan. En la suite completa pasan 799 de 811: fallan 2 de `GpsTripReportTest` (H50) porque al `vendor` local le falta `league/flysystem-aws-s3-v3`, que sí está en el `composer.lock`; se arregla con `composer install` y no tiene que ver con este cambio.
  - El usuario la probó en el teléfono con un checkpoint de prueba en su base local (TGHU1150005) y dio su visto bueno ese día.)

### Historia de E10 sumada el 2026-12-04, urgente
Pedida por el usuario el 2026-12-04, último día del sprint, y marcada urgente por el Scrum Master (acuerdo 4). Las horas son una propuesta de Claude Code. Su diseño va al lienzo y se aprueba antes de construir. Quién: Claude Code.
- [x] **T116** · H51 · Ver en el mapa el candado de una asignación. Construir los criterios de H51: el botón «Ver en mapa» en el detalle de la asignación (H20), solo con el candado en uso; el mapa de Leaflet con OpenStreetMap y la posición que el servidor pide a 24HM cada 60 segundos; los avisos sin señal, sin posición y con error, y la clase reutilizable `resources/js/map-view.js`. Instala `leaflet`, aprobado por el usuario el 2026-12-04. 2 h. Parte de `main`, con T115 fusionada (PR #160).
  (Hecho el 2026-12-04 con Claude Code, PR #161.
  - Tiempo: de la rama (15:07) al último commit de la construcción (15:47, hora de Lima), unas 0.7 h, con el diseño en el lienzo, la revisión en el navegador, el ajuste del modal en pantallas xl y los documentos.
  - Pruebas: pasan 809 de la suite completa (10 se saltan desde antes), con Pint y Larastan; las 8 de H51 cubren el botón, la consulta cada minuto, la falla de 24HM, «Sin señal», sin ID y sin posición.
  - El usuario lo probó en local con HBR213, instalado ese día a las 13:00 en una asignación de prueba, y dio su visto bueno ese día.
  - Pedido por el usuario al probar: en pantallas xl el modal pasa a 1024 px y el mapa a 540 px de alto. Decidió guardar la última posición y seguir con la consulta por HTTP, sin WebSocket.)

## Total estimado
| Bloque | Tareas | Horas |
| --- | --- | --- |
| Pedidos nuevos del 2026-12-01 | T98, T99 | 4.75 h |
| Pendientes del Sprint 4 | T100, T101, T102, T103 | 5.5 h |
| Corrección encontrada el 2026-12-01 | T104 | 0.25 h |
| Pedido del 2026-12-01, al probar T99 | T105 | 1.5 h |
| Corrección encontrada el 2026-12-01, al desplegar T99 | T106 | 0.25 h |
| Historia de E10 sumada el 2026-12-02 | T107 | 3 h |
| Historias de E10 sumadas el 2026-12-02, al cerrar T107 | T108, T109, T110 | 3.5 h |
| Pedido del 2026-12-02 | T111 | 0.5 h |
| Historia de E10 sumada el 2026-12-03 | T112 | 1 h |
| Historia de E10 sumada el 2026-12-03, al cerrar T112 | T113 | 2 h |
| Historia de E10 sumada el 2026-12-03, al cerrar T113 | T114 | 4 h |
| Pedido del 2026-12-03 | T115 | 0.5 h |
| Historia de E10 sumada el 2026-12-04, urgente | T116 | 2 h |
| **Total** | | **28.75 h** |

Capacidad para tareas: unas 28 h. Con T116, sumada el 2026-12-04 como urgente, el plan se pasa unas 0.75 h de la capacidad, aceptado por el usuario ese día. Antes dejaba unas 20.75 h de margen (20.5 h con T104, 19 h con T105 y 18.75 h con T106, agregadas el 2026-12-01; 17.75 h desde que T101 subió a 2.5 h y 15.75 h desde que T98 subió a 2.75 h; 12.75 h con T107, 9.25 h con T108 a T110 y 8.75 h con T111, agregadas el 2026-12-02; 7.75 h con T112, 5.75 h con T113, 1.75 h con T114 y 1.25 h con T115, agregadas el 2026-12-03), que quedan para lo que salga de T102 y T103 y para pedidos del sprint; H24 es la candidata natural si el usuario decide sumarla (aprobado por el usuario el 2026-12-01).

## Orden de trabajo
Ninguna tarea espera un merge. Lo único que frena el trabajo es una decisión pendiente (T100), un diseño sin aprobar (T98) o las credenciales de SILO en el `.env` (T99).

| Orden | Tarea | Rama | Parte de | Espera |
| --- | --- | --- | --- | --- |
| 1 | T98 · Inicio de sesión en el celular | `fix/T98-login-celular` | `main` | hecha (PR #147) |
| 2 | T99 · Fotos en el S3 de SILO | `feature/T99-fotos-s3` | `main` | credenciales de SILO en el `.env` |
| 3 | T100 · Aprobar H43 | `docs/T100-retencion-fotos` | `main` | nada |
| 4 | T101 · H43 · Retención de fotos | `feature/H43-retencion-fotos` | `main` (T99 ya está ahí) | T100 y diseño aprobado |
| — | T102 · Historias de E10 | `docs/T102-historias-e10` | `main` | nada |
| — | T103 · Revisiones a 390 px | `docs/T103-revisiones-390` | `main` | hecha (PR #156) |
| — | T104 · Levantar desde cero | `docs/sprint-5-plan` | `main` | nada |
| — | T105 · Subida más rápida | `feature/T105-subida-fotos` | `main` | T99 en producción |
| — | T106 · SDK de AWS solo con S3 | `fix/T106-deploy-sdk-aws` | `main` | nada |
| — | T107 · H44 · Candado en el despacho | `feature/H44-despacho-candado` | `main` | hecha (PR #150) |
| — | T108 · H45 · Instalar y retirar | `feature/H45-instalar-retirar-candado` | `main` | hecha (PR #153) |
| — | T109 · H47 · Mantenimiento | `feature/H47-mantenimiento-candado` | `main` | hecha (PR #154) |
| — | T110 · H46 · Retorno | `feature/H46-retorno-candado` | `main` | hecha (PR #155) |
| — | T111 · Sección «Candado satelital y sello» | `fix/T107-seccion-candado-satelital` | `main` | hecha (PR #152) |
| — | T112 · H48 · Reasignación | `feature/H48-reasignar-candado` | `main` | hecha (PR #157) |
| — | T113 · H49 · Consultar los candados | `feature/H49-consultar-candados` | `main` | hecha (PR #158) |
| — | T114 · H50 · Reporte GPS del candado | `feature/H50-reporte-gps-certificacion` | `main` | hecha (PR #159) |
| — | T115 · Marcas al instante | `fix/T115-marcas-al-instante` | `main` | hecha (PR #160) |
| — | T116 · H51 · Candado en el mapa | `feature/H51-mapa-candado` | `main` | hecha (PR #161) |

- **Orden de merge:** T99 antes de T101.
- **Si T99 cambia** por la revisión, Claude Code lleva el cambio a la rama de T101 antes de pedir su visto bueno.
- **Viernes:** Sprint Review y Retrospectiva; reporte en `docs/sprint-5-report.md`, con las horas estimadas y las reales de cada tarea.

## Impedimentos y dependencias
- **Credenciales de SILO:** T99 necesita el endpoint, el bucket, la región y las llaves del S3 de SILO. Claude Code no lee ni escribe el `.env`: da el bloque y el usuario lo pega, en local y en producción.
- **Producción en cPanel:** el servidor tiene que poder llegar al endpoint de SILO. La subida se prueba en el despliegue, en T105 (decisión del usuario del 2026-12-01).
- **T101 depende de T99:** la retención borra en el disco S3. T99 ya está en `main` desde el PR #140, así que T101 parte de `main`.

## Incertidumbres
- Licencia de la plantilla de ThemeForest: revisar qué permite antes de usarla como referencia en producción. Arrastrada del Sprint 1.
- Al terminar la prueba con el cliente: correr `migrate:fresh` en producción y solo los seeders necesarios (T57, y la decisión de partir de cero de T76 y T78). Con T99, las fotos que queden en el disco local no se migran.
- El documento «Proceso de certificación de contenedores»: falta decidir la cantidad de fotos por ítem, las fotos extra al final de cada inspección, las cintas numeradas y los tipos de dispositivo que nombra y aún no existen (bolsa de seguridad, precinto GPS y precintos de vacío).

## Temas a resolver durante el sprint
- Aprobar este plan y confirmar los acuerdos de la retrospectiva del Sprint 4. (Resuelto el 2026-12-01: el usuario aprobó el plan, los cinco acuerdos y que H24 no entra en el Sprint 5.)
- Registrar las horas reales de cada tarea (acuerdo 1).
- Pendientes del reporte del Sprint 4 que no entran como tarea: si las dos correcciones que salieron al probar T93 (hora de Lima y fotos del checkpoint) se anotan como tareas aparte; el diseño del dashboard y de los reportes gerenciales; el módulo de solicitudes de SIGLA 2.0, para pasar el origen a `web` (T81); los filtros de naviera de las tablas de kits, anuncios y certificaciones, que muestran solo el código (fuera de T84), y las horas estimadas de T78 a T92, T94 y T95, que no todas tienen la aprobación del usuario anotada.
