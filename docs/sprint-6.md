# Sprint 6 · SIGLA 2.0 (TOS)

**Estado:** propuesta del 2026-12-07, por aprobar por el Scrum Master.
**Fechas:** lunes 7 al viernes 11 de diciembre de 2026 (1 semana; la planificación es el lunes 7).
**Capacidad:** 30 horas en total (10 del Scrum Master, 10 del asistente desarrollador y 10 del colega), como en el Sprint 5 (confirmada por el usuario el 2026-12-07). Unas 2 horas se reservan para los eventos del sprint; quedan unas 28 para tareas.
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

## Sprint Goal (propuesto)
Que cada usuario vea y use solo lo que le corresponde a su rol, con lo que se cierra el Product Goal; tener el manual de SIGLA 2.0 para quienes lo usan, y cerrar los ajustes que dejó el Sprint 5.

## Historias y trabajo del sprint
- **H24 · Roles y permisos:** cerrar sus suposiciones, aprobar su diseño y construirla (T117 y T118).
- **Roles en producción:** asignar el rol a cada usuario real y probar con uno de cada rol (T119).
- **Manual de SIGLA 2.0:** una historia nueva, H52, que armar, aprobar y construir (T120 y T121).
- **Ajustes del Sprint 5:** el cron de las tareas programadas en el cPanel (T122) y las tablas que ya existen con Desde y Hasta (T123).

## Acuerdos de la retrospectiva del Sprint 5
Propuestos en `docs/sprint-5-report.md` (sección 9.2). Por confirmar con el Scrum Master al aprobar este plan.
1. **Medir el trabajo previo.** Anotar la hora de inicio cuando empiezan las preguntas de una historia, no solo cuando se crea la rama.
2. **Seguir bajando las estimaciones de construcción.** Para una historia ya aprobada y con diseño, estimar la construcción en la mitad de lo que se venía estimando, y estimar aparte el armado y el diseño.
3. **Lo que sale al probar, siempre como tarea.** También los cambios chicos de la prueba: una línea en el sprint, en la misma rama, con sus horas.
4. **El número del PR en la marca, antes del merge.**
5. **Pendientes de producción en el sprint.** Lo que hay que hacer en el servidor se anota como tarea.

Siguen vigentes los acuerdos del Sprint 4 (tareas sumadas en `main` primero, la marca en el mismo PR y nada de épicas nuevas el último día).

## Tareas
Marca de avance: `[ ]` pendiente, `[x]` terminada. Las tareas siguen desde T117. Las horas son una propuesta de Claude Code, ya con el acuerdo 2 propuesto.

### Roles y permisos (H24)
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
- [ ] **T120** · Armar y aprobar H52 · Manual de SIGLA 2.0. Cerrar con el usuario:
  - para quién es: uno solo o uno por rol;
  - en qué formato: un PDF, páginas de ayuda dentro de SIGLA o un documento aparte;
  - qué módulos y procesos cubre (lotes y kits, certificación, checkpoint, candados GPS, maestros y administración);
  - si lleva capturas de pantalla, de qué tamaño de pantalla, y con qué datos de ejemplo;
  - quién lo mantiene cuando cambie una pantalla.

  Si el formato es una pantalla dentro de SIGLA, su diseño va al lienzo. Quién: Scrum Master con Claude Code. 0.5 h. Frena a T121.
- [ ] **T121** · H52 · Manual de SIGLA 2.0. Escribir lo aprobado en T120. Si va por rol, empieza con T118 cerrada, para que cada rol vea solo lo suyo. Quién: Claude Code. 4 h (por confirmar en T120: depende del formato y de las capturas).

### Ajustes del Sprint 5 (`docs/sprint-5-report.md`, sección 10)
- [ ] **T122** · Producción · Cron de las tareas programadas. El cPanel todavía no tiene el cron de `schedule:run`, así que `photos:purge-expired` (H43) no corre solo. Claude Code da la línea del cron, con el PHP de cPanel y la carpeta `current`; el usuario la agrega y comprueba que corre. Quién: Scrum Master con Claude Code. 0.25 h.
- [ ] **T123** · Tablas que crecen con el tiempo. Pasar a la rule (Desde y Hasta, con los últimos 30 días al abrir) las tablas que ya existen: Asignaciones, Checkpoints, Despachos de kits y a granel, Kits y Anuncios. Primero el usuario decide si se hace y cómo se ven los pendientes de más de 30 días; Retirados queda sin corte. Si no se hace, se descarta. Quién: Claude Code. 2 h.

