# Sprint 6 · SIGLA 2.0 (TOS)

**Estado:** aprobado por el Scrum Master el 2026-12-07.
**Fechas:** lunes 7 al viernes 11 de diciembre de 2026 (1 semana; la planificación es el lunes 7). El martes 8 y el miércoles 9 son feriados y no se trabaja: quedan 3 días hábiles, el lunes 7, el jueves 10 y el viernes 11 (dicho por el usuario el 2026-12-07).
**Capacidad:** 24 horas en total, 8 por cada día hábil (lunes 7, jueves 10 y viernes 11), por los feriados del martes 8 y el miércoles 9 (decisión del usuario del 2026-12-07; antes de los feriados se había confirmado 30 h, como en el Sprint 5). Unas 2 horas se reservan para los eventos del sprint; quedan unas 22 para tareas.
**Unidad de estimación:** horas.
**Repositorio:** https://github.com/Cerati1998/SIGLA-TOS.git
**Lienzo de Claude Design:** https://claude.ai/artifact/3zgDe8hgTDesp32V3Shhca
**Sprint anterior:** `docs/sprint-5.md` y su reporte `docs/sprint-5-report.md`.

## Dónde quedamos
Al cierre del Sprint 5 están en `main` 49 historias. E10 (candados GPS) quedó cerrada con H51, y todas las épicas están construidas. Del Product Goal solo falta H24 (roles y permisos), sin aprobar: hasta hoy, cualquier usuario con sesión usa todas las pantallas de la intranet.

El 2026-12-04 el usuario adelantó que el Sprint 6 lleva:
- **Roles y permisos** (H24).
- **El manual de SIGLA 2.0.** Todavía no tiene historia.
- **Los ajustes que salgan del Sprint 5**: los pendientes de su reporte (sección 10) y lo que aparezca en la Review.

El 2026-12-07, al planificar, el usuario sumó:
- **Reservar un candado.** Un dispositivo GPS Disponible se puede reservar con un motivo; reservado, no se puede despachar.
- **Alerta de batería baja.** Revisar en el xservice de 24HM si hay una operación o un indicador de batería baja. Con eso, una tarea programada revisa cada cierto tiempo los dispositivos GPS y avisa los de batería baja por correo y en un componente de notificaciones junto al ícono del perfil.
- **Módulo de reportes.** Se revisa con el usuario el jueves 10 y el viernes 11.

## Sprint Goal
Que cada usuario vea y use solo lo que le corresponde a su rol, con lo que se cierra el Product Goal; cuidar mejor los candados GPS, con su reserva y el aviso de batería baja; tener el manual de SIGLA 2.0 para quienes lo usan, y cerrar los ajustes que dejó el Sprint 5.

## Historias y trabajo del sprint
En este orden (decidido por el usuario el 2026-12-07): primero lo que sumó al planificar, después los ajustes, y al final roles y permisos y el manual.
- **Reservar un candado:** una historia nueva de E10, H53, que armar, aprobar y construir (T124 y T125).
- **Alerta de batería baja:** revisar 24HM (T126) y una historia nueva de E10, H54, que armar, aprobar y construir (T127 y T128).
- **Módulo de reportes:** revisarlo con el usuario y armar sus historias (T129).
- **Ajustes del Sprint 5:** el cron de las tareas programadas en el cPanel (T122) y las tablas que ya existen con Desde y Hasta (T123).
- **H24 · Roles y permisos:** cerrar sus suposiciones, aprobar su diseño y construirla (T117 y T118).
- **Roles en producción:** asignar el rol a cada usuario real y probar con uno de cada rol (T119).
- **Manual de SIGLA 2.0:** una historia nueva, H52, que armar, aprobar y construir (T120 y T121).

## Acuerdos de la retrospectiva del Sprint 5
Propuestos en `docs/sprint-5-report.md` (sección 9.2). Confirmados por el usuario el 2026-12-07.
1. **Medir el trabajo previo.** Anotar la hora de inicio cuando empiezan las preguntas de una historia, no solo cuando se crea la rama.
2. **Seguir bajando las estimaciones de construcción.** Para una historia ya aprobada y con diseño, estimar la construcción en la mitad de lo que se venía estimando, y estimar aparte el armado y el diseño.
3. **Lo que sale al probar, siempre como tarea.** También los cambios chicos de la prueba: una línea en el sprint, en la misma rama, con sus horas.
4. **El número del PR en la marca, antes del merge.**
5. **Pendientes de producción en el sprint.** Lo que hay que hacer en el servidor se anota como tarea.

