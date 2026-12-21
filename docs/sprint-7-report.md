# Reporte final del Sprint 7 · SIGLA 2.0 (TOS)

**Sprint:** 7 · lunes 14 al viernes 18 de diciembre de 2026 (1 semana, 5 días hábiles).
**Fecha del reporte:** lunes 21 de diciembre de 2026 (el reporte del viernes 18 se pasó a este día, por decisión del usuario del 2026-12-18).
**Fuente:** `docs/sprint-7.md`, `docs/product-backlog.md`, `docs/definition-of-done.md`, `.ai/rules/`, el historial de git, los PR #174 a #188 de GitHub y la hora de los mensajes del usuario en las sesiones de Claude Code.
**Estado:** sprint cerrado por el usuario el 2026-12-21. Las observaciones de la sección 9 y los acuerdos propuestos se confirman con el Scrum Master al planificar el Sprint 8.

## 1. Resumen

| Indicador | Resultado |
| --- | --- |
| Tareas del sprint | 18 de 18 terminadas (100 %) |
| Tareas sumadas durante el sprint | 6: T141 (2026-12-14), T142 (2026-12-17) y T143 a T146 (2026-12-18) |
| Horas estimadas en el sprint | 51 h (17.5 h al aprobar el plan; 33.5 h se sumaron durante el sprint) |
| Horas estimadas terminadas | 51 h de 51 h (100 %) |
| Horas reales registradas | Unas 11 h en las tareas de Claude Code y 2 h en T140, del colega (sección 5); el manual del colega (T120 y T121) no tiene horas |
| Capacidad del sprint | 30 h, unas 28 h para tareas (182 % usado con lo terminado, medido en horas estimadas) |
| Historias entregadas | 6 nuevas: H57, H58, H59, H60, H61 y H52 (el manual) |
| Historias aprobadas en el sprint | H57 a H61 (2026-12-14) y H52 (2026-12-16) |
| Historias pendientes del sprint | Ninguna |
| PR del sprint | 15 (#174 a #188), todos mergeados |
| Migraciones | 59 al cierre, una de creación por tabla (eran 107 antes de T146) |
| Pruebas automáticas | 948 al cierre: 937 pasan, 10 se saltan desde antes y 1 falla por la fecha (sección 9.1); eran 862 al cierre del Sprint 6 |

## 2. Resultado frente al Sprint Goal

Sprint Goal: que cada certificación quede enlazada a su nave y a su viaje, para entregarle a la naviera su reporte de dispositivos sin armarlo a mano; tener el manual de SIGLA 2.0, y dejar en producción los roles y las tareas programadas.

**Resultado: cumplido.** Al asignar, la certificación queda enlazada a su nave, su anuncio (nave, viaje y ETA) y su embarcador, y el reporte de certificaciones exporta el archivo de la plantilla GWF por nave. El manual quedó escrito, con un manual general y tres por rol. Los roles ya estaban asignados en producción y el cron corre cada minuto.

| Parte del objetivo | Resultado | Tareas |
| --- | --- | --- |
| Cada certificación enlazada a su nave y su viaje | Cumplido: naves, anuncios de nave y embarcadores, creados solos al asignar si no existen | T134, T135, T136, T140 |
| Reporte de dispositivos para la naviera sin armarlo a mano | Cumplido: Excel con la plantilla GWF y las columnas de las secciones de reporte naviera | T137, T141, T138 |
| Manual de SIGLA 2.0 | Cumplido: un manual general y tres por rol (bodega, inspector certificado e inspector checkpoint) | T120, T121 |
| Roles en producción | Cumplido la semana del 2026-12-07, antes del sprint; se marcó el 2026-12-14 | T139, T119 |
| Tareas programadas en producción | Cumplido: el cron pasó a correr cada minuto | T122 |
| Fuera del objetivo, sumado en el sprint | Tablas con Desde y Hasta, zip de fotos, reporte de stock, sucursal en los registros, dispositivos por sección y migraciones consolidadas | T123, T142 a T146 |

El colega del equipo hizo H60 (T140) y el manual (T120 y T121). El resto lo trabajó el usuario con Claude Code.

## 3. Historias

| Historia | Épica | Estado | Tarea | PR |
| --- | --- | --- | --- | --- |
| H57 · Gestionar naves | E8 | Entregada (pedida al planificar, el 2026-12-14) | T134, T135 | #174, #175 |
| H60 · Gestionar embarcadores | E8 | Entregada (sumada al aprobar el plan, el 2026-12-14) | T134, T140 | #174, #179 |
| H58 · Gestionar anuncios de nave | E5 | Entregada (pedida al planificar, el 2026-12-14) | T134, T136 | #174, #175 |
| H61 · Gestionar secciones de reporte naviera | E8 | Entregada (sumada al revisar el diseño de H59, el 2026-12-14) | T137, T141 | #174, #175 |
| H59 · Reporte de dispositivos por nave (plantilla GWF) | E11 | Entregada (pedida al planificar, el 2026-12-14) | T137, T138 | #174, #175, #177 |
| H52 · Manual de SIGLA 2.0 | Sin épica | Entregada | T120, T121 | #181, #183, #184 |

H57, H58, H59 y H61 fueron en un solo PR (#175), porque tocan la misma asignación (H17) y el mismo reporte. H60 la hizo el colega desde cero, en su propia rama (#179).

**Correcciones y mejoras**

| Corrección o mejora | Historias | Tarea | PR |
| --- | --- | --- | --- |
| Desde y Hasta, con los últimos 30 días al abrir, en las tablas que crecen; lo pendiente sale siempre | H14, H15, H20, H30, H34, H37 | T123 | #176 |
| Formato del Excel GWF igual al de la empresa, y datos de ejemplo locales con los 12 kits de la semana 43 | H59 | sin tarea | #177 |
| Descargar las fotos de una asignación en un zip | H20 | T142 | #182 |
| Reporte de stock de dispositivos en PDF y Excel, de la sucursal de la sesión | H37 | T143 | #185 |
| Sucursal de la sesión en los registros operativos, y «Cambiar sucursal» para el administrador | Transversal; H54 pierde su selector | T144 | #186 |
| Dispositivos por sección según la hoja BMK, y los tipos que verifica cada paso del checkpoint | H11, H33, T76 | T145 | #187 |
| Una migración de creación por tabla, con su forma final | Todas | T146 | #188 |

**Avance del Product Backlog.** Ya están entregadas 60 historias: las 54 de los Sprints 1 a 6 y las 6 de este sprint. Todas las historias del Product Goal siguen construidas.

Épicas que suman historias en el sprint: E5 (H58), E8 (H57, H60 y H61) y E11 (H59). E12 (ciclo operativo del contenedor) quedó propuesta en el backlog el 2026-12-15 (PR #180), sin aprobar ni historias numeradas.

## 4. Tareas

| ID | Tarea | Bloque | Horas estimadas | Horas reales | Terminada | PR |
| --- | --- | --- | --- | --- | --- | --- |
| T139 | Desplegar H24 y E11 | Producción | 0.25 | sin medir (usuario) | semana del 2026-12-07 | #178 (marca) |
| T119 | Roles en producción | Producción | 0.5 | sin medir (usuario) | semana del 2026-12-07 | #178 (marca) |
| T134 | Armar y aprobar H57, H60 y H58 | Naves y anuncios | 1 | unas 4.2 entre las seis, con la planificación | 2026-12-14 | #174, #175 |
| T137 | Armar y aprobar H59 y H61 | Reporte GWF | 1 | (con T134) | 2026-12-14 | #174, #175 |
| T135 | H57 · Gestionar naves | Naves y anuncios | 1.5 | (con T134) | 2026-12-14 | #175 |
| T136 | H58 · Anuncios de nave | Naves y anuncios | 2 | (con T134) | 2026-12-14 | #175 |
| T141 | H61 · Secciones de reporte naviera | Reporte GWF (sumada el 2026-12-14) | 1.5 | (con T134) | 2026-12-14 | #175 |
| T138 | H59 · Reporte de dispositivos por nave | Reporte GWF | 3 | (con T134) | 2026-12-14 | #175 |
| T123 | Tablas con Desde y Hasta | Ajustes del Sprint 6 | 2 | unas 0.25 | 2026-12-14 | #176 |
| T140 | H60 · Gestionar embarcadores | Naves y anuncios (colega) | 1.5 | 2 (de 15:00 a 17:00) | 2026-12-14 | #179 |
| T122 | Cron en el cPanel | Producción | 0.25 | unas 0.15 | 2026-12-14 | #178 |
| T120 | Armar y aprobar H52 · Manual | Manual (colega) | 0.5 | sin medir | 2026-12-16 | #181 |
| T121 | H52 · Manual | Manual (colega; subida de 4 a 14 h) | 14 | sin medir | 2026-12-17 | #183 |
| T142 | Descargar las fotos en un zip | Pedido del 2026-12-17 | 2 | unas 1.5 | 2026-12-17 | #182 |
| T143 | Reporte de stock de dispositivos | Pedido del 2026-12-18 | 3 | unas 1.4 | 2026-12-18 | #185 |
| T144 | Sucursal en los registros operativos | Pedido del 2026-12-18 | 8 | unas 1 | 2026-12-18 | #186 |
| T145 | Dispositivos por sección según la hoja BMK | Pedido del 2026-12-18 | 5 | unas 2.1 | 2026-12-18 | #187 |
| T146 | Consolidar las migraciones | Pedido del 2026-12-18 | 4 | unas 0.45 | 2026-12-18 | #188 |

Otros PR del sprint, sin tarea propia: #174 (el plan del sprint y el reporte del Sprint 6), #177 (el formato del Excel GWF y sus datos de ejemplo, que salieron al probar H59), #180 (la propuesta de E12) y #184 (las capturas del manual fuera del repositorio).

## 5. Horas estimadas contra reales

Las horas reales de Claude Code se cuentan desde el primer mensaje del usuario sobre la tarea hasta su visto bueno o su merge, como pide el acuerdo 1 del Sprint 5. Salen de la hora de los mensajes en las sesiones de Claude Code, en hora de Lima.

| Grupo | Tareas | Estimadas | Reales |
| --- | --- | --- | --- |
| Con horas reales, de Claude Code | T122, T123, T134 a T138, T141, T142 a T146 | 34.25 h | unas 11 h |
| Con horas reales, del colega | T140 | 1.5 h | 2 h |
| Sin horas reales (el usuario en el servidor, y el manual del colega) | T139, T119, T120, T121 | 15.25 h | sin medir |
| **Total terminado** | 18 tareas | **51 h** | — |

En las tareas de Claude Code, las horas reales son **cerca de un tercio** de las estimadas (11 de 34.25 h, 32 %). La de H60, del colega, llevó algo más de lo estimado (2 de 1.5 h, 133 %).

**Ojo con esta lectura.**
- Las seis tareas de naves, anuncios y el reporte GWF (T134 a T138 y T141) se trabajaron en la misma sesión, de las 11:36 a las 15:46 del lunes 14, con la planificación del sprint: unas 4.2 h para 10 h estimadas. Unas 2 h de ese tiempo (de 12:17 a 14:14) el usuario armó el archivo de las secciones de reporte naviera.
- T144 llevó unas 1 h (de 10:36 a 11:34 del viernes 18) para 8 h estimadas con el usuario. Sus decisiones se tomaron antes, mientras se hacía T143, y cuentan en esa tarea.
- T146 llevó unas 0.45 h para 4 h, y T123 unas 0.25 h para 2 h.
- Sin tarea quedaron unas 0.6 h del formato del Excel GWF (PR #177, lunes 14), unas 0.4 h de la propuesta de E12 (PR #180, martes 15) y unas 0.5 h del paso a producción de T146 (viernes 18).
- El manual (T121, 14 h) es la tarea más grande del sprint, y no tiene horas. Los commits del colega van del miércoles 16 a las 9:15 al jueves 17 a las 16:28, pero eso no dice cuánto trabajó.

Cinco sprints seguidos con datos apuntan a lo mismo: las estimaciones de Claude Code son altas, y esta vez más que en el Sprint 6 (22 %), porque el 32 % incluye la planificación y el tiempo del usuario armando datos.

## 6. Avance por día

| Día | Horas estimadas terminadas | Acumulado |
| --- | --- | --- |
| Lunes 14 | 14.5 | 14.5 |
| Martes 15 | 0 | 14.5 |
| Miércoles 16 | 0.5 | 15 |
| Jueves 17 | 16 | 31 |
| Viernes 18 | 20 | 51 |

El lunes se terminó todo lo planificado menos el manual: naves, embarcadores, anuncios, el reporte GWF, T123 y lo de producción. El martes no se terminó ninguna tarea; ese día se hizo la auditoría que dejó la propuesta de E12. El viernes 18 se sumaron y se terminaron cuatro tareas (20 h estimadas, el 39 % del sprint).

## 7. Cambios de alcance durante el sprint

- **Lunes 14, al planificar.**
  - El usuario sumó naves (H57), anuncios de nave (H58), el reporte GWF (H59) y embarcadores con la fecha de retiro (H60), y decidió hacer T123.
  - Al revisar el diseño de H59, sumó las secciones de reporte naviera (H61, T141, 1.5 h): las columnas del reporte salen de ellas y no de las secciones de SIGLA.
  - H60 (T140) pasó al colega, que la hizo desde cero; lo que Claude Code había adelantado se quitó.
- **Miércoles 16.** T121 subió de 4 h a 8 h por unas 40 capturas, y a 14 h por los manuales por rol.
- **Jueves 17.** El usuario sumó T142, el zip de fotos (2 h).
- **Viernes 18, último día.**
  - El usuario sumó el reporte de stock (T143, 3 h) y la sucursal en los registros operativos (T144, 8 h), con «todo entra en este sprint».
  - Después sumó los dispositivos por sección de la hoja BMK (T145, 5 h) y la consolidación de las migraciones (T146, 4 h), como última tarea del sprint.
  - El acuerdo 1 («el viernes, solo para cerrar») se saltó por decisión del usuario; la razón no quedó escrita en el sprint.
  - El usuario pasó el reporte del sprint al lunes 21.

Con eso el sprint quedó en 51 h estimadas contra unas 28 h de capacidad para tareas (182 %). Entró igual porque las horas reales fueron cerca de un tercio de las estimadas y el colega hizo el manual y H60 en paralelo.

## 8. Decisiones tomadas en el sprint

- **Naves, anuncios y embarcadores (H57, H58 y H60).**
  - Una sola lista de naves para todas las navieras, con tipo (container, bulk o tanker), número IMO (solo números) y call sign (letras y números, hasta 7). Las naves de SIGLA 1.0 se cargan con un seeder, sin REGAL BAY.
  - El anuncio de nave guarda la nave, el viaje y la ETA, con su número de semana calculado de la ETA; es único por nave, viaje y sucursal (T144).
  - Al asignar, la nave, el anuncio y el embarcador (por RUC) se crean solos si no existen (firstOrCreate), y la certificación guarda la fecha de retiro (`pickup_at`).
- **Reporte GWF (H59 y H61).** Las columnas de los dispositivos salen de las 19 secciones de reporte naviera, cada una con su dispositivo del kit, por serie de menor a mayor. La columna Funda se queda, con el código de la funda del kit. El Excel sigue el formato del reporte de la empresa.
- **Tablas que crecen (T123).** Desde y Hasta, con los últimos 30 días al abrir, reemplazan los filtros de un día y de semana; lo pendiente sale siempre, aunque sea anterior al «Desde».
- **Manual (H52).** Un PDF A4 general y tres por rol, con la identidad de los manuales de Grupo Macromar y datos inventados en las capturas. Los PDF y las capturas no se suben al repositorio.
- **Fotos en zip (T142).** Un zip por asignación, con tres carpetas (inspección interna, externa y checkpoint, con la reinspección dentro de checkpoint). Las filas con cuatro o más acciones van en el menú «Acciones».
- **Sucursal de la sesión (T143 y T144).**
  - Todo registro operativo, de trazabilidad o de inventario guarda la sucursal de la sesión; lo que cuelga de él la hereda. Las tablas maestras no.
  - Las listas, los reportes, el dashboard y la búsqueda por serie muestran solo la sucursal de la sesión; Candados GPS sigue con todas.
  - El administrador cambia la sucursal de la sesión en «Cambiar sucursal», en el menú del perfil.
  - El reporte de stock cuenta los dispositivos Inactivos, Disponibles y En un kit, por naviera y tipo, con la semana ISO y la firma con DNI.
- **Dispositivos por sección (T145).** La hoja «SECCIONES INTERNAS-EXTERNAS BMK» manda: la migración quita lo que la hoja no dice. La funda va en «Kit de precintos en piso» y deja de quedar fuera del reparto (cambia T76). Cada paso de verificación del checkpoint elige qué tipos de dispositivo verifica; sin marcar ninguno, todos.
- **Migraciones (T146).** Una migración de creación por tabla, con su forma final, y los datos iniciales (roles y permisos, catálogo de secciones y naves) en la migración de su tabla. Como la app todavía no está lanzada, producción y la base del colega se rehicieron con `migrate:fresh --seed`.
- **Rules nuevas:** «Sucursal en los registros operativos» (T143, en `.ai/rules/datos.md`).

## 9. Retrospectiva

Para conversar con el Scrum Master. Son lecturas de los datos; la retrospectiva la decide el equipo.

### 9.1 Observaciones

**Lo que funcionó**
- **Sprint Goal cumplido y todas las tareas hechas.** 18 de 18, con el objetivo entero en `main`.
- **Desplegar primero (acuerdo 5).** Los roles ya estaban en producción, y el cron se corrigió el mismo lunes.
- **Decidir lo que se arrastra (acuerdo 3).** T123, que venía del Sprint 5, se decidió en la planificación y se hizo ese mismo día.
- **Trabajo en paralelo.** El colega hizo H60 y el manual mientras el usuario y Claude Code hacían el resto, sin choques de ramas.
- **El lienzo antes de construir.** Cada pedido nuevo (T142 a T145) tuvo su diseño aprobado antes de escribir código, también los del viernes.
- **Un número no se reusa (acuerdo 4).** Las historias y tareas nuevas tomaron el siguiente número libre.
- **Migraciones más simples.** De 107 a 59, una por tabla.

**Lo que se puede mejorar**
- **El viernes, otra vez cargado (acuerdo 1).** Se sumaron y se terminaron 20 h estimadas el último día (39 % del sprint), incluido un cambio transversal (T144) y otro de toda la base (T146). El acuerdo se saltó por decisión del usuario, pero sin dejar escrita la razón en el sprint.
- **El plan no se parece a lo hecho.** Se aprobaron 17.5 h y se terminaron 51 h. El 66 % del trabajo entró durante el sprint.
- **Horas del colega, en parte (acuerdo 2).** T140 tiene sus horas; el manual (T120 y T121, 14.5 h) no.
- **Lo que sale al probar, sin tarea (acuerdo del Sprint 5).** El formato del Excel GWF (PR #177) salió al probar H59 y no se anotó como tarea.
- **Estimaciones altas.** Por quinto sprint, las horas reales de Claude Code son una fracción de las estimadas (32 %); T144 se estimó en 8 h y llevó cerca de 1 h.
- **Una prueba que vence con el calendario.** Al cerrar, el 2026-12-21, falla `CheckpointConsultationTest::test_the_list_is_searched_by_container_booking_or_plate_and_filtered_by_date_shipping_line_inspector_and_status`. Crea un checkpoint cerrado con fecha fija (2026-11-19), y desde T123 la lista abre con los últimos 30 días: el 2026-12-20 ese checkpoint quedó fuera. No es una falla de la pantalla; la prueba debe usar fechas relativas a hoy o fijar el reloj.
- **Un problema en producción al cierre.** El 2026-12-21 el usuario vio que, en una certificación sin checkpoint, el detalle no muestra las fotos y el PDF sale sin ellas, aunque los archivos están en S3. No se reproduce en la base local. La sospecha de Claude Code: al rehacer la base de producción (T146), los ids volvieron a empezar en 1, y las fotos de S3 son de las certificaciones viejas con esos mismos números. Falta confirmarlo en el servidor.

### 9.2 Acuerdos propuestos para el Sprint 8

Por confirmar con el Scrum Master.

1. **El viernes, solo para cerrar, con su razón.** Mantener el acuerdo. Si el usuario suma trabajo el último día, la razón queda escrita en la nota de la tarea.
2. **Bajar las estimaciones de Claude Code a la mitad.** Con cinco sprints de datos, estimar las tareas de construcción de Claude Code en la mitad de lo que se estimaría hoy, y revisar el resultado al cierre.
3. **El colega anota sus horas en cada tarea.** Hora de inicio y de fin en la nota de la marca, como en T140.
4. **Lo que sale al probar, como tarea.** Si una corrección lleva su propio PR, se suma como tarea antes de ese PR.
5. **Probar en producción después de rehacer la base.** Tras un `migrate:fresh --seed` en producción, revisar una certificación con fotos y su PDF antes de darlo por terminado.

## 10. Lo que pasa al Sprint 8

**Tareas que pasan**
- Ninguna: todas las tareas del sprint están hechas.

**Para corregir**
- La prueba de la lista de checkpoints que falla desde el 2026-12-20 por su fecha fija (sección 9.1). Mientras siga así, las pruebas de `main` fallan, también en el despliegue.

**Para revisar en producción**
- Las fotos que no se ven en el detalle ni en el PDF de una certificación sin checkpoint (2026-12-21). Falta confirmar la causa con la consulta de solo lectura que Claude Code pasó al usuario; si es la base rehecha, decidir si se vacían en S3 las carpetas `certifications/` de las certificaciones viejas.
- Las 59 migraciones ya corrieron en producción con `migrate:fresh --seed` (2026-12-18). La base del colega también se rehace así.
- Sigue en pie lo de H50: reiniciar el worker de la cola al desplegar.

**Por decidir**
- El ajuste de `LocalTestingSeeder`, que no calza con las secciones de T145 (propuesto el 2026-12-18, sin decisión).
- E12 · Ciclo operativo del contenedor: propuesta en el backlog, sin aprobar ni historias. Queda fuera del Product Goal actual.
- Lo que H24 dejó como pendiente: el DNI y el brevete en los modales de edición, en la búsqueda de conductores y trabajadores y en el PDF de la certificación (criterio 11).
- Si el usuario probó H44 (T107 en `docs/sprint-5.md` dice que sí, sin confirmar).

**Ideas para después, sin historia**
- Del dashboard y los reportes (fuera de E11): actualización en tiempo real, exportar el dashboard, metas por naviera, el checkpoint y las reinspecciones en el dashboard, comparar períodos, y los reportes en PDF, por correo o programados.
- Ver en el mapa el recorrido de una asignación terminada, con `MapView` (H51).
- La migración de las citas y los anuncios cuando SIGLA 2.0 tenga los suyos (pregunta del usuario del 2026-12-16).

**Abiertas desde antes**
- Si las dos correcciones que salieron al probar T93 (hora de Lima y fotos del checkpoint) se anotan como tareas aparte.
- El módulo de solicitudes de SIGLA 2.0, para pasar el origen a `web` (T81); de ahí saldrán también el embarcador y la fecha de retiro (H60).
- Los filtros de naviera de las tablas de kits, anuncios y certificaciones, que muestran solo el código (fuera de T84).
- Las horas estimadas de T78 a T92, T94 y T95 (Sprint 4), que no todas tienen la aprobación del usuario anotada.
- Lo que falta del documento «Proceso de certificación de contenedores»: la cantidad de fotos por ítem, las fotos extra al final de cada inspección, las cintas numeradas y los tipos de dispositivo que nombra y aún no existen.
- Licencia de la plantilla de ThemeForest: revisar qué permite antes de usarla como referencia en producción. Arrastrada del Sprint 1.
- Antes del primer despacho real debe haber candados Disponibles en cada sucursal (H44).