## Total estimado
| Bloque | Tareas | Horas |
| --- | --- | --- |
| Roles y permisos (H24) | T117, T118, T119 | 6 h |
| Manual de SIGLA 2.0 (H52) | T120, T121 | 4.5 h |
| Ajustes del Sprint 5 | T122, T123 | 2.25 h |
| **Total** | | **12.75 h** |

Capacidad para tareas: unas 28 h. El plan deja unas 15.25 h de margen para lo que salga de la Review del Sprint 5, de la prueba de los roles en producción y de los pedidos del sprint.

## Orden de trabajo
Ninguna tarea espera un merge. Lo que frena el trabajo son las decisiones de T117, T120 y T123.

| Orden | Tarea | Rama | Parte de | Espera |
| --- | --- | --- | --- | --- |
| 1 | T117 · Aprobar H24 | `docs/T117-roles-permisos` | `main` | nada |
| 2 | T118 · H24 · Roles y permisos | `feature/H24-roles-permisos` | `main` | T117 y diseño aprobado |
| 3 | T119 · Roles en producción | — | — | T118 desplegada |
| — | T120 · Aprobar H52 | `docs/T120-manual` | `main` | nada |
| — | T121 · H52 · Manual | `docs/H52-manual` o `feature/H52-manual` | `main` | T120; T118 si va por rol |
| — | T122 · Cron en el cPanel | — | — | nada |
| — | T123 · Tablas con Desde y Hasta | `fix/T123-tablas-desde-hasta` | `main` | decisión del usuario |

- **Orden de merge:** este plan después del reporte del Sprint 5 (rama `docs/sprint-5-report`), porque parte de ella.
- **Viernes:** Sprint Review y Retrospectiva; reporte en `docs/sprint-6-report.md`, con las horas estimadas y las reales de cada tarea.

## Impedimentos y dependencias
- **H24 toca todas las pantallas.** Cada pantalla y acción pasa a validar el rol, así que las ramas que estén abiertas mientras se construye T118 tienen que sumar su permiso antes del merge.
- **Nadie queda fuera.** Al desplegar T118, el usuario admin de producción debe tener el rol admin; si no, nadie puede asignar roles. T118 lo deja en su migración de datos.
- **El manual depende de H24** si va por rol, y de pantallas estables: si una pantalla cambia después, su parte del manual se actualiza.
- **Acceso al cPanel:** T122 la hace el usuario; Claude Code no tiene acceso al servidor.

## Incertidumbres
- Licencia de la plantilla de ThemeForest: revisar qué permite antes de usarla como referencia en producción. Arrastrada del Sprint 1.
- Al terminar la prueba con el cliente: correr `migrate:fresh` en producción y solo los seeders necesarios (T57, y la decisión de partir de cero de T76 y T78). Con H24, los roles y permisos tienen que quedar también después de un `migrate:fresh`. Antes del primer despacho debe haber candados Disponibles en cada sucursal (H44).
- El documento «Proceso de certificación de contenedores»: falta decidir la cantidad de fotos por ítem, las fotos extra al final de cada inspección, las cintas numeradas y los tipos de dispositivo que nombra y aún no existen (bolsa de seguridad, precinto GPS y precintos de vacío).

## Temas a resolver durante el sprint
- Aprobar este plan y los acuerdos de la retrospectiva del Sprint 5. (La capacidad la confirmó el usuario el 2026-12-07.)
- **Definition of Done.** Su punto 1.3 dice que hasta culminar E6 no se validan roles. Con H24 en `main`, toda historia nueva tendría que validar el rol de cada pantalla y acción. Propuesta: actualizar ese punto al cerrar T118; lo decide el usuario.
- Confirmar si el usuario probó H44 (T107 en `docs/sprint-5.md` dice que sí, sin confirmar).
- Registrar las horas reales de cada tarea, también el trabajo previo a la rama (acuerdo 1 propuesto).
- Pendientes que no entran como tarea: si las dos correcciones que salieron al probar T93 se anotan aparte; el diseño del dashboard y de los reportes gerenciales; el recorrido de una asignación terminada en el mapa (idea de H51); el módulo de solicitudes de SIGLA 2.0, para pasar el origen a `web` (T81); los filtros de naviera de las tablas de kits, anuncios y certificaciones, que muestran solo el código, y las horas estimadas de T78 a T92, T94 y T95.