Siguen vigentes los acuerdos del Sprint 4 (tareas sumadas en `main` primero, la marca en el mismo PR y nada de épicas nuevas el último día).

## Tareas
Marca de avance: `[ ]` pendiente, `[x]` terminada. Las tareas siguen desde T117. Las horas son una propuesta de Claude Code, ya con el acuerdo 2.

### Pedidos del 2026-12-07, al planificar
Sumados por el usuario el 2026-12-07. Las horas son una propuesta de Claude Code. Van al inicio del sprint, antes que H24 y el manual (decisión del usuario del 2026-12-07).

**Reservar un candado (H53, E10)**
- [x] **T124** · Armar y aprobar H53 · Reservar un candado. Lo pedido: un dispositivo GPS se reserva con un motivo obligatorio; solo se reserva uno Disponible, y uno Reservado no se puede despachar. Quedan por cerrar con el usuario:
  - si la reserva es para algo (una naviera, un cliente o una certificación) o solo lleva el motivo;
  - cómo se libera, y a qué estado vuelve;
  - si tiene fecha de vencimiento;
  - qué movimientos deja (H44) y cómo se ve en Inventario, sus contadores y la ficha (H49);
  - qué más impide la reserva: desactivar, cambiar de sucursal o ir a mantenimiento.

  Sus pantallas van al lienzo y se aprueban antes de construir. Quién: Scrum Master con Claude Code. 0.5 h. Frena a T125. (Hecho el 2026-12-07, PR #164)
  (Avance del 2026-12-07: el usuario cerró las suposiciones y H53 quedó escrita en el backlog. Al final el diseño se hizo ese mismo día en el lienzo y el usuario lo aprobó, así que T125 recibe H53 con su diseño listo.)
- [x] **T125** · H53 · Reservar un candado. Construir lo aprobado en T124: el estado Reservado, la acción de reservar con su motivo, la liberación, sus movimientos y el bloqueo en el despacho masivo de kits (H44) y en la reasignación (H48). Quién: el usuario con Claude Code (cambio del usuario del 2026-12-07; antes, un colega del equipo). 1.5 h. Empieza con H53 en `main` y su diseño aprobado. (Hecho el 2026-12-10, PR #166)

**Alerta de batería baja (H54, E10)**
- [x] **T126** · 24HM · Batería baja. Revisar en el WSDL del xservice de 24HM si hay una operación, un campo o una alerta de batería baja (hoy SIGLA ya guarda el voltaje de alimentación, `VoltajeAlimentacion`, del último reporte), y probarlo con un candado real. Lo encontrado se anota en H54 y define cómo se arma. Quién: Claude Code. 0.5 h. Frena a T127.
  (Hecho el 2026-12-07 con Claude Code, PR #162. Unas 0.25 h reales.
  - El xservice no tiene una operación de batería, ni un campo de porcentaje o nivel de carga, en sus 32 operaciones.
  - Lo único cercano es `VoltajeAlimentacion`, de `ConsultarActivoPorIdActivo`, que SIGLA ya guarda en cada verificación de conectividad (H42). HBR187 y HBR213 marcaban 4.5 V ese día.
  - `ObtenerHistoricoAlerta` (H50) no trajo alertas de batería en los últimos 7 días: solo «BARRA ABIERTA», «BARRA COLOCADA» y «UNIDAD APROXIMANDOSE». Una alerta de batería baja aparecería ahí solo si la cuenta de 24HM la tiene configurada; `CrearAlerta` existe, pero el WSDL no explica su parámetro `Parametrizacion`.
  - Opciones para T127: avisar cuando el voltaje baje de un mínimo que diga Hunter, leer una alerta de batería baja que Hunter active en la cuenta, o las dos.
  - Además: `ConsultarActivoPorIdActivo` sí trae la velocidad y el rumbo, y HBR999 no está en la cuenta de 24HM.)
- [ ] **T127** · Armar y aprobar H54 · Alerta de batería baja. Lo pedido: una tarea programada revisa cada cierto tiempo los dispositivos GPS y avisa los de batería baja por correo y en un componente de notificaciones junto al ícono del perfil. Quedan por cerrar con el usuario:
  - qué es batería baja (la alerta de 24HM, un porcentaje o un voltaje mínimo), según T126;
  - qué dispositivos se revisan (todos o solo los que están en uso) y cada cuánto;
  - a quién llega el correo y quién ve la notificación (con H24, por rol);
  - cómo no repetir la misma alerta en cada revisión, y cuándo se da por resuelta;
  - qué muestra la notificación, adónde lleva y cómo se marca como leída.

  El componente de notificaciones y el correo van al lienzo y se aprueban antes de construir. Quién: Scrum Master con Claude Code. 0.75 h. Empieza cuando T126 esté cerrada; frena a T128.
- [ ] **T128** · H54 · Alerta de batería baja. Construir lo aprobado en T127: el comando programado, las notificaciones de Laravel por correo y en la base de datos, el componente de notificaciones junto al ícono del perfil, en escritorio y en el celular, y sus pruebas con 24HM simulada. Quién: Claude Code. 3 h. En producción depende del cron de T122 y del correo configurado en el `.env` del servidor.

**Módulo de reportes**
- [ ] **T129** · Revisar el módulo de reportes con el usuario el jueves 10 y el viernes 11: qué reportes lleva, para quién, con qué filtros y en qué formato. Lo revisado queda como épica e historias en el backlog, con sus suposiciones; su construcción se planifica en el sprint siguiente, salvo que el usuario decida otra cosa. Incluye lo pendiente del diseño del dashboard y de los reportes gerenciales (daily del 2026-11-27). Quién: Scrum Master con Claude Code. 2 h.

### Ajustes del Sprint 5 (`docs/sprint-5-report.md`, sección 10)
- [ ] **T122** · Producción · Cron de las tareas programadas. El cPanel todavía no tiene el cron de `schedule:run`, así que `photos:purge-expired` (H43) no corre solo. Claude Code da la línea del cron, con el PHP de cPanel y la carpeta `current`; el usuario la agrega y comprueba que corre. Quién: Scrum Master con Claude Code. 0.25 h.
- [ ] **T123** · Tablas que crecen con el tiempo. Pasar a la rule (Desde y Hasta, con los últimos 30 días al abrir) las tablas que ya existen: Asignaciones, Checkpoints, Despachos de kits y a granel, Kits y Anuncios. Primero el usuario decide si se hace y cómo se ven los pendientes de más de 30 días; Retirados queda sin corte. Si no se hace, se descarta. Quién: Claude Code. 2 h.

### Roles y permisos (H24)
Al final del sprint, después de los pedidos del 2026-12-07 y de los ajustes (decisión del usuario del 2026-12-07).

- [ ] **T117** · Armar y aprobar H24 · Roles y permisos. Cerrar con el usuario las suposiciones de H24 en el backlog:
  - si va un rol por usuario o puede tener varios;
  - qué ve y qué hace cada rol (admin, supervisor, usuario de bodega, inspector certificado e inspector checkpoint), pantalla por pantalla y acción por acción, como una tabla de permisos que el usuario aprueba;
  - qué rol anula asignaciones (H32) y descarta dispositivos (T65);
  - el permiso especial para reabrir inspecciones (daily del 2026-11-27);
  - quién cambia la retención de fotos (H43);
  - quién usa cada acción de E10: despachar con candado, instalar y retirar, reasignar, mantenimiento, retorno, reporte GPS y mapa;
  - si los roles y permisos se gestionan en pantalla o quedan fijos en el código;
  - qué ve un usuario que entra a una pantalla que no le toca, y qué pasa con el menú.

  El rol en la pantalla de usuarios, y lo que se vea de roles, van al lienzo y se aprueban antes de construir. Quién: Scrum Master con Claude Code. 1.5 h. Frena a T118.
- [ ] **T118** · H24 · Construir roles y permisos. Instala `laravel-permission`, aprobado por el usuario el 2026-11-03 para esta historia. Incluye:
  - los roles y permisos con una migración de datos, porque el despliegue no corre seeders;
  - el rol en la pantalla de usuarios (H04);
  - el menú, las rutas y cada acción de Livewire validados en el servidor;
  - el usuario admin actual con el rol admin, para que nadie quede fuera al desplegar;
  - pruebas por rol de las pantallas y acciones principales.

  Quién: Claude Code. 4 h. Empieza cuando T117 esté cerrada.
- [ ] **T119** · Roles en producción. Con T118 desplegada, el usuario asigna el rol a cada usuario real y prueba con un usuario de cada rol que vea solo lo suyo. Lo que se encuentre se anota como tarea propia. Quién: Scrum Master. 0.5 h. Empieza con T118 en producción.

### Manual de SIGLA 2.0 (H52)
Al final del sprint, junto con H24 (decisión del usuario del 2026-12-07).

- [ ] **T120** · Armar y aprobar H52 · Manual de SIGLA 2.0. Cerrar con el usuario:
  - para quién es: uno solo o uno por rol;
  - en qué formato: un PDF, páginas de ayuda dentro de SIGLA o un documento aparte;
  - qué módulos y procesos cubre (lotes y kits, certificación, checkpoint, candados GPS, maestros y administración);
  - si lleva capturas de pantalla, de qué tamaño de pantalla, y con qué datos de ejemplo;
  - quién lo mantiene cuando cambie una pantalla.

  Si el formato es una pantalla dentro de SIGLA, su diseño va al lienzo. Quién: Scrum Master con Claude Code. 0.5 h. Frena a T121.
- [ ] **T121** · H52 · Manual de SIGLA 2.0. Escribir lo aprobado en T120. Si va por rol, empieza con T118 cerrada, para que cada rol vea solo lo suyo. Quién: Claude Code. 4 h (por confirmar en T120: depende del formato y de las capturas).

## Total estimado
| Bloque | Tareas | Horas |
| --- | --- | --- |
| Reservar un candado (H53) | T124, T125 | 2 h |
| Alerta de batería baja (H54) | T126, T127, T128 | 4.25 h |
| Módulo de reportes | T129 | 2 h |
| Ajustes del Sprint 5 | T122, T123 | 2.25 h |
| Roles y permisos (H24) | T117, T118, T119 | 6 h |
| Manual de SIGLA 2.0 (H52) | T120, T121 | 4.5 h |
| **Total** | | **21 h** |

Capacidad para tareas: unas 22 h. El plan deja 1 h de margen, así que lo que salga de la Review del Sprint 5, de la prueba de los roles o de los pedidos del sprint entra solo si sale otra tarea; lo decide el usuario. Como H24 y el manual van al final, son lo que queda afuera si el plan se atrasa. Propuesta de Claude Code para ese caso: el manual se arma en este sprint (T120) y se escribe en el siguiente (T121), y T123 pasa al Sprint 7; si H24 tampoco entra, pasa entera al Sprint 7. Lo decide el usuario.

## Orden de trabajo
Ninguna tarea espera un merge. Lo que frena el trabajo son las decisiones de T117, T120, T123, T124 y T127, y la revisión de 24HM (T126).

El lunes 7 se avanza T126, T124 y T125. El jueves 10 siguen H54 (T127 y T128) y la revisión del módulo de reportes (T129), que sigue el viernes 11. Después van los ajustes (T122 y T123) y, al final, H24 (T117 a T119) y el manual (T120 y T121).

| Orden | Tarea | Rama | Parte de | Espera |
| --- | --- | --- | --- | --- |
| 1 | T126 · 24HM · Batería baja | `docs/sprint-6-plan` | `main` | hecha (PR #162) |
| 2 | T124 · Aprobar H53 | `docs/T124-reservar-candado` | `main` | nada |
| 3 | T125 · H53 · Reservar un candado | `feature/H53-reservar-candado` | `main` | H53 en `main` y diseño aprobado |
| 4 | T127 · Aprobar H54 | `docs/T127-alerta-bateria` | `main` | T126 |
| 5 | T128 · H54 · Alerta de batería baja | `feature/H54-alerta-bateria` | `main` | T127 y diseño aprobado |
| 6 | T129 · Módulo de reportes | `docs/T129-modulo-reportes` | `main` | jueves 10 y viernes 11 |
| 7 | T122 · Cron en el cPanel | — | — | nada |
| 8 | T123 · Tablas con Desde y Hasta | `fix/T123-tablas-desde-hasta` | `main` | decisión del usuario |
| 9 | T117 · Aprobar H24 | `docs/T117-roles-permisos` | `main` | nada |
| 10 | T118 · H24 · Roles y permisos | `feature/H24-roles-permisos` | `main` | T117 y diseño aprobado |
| 11 | T119 · Roles en producción | — | — | T118 desplegada |
| 12 | T120 · Aprobar H52 | `docs/T120-manual` | `main` | nada |
| 13 | T121 · H52 · Manual | `docs/H52-manual` o `feature/H52-manual` | `main` | T120; T118 si va por rol |

- **Orden de merge:** este plan va en el mismo PR que el reporte del Sprint 5, porque su rama parte de `docs/sprint-5-report`.
- **Viernes:** Sprint Review y Retrospectiva; reporte en `docs/sprint-6-report.md`, con las horas estimadas y las reales de cada tarea.

## Impedimentos y dependencias
- **H24 toca todas las pantallas.** Cada pantalla y acción pasa a validar el rol, así que las ramas que estén abiertas mientras se construye T118 tienen que sumar su permiso antes del merge. Al ir al final del sprint, con 1 h de margen, es la tarea con más riesgo de no entrar.
- **Nadie queda fuera.** Al desplegar T118, el usuario admin de producción debe tener el rol admin; si no, nadie puede asignar roles. T118 lo deja en su migración de datos.
- **El manual depende de H24** si va por rol, y de pantallas estables: si una pantalla cambia después, su parte del manual se actualiza.
- **Acceso al cPanel:** T122 la hace el usuario; Claude Code no tiene acceso al servidor.
- **Feriados:** el martes 8 y el miércoles 9 no se trabaja. Las aprobaciones y la prueba del usuario solo pueden hacerse el lunes 7, el jueves 10 y el viernes 11.
- **H54 en producción** necesita el cron de T122 y el correo configurado en el `.env` del servidor; Claude Code da el bloque y el usuario lo pega.
- **H53, H54 y H24:** como H24 va al final, T118 suma los permisos de reservar un candado y de las notificaciones de batería baja.

## Incertidumbres
- Licencia de la plantilla de ThemeForest: revisar qué permite antes de usarla como referencia en producción. Arrastrada del Sprint 1.
- Al terminar la prueba con el cliente: correr `migrate:fresh` en producción y solo los seeders necesarios (T57, y la decisión de partir de cero de T76 y T78). Con H24, los roles y permisos tienen que quedar también después de un `migrate:fresh`. Antes del primer despacho debe haber candados Disponibles en cada sucursal (H44).
- El documento «Proceso de certificación de contenedores»: falta decidir la cantidad de fotos por ítem, las fotos extra al final de cada inspección, las cintas numeradas y los tipos de dispositivo que nombra y aún no existen (bolsa de seguridad, precinto GPS y precintos de vacío).

## Temas a resolver durante el sprint
- Aprobar este plan y los acuerdos de la retrospectiva del Sprint 5. (Resuelto el 2026-12-07: el usuario aprobó el plan, la capacidad de 24 h y los cinco acuerdos.)
- **Definition of Done.** Su punto 1.3 dice que hasta culminar E6 no se validan roles. Con H24 en `main`, toda historia nueva tendría que validar el rol de cada pantalla y acción. Propuesta: actualizar ese punto al cerrar T118; lo decide el usuario.
- Confirmar si el usuario probó H44 (T107 en `docs/sprint-5.md` dice que sí, sin confirmar).
- Registrar las horas reales de cada tarea, también el trabajo previo a la rama (acuerdo 1).
- Pendientes que no entran como tarea: si las dos correcciones que salieron al probar T93 se anotan aparte; el recorrido de una asignación terminada en el mapa (idea de H51); el módulo de solicitudes de SIGLA 2.0, para pasar el origen a `web` (T81); los filtros de naviera de las tablas de kits, anuncios y certificaciones, que muestran solo el código, y las horas estimadas de T78 a T92, T94 y T95.
