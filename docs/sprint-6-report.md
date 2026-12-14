# Reporte final del Sprint 6 · SIGLA 2.0 (TOS)

**Sprint:** 6 · lunes 7 al viernes 11 de diciembre de 2026 (1 semana, con 3 días hábiles: el martes 8 y el miércoles 9 fueron feriados).
**Fecha del reporte:** viernes 11 de diciembre de 2026.
**Fuente:** `docs/sprint-6.md`, `docs/product-backlog.md`, `docs/definition-of-done.md`, `.ai/rules/`, el historial de git y los PR #162 a #172 de GitHub.
**Estado:** sprint cerrado por el usuario el 2026-12-11. Las observaciones de la sección 9 y los acuerdos propuestos se confirman con el Scrum Master al planificar el Sprint 7.

## 1. Resumen

| Indicador | Resultado |
| --- | --- |
| Tareas del sprint | 9 de 11 terminadas (82 %); T119 y T123 quedan abiertas y pasan al Sprint 7 |
| Tareas que el usuario pasó al Sprint 7 durante el sprint | T120 y T121 (el manual) y T122 (el cron), el 2026-12-11 |
| Horas estimadas en el sprint | 29 h (33.75 h planificadas, menos 4.75 h que pasaron al Sprint 7) |
| Horas estimadas terminadas | 26.5 h de 29 h (91 %) |
| Horas reales registradas | Unas 3.45 h, en las tareas de Claude Code (sección 5); las del colega del equipo no se midieron |
| Capacidad del sprint | 24 h, unas 22 h para tareas (120 % usado con lo terminado) |
| Historias entregadas | 5 nuevas: H53, H24, H55, H56 y H54, más el tamaño de letra en escritorio (T130) |
| Historias aprobadas en el sprint | H53 (2026-12-07), H24 (2026-12-10 y 2026-12-11) y H54 a H56 (2026-12-11) |
| Historias descartadas | La alerta de batería baja (primer H54), quitada el 2026-12-10 antes de entrar al backlog |
| Historias pendientes del sprint | Ninguna; quedan T119 (roles en producción) y T123 (tablas con Desde y Hasta) |
| PR del sprint | 11 (#162 a #172), todos mergeados; #165 es de Dependabot |
| Pruebas automáticas | 862 al cierre: 852 pasan y 10 se saltan desde antes, sin fallas; eran 809 al cierre del Sprint 5 |

## 2. Resultado frente al Sprint Goal

Sprint Goal: que cada usuario vea y use solo lo que le corresponde a su rol, con lo que se cierra el Product Goal; cuidar mejor los candados GPS con su reserva; tener el manual de SIGLA 2.0 para quienes lo usan, y cerrar los ajustes que dejó el Sprint 5.

**Resultado: cumplido en parte.** Roles y permisos y la reserva de candados quedaron en `main`, y con H24 todas las historias del Product Goal están construidas. El manual y el cron pasaron al Sprint 7 por decisión del usuario, para hacer en su lugar el módulo de reportes y el dashboard (E11), que no estaba en el objetivo. T123 quedó sin decisión.

| Parte del objetivo | Resultado | Tareas |
| --- | --- | --- |
| Cada usuario ve y usa solo lo de su rol | Construido y en `main` (PR #171); falta asignar los roles en producción | T117, T118 (hechas), T119 (abierta) |
| Cerrar el Product Goal | Todas sus historias están construidas | T118 |
| Reservar un candado GPS | Cumplido | T124, T125 |
| Manual de SIGLA 2.0 | Pasa al Sprint 7 (decisión del usuario del 2026-12-11) | T120, T121 |
| Ajustes del Sprint 5 | El cron pasa al Sprint 7; las tablas con Desde y Hasta quedan sin decisión | T122, T123 |
| Fuera del objetivo, sumado en el sprint | Módulo de reportes y dashboard (E11) y tamaño de letra en escritorio | T129, T130, T131 a T133 |

El colega del equipo hizo T117, T118 y la construcción de T125, más el diseño de H53 en T124. El resto lo trabajó el usuario con Claude Code.

## 3. Historias

| Historia | Épica | Estado | Tarea | PR |
| --- | --- | --- | --- | --- |
| H53 · Reservar un candado | E10 | Entregada (pedida al planificar, el 2026-12-07) | T124, T125 | #163, #164, #166 |
| H24 · Roles y permisos | E1 | Entregada; falta asignar los roles en producción (T119) | T117, T118 | #169, #171 |
| H55 · Reporte de certificaciones | E11 | Entregada (sumada el 2026-12-11) | T131 | #172 |
| H56 · Reporte de despachos de kits | E11 | Entregada (sumada el 2026-12-11) | T132 | #172 |
| H54 · Dashboard de Inicio | E11 | Entregada (sumada el 2026-12-11) | T133 | #172 |

E11 se armó en T129 (PR #170), con sus diseños en la página «E11 · Reportes y dashboard» del lienzo. Sus tres historias van en un solo PR, porque sus ramas iban una sobre otra y se adaptaron juntas a H24, que entró a `main` ese mismo día.

**Correcciones y mejoras**

| Corrección o mejora | Historias | Tarea | PR |
| --- | --- | --- | --- |
| Letra más chica en escritorio, desde 1024 px (propuesta A) | Identidad visual, todas las pantallas | T130 | #168 |
| Revisión de 24HM para la alerta de batería baja, antes de quitarla | H42 | T126 (quitada) | #162 |

**Avance del Product Backlog.** Ya están entregadas 54 historias: las 49 de los Sprints 1 a 5 y las 5 de este sprint. Todas las historias del Product Goal están construidas; para usarlo en producción con roles falta T119.

Épicas cerradas en el sprint: E1 (con H24) y E11 (H54 a H56). E10 suma H53.

## 4. Tareas

| ID | Tarea | Bloque | Horas estimadas | Horas reales | Terminada | PR |
| --- | --- | --- | --- | --- | --- | --- |
| T124 | Armar y aprobar H53 | Pedido del 2026-12-07 | 0.5 | unas 0.35 (preguntas con Claude Code); el diseño del colega, sin medir | 2026-12-07 | #163, #164 |
| T125 | H53 · Reservar un candado | Pedido del 2026-12-07 | 1.5 | sin medir | 2026-12-10 | #166 |
| T130 | Tamaño de letra en escritorio | Pedido del 2026-12-10 | 1.5 | unas 0.5 | 2026-12-10 | #168 |
| T117 | Armar y aprobar H24 | Roles y permisos | 1.5 | sin medir | 2026-12-11 | #169 |
| T118 | H24 · Roles y permisos | Roles y permisos (subida de 4 a 7 h) | 7 | sin medir | 2026-12-11 | #171 |
| T129 | Módulo de reportes | Pedido del 2026-12-07 (subida de 2 a 4 h) | 4 | unas 1.2 | 2026-12-11 | #170 |
| T131 | H55 · Reporte de certificaciones | Sumada el 2026-12-11 | 4 | unas 1.75 entre las tres | 2026-12-11 | #172 |
| T132 | H56 · Reporte de despachos de kits | Sumada el 2026-12-11 | 2.5 | (con T131) | 2026-12-11 | #172 |
| T133 | H54 · Dashboard de Inicio | Sumada el 2026-12-11 | 4 | (con T131) | 2026-12-11 | #172 |
| T119 | Roles en producción | Roles y permisos | 0.5 | — | Abierta: espera el despliegue de T118 | — |
| T123 | Tablas con Desde y Hasta | Ajustes del Sprint 5 | 2 | — | Abierta: sin decisión del usuario | — |
| T122 | Cron en el cPanel | Ajustes del Sprint 5 | 0.25 | — | Pasó al Sprint 7 el 2026-12-11 | — |
| T120 | Armar y aprobar H52 · Manual | Manual | 0.5 | — | Pasó al Sprint 7 el 2026-12-11 | — |
| T121 | H52 · Manual | Manual | 4 | — | Pasó al Sprint 7 el 2026-12-11 | — |

T126 (revisión de 24HM, unas 0.25 h reales, PR #162) se hizo el 2026-12-07 y salió del sprint el 2026-12-10 con la alerta de batería baja, junto con T127 y T128, que no se empezaron. No cuenta en el total.

Otros PR del sprint, sin tarea propia: #162 (el plan del sprint), #165 (Dependabot: `actions/setup-node`) y #167 (quitar la alerta de batería baja).

## 5. Horas estimadas contra reales

Las horas reales de Claude Code se cuentan desde el primer mensaje del usuario sobre la tarea, como pide el acuerdo 1: incluyen las preguntas, el lienzo y la prueba del usuario hasta su visto bueno.

| Grupo | Tareas | Estimadas | Reales |
| --- | --- | --- | --- |
| Con horas reales | T129, T130, T131 a T133 | 16 h | unas 3.45 h |
| Sin horas reales (trabajo del colega, y el diseño de H53) | T117, T118, T124, T125 | 10.5 h | sin medir |
| **Total terminado** | 9 tareas | **26.5 h** | — |

En las tareas medidas, las horas reales son **algo más de una quinta parte** de las estimadas (3.45 de 16 h, 22 %), como en las historias de E10 del Sprint 5, aunque esta vez la medida incluye el trabajo previo.

**Ojo con esta lectura.**
- E11 (T131 a T133) llevó unas 1.75 h reales en 10.5 h estimadas (17 %): de las 11:05 a las 12:51, hora de Lima, con las preguntas, la construcción de las tres historias, su adaptación a H24 y la prueba del usuario. No se pueden separar por tarea, porque se trabajaron una tras otra en la misma sesión.
- T129 llevó unas 1.2 h (de las 9:52 a las 11:03): las propuestas con ECharts y ApexCharts en el lienzo, sus correcciones, los diseños de los reportes y las suposiciones. Se estimó en 4 h al extenderla.
- T130 llevó unas 0.5 h (de las 12:22 a las 12:53 del jueves 10), con la aprobación de la propuesta A.
- El colega no anotó horas. Sus commits de H24 van del jueves 10 a las 17:23 al viernes 11 a las 11:38, pero eso no dice cuánto trabajó.

Cuatro sprints seguidos con datos apuntan a lo mismo: las estimaciones de Claude Code siguen altas, también con el acuerdo 2. Lo que no se mide ahora es el trabajo del colega.

## 6. Avance por día

| Día | Horas estimadas terminadas | Acumulado |
| --- | --- | --- |
| Lunes 7 | 0.5 | 0.5 |
| Martes 8 y miércoles 9 | feriados | 0.5 |
| Jueves 10 | 3 | 3.5 |
| Viernes 11 | 23 | 26.5 |

El viernes 11 se terminó el 87 % del sprint: H24 (8.5 h), el módulo de reportes (4 h) y E11 entera (10.5 h), que entró ese mismo día. El lunes se usó sobre todo en planificar, con dos cambios de capacidad y un reordenamiento.

## 7. Cambios de alcance durante el sprint

- **Lunes 7, al planificar.**
  - La capacidad pasó de 30 h a 24 h por los feriados del martes 8 y el miércoles 9 (8 h por día hábil).
  - El usuario sumó reservar un candado (H53, T124 y T125), la alerta de batería baja (T126 a T128) y el módulo de reportes (T129), y los puso al inicio, con H24 y el manual al final.
  - T125 pasó a un colega del equipo.
- **Jueves 10.**
  - El usuario quitó la alerta de batería baja (T126 a T128): la web de Hunter ya la tiene. T126 ya estaba hecha (PR #162).
  - Sumó T130, el tamaño de letra en escritorio.
  - T118 subió de 4 h a 7 h, al decidir el usuario que la pantalla de roles va en esa tarea.
- **Viernes 11, último día.**
  - T129 subió de 2 h a 4 h, para cerrar también el diseño del dashboard.
  - El usuario sumó E11 (T131 a T133, 10.5 h) para construirla ese mismo día, y pasó al Sprint 7 el manual (T120 y T121) y el cron (T122).
  - Por esta vez se saltaron dos acuerdos del Sprint 4, con el aviso de Claude Code y la decisión del usuario: «nada de épicas nuevas el último día» y «tareas sumadas en `main` primero».

Con eso el sprint quedó en 29 h estimadas contra unas 22 h de capacidad para tareas (132 %). La diferencia la absorbieron el colega, que hizo H24 en paralelo, y las estimaciones altas de E11.

## 8. Decisiones tomadas en el sprint

- **Candados GPS (H53).** Un candado Disponible se reserva con un motivo escrito, sin fecha de vencimiento ni destino, y se libera con otra acción, también con motivo. Reservado, no aparece en el despacho de kits ni en la reasignación, y no se puede enviar a mantenimiento, desactivar ni cambiar de sucursal hasta liberarlo. Cada reserva y su liberación quedan en sus movimientos y en la ficha.
- **Batería baja, fuera.** La web de Hunter ya tiene la alerta. 24HM no da el nivel de batería, solo `VoltajeAlimentacion` (T126). No se vuelve a proponer salvo que se pida.
- **Letra en escritorio (T130).** Desde 1024 px el texto baja a una base de 14 px (xs 11, sm 13, 2xl 22); los títulos h2 y h3 no cambian, y el celular y la tablet quedan igual. La página «Identidad visual» del lienzo tiene la escala de escritorio.
- **Roles y permisos (H24).**
  - Un rol por usuario, con cinco roles iniciales y los permisos de la planilla de la jefatura.
  - El Administrador cambia los permisos de cada rol en su pantalla, y los permisos los define el sistema. Nadie cambia su propio rol.
  - Los inspectores ven solo lo que hicieron ellos. El menú y los botones se ocultan sin permiso, y cada ruta y acción lo valida en el servidor, con una página propia de «sin permiso».
  - Los roles llegan a producción con una migración que llama al seeder, y el admin actual queda como Administrador. Cada permiso nuevo llega con su propia migración.
  - El punto 1.3 del Definition of Done ahora pide validar el permiso de cada pantalla y acción.
- **Reportes y dashboard (E11).**
  - Todo gráfico de SIGLA se hace con Apache ECharts (gratis para cualquier uso); ApexCharts se descartó porque es de pago para empresas grandes.
  - Los archivos se exportan a Excel con Laravel Excel.
  - El plazo de certificación es un dato de la empresa, de 45 minutos por defecto, en la sección «Plazos» junto a la retención de fotos.
  - Los reportes van en el grupo «Reportes» del menú, con vista previa y exportación a Excel. Entran todas las asignaciones menos las anuladas.
  - El dashboard reemplaza el Inicio para quien tiene su permiso, y abre en la sucursal del usuario con los últimos 14 días.
  - El dashboard y el reporte de certificaciones son del Administrador y el Supervisor; el de despachos de kits, también del Usuario de bodega.
- **Paquetes nuevos, aprobados por el usuario:** `spatie/laravel-permission` (T118), `maatwebsite/excel` (T131) y `echarts` (T133).
- **Rule nueva:** gráficos con Apache ECharts (T129).

## 9. Retrospectiva

Para conversar con el Scrum Master. Son lecturas de los datos; la retrospectiva la decide el equipo.

### 9.1 Observaciones

**Lo que funcionó**
- **El Product Goal, construido.** Con H24 están en `main` todas sus historias, y el sistema ya separa lo que ve cada rol.
- **Trabajo en paralelo.** El colega hizo H24 y H53 mientras el usuario y Claude Code hacían el tamaño de letra, el módulo de reportes y E11. H24 entró primero, y E11 se adaptó a sus permisos antes de su PR.
- **De la idea a `main` en un día.** E11 se revisó, se diseñó con dos propuestas de gráficos, se aprobó, se construyó y se mergeó el viernes 11, con pruebas, Pint y Larastan.
- **Elegir con el diseño a la vista.** Ver ECharts y ApexCharts en el lienzo, con los colores de SIGLA, permitió elegir la librería por cómo se ve y por su licencia.
- **Medir el trabajo previo (acuerdo 1).** En las tareas de Claude Code las horas reales cuentan desde la primera pregunta.
- **Lo de producción, anotado (acuerdo 5).** Los roles en producción (T119) y el cron (T122) son tareas del sprint, no solo conversaciones.
- **Pruebas:** la suite pasó de 809 a 862 pruebas.

**Lo que se puede mejorar**
- **El último día, otra vez cargado.** El viernes 11 se terminó el 87 % del sprint, y E11 entró ese mismo día. El acuerdo del Sprint 4 se saltó por decisión del usuario.
- **Más plan que capacidad.** El sprint llegó a 29 h contra unas 22 h. Entró igual porque las estimaciones son altas y el colega trabajó en paralelo, no porque el plan lo previera.
- **Trabajo del colega sin medir.** T117, T118 y T125 no tienen horas reales, y T118 es la tarea más grande del sprint.
- **Marcas fuera de su PR (acuerdo 4).** El número del PR de T130 entró en el PR de T129 (#170), y el de T129 en el de E11 (#172). La marca de T118 llevó primero un número equivocado y se corrigió en su PR.
- **Decisiones al probar sin tarea propia (acuerdo 3).** Las tres decisiones del usuario al probar H24 quedaron escritas en el backlog, pero no como tarea en el sprint.
- **Un número reusado.** H54 fue primero la alerta de batería baja y, desde el 2026-12-11, el dashboard. Quien lea el historial puede confundirse.
- **Pendientes que se arrastran.** T123 (tablas con Desde y Hasta) viene del Sprint 5 y llega al cierre sin decisión. El cron (T122) tampoco se hizo, y sin él `photos:purge-expired` sigue sin correr solo en producción.

### 9.2 Acuerdos propuestos para el Sprint 7

Por confirmar con el Scrum Master.

1. **El viernes, solo para cerrar.** Mantener «nada de épicas nuevas el último día». Si el usuario decide saltarlo, se anota en el sprint con su razón, como esta vez.
2. **El colega también anota sus horas.** Cada tarea lleva su hora de inicio y de fin en la nota de la marca, quien sea que la haga.
3. **Decidir los pendientes que se arrastran al planificar.** T123 se decide en el Sprint Planning del Sprint 7: se hace, con fecha, o se descarta.
4. **Un número no se reusa.** Si una historia o tarea se quita, su número queda retirado, y la nueva toma el siguiente libre.
5. **Desplegar primero.** El Sprint 7 empieza con el despliegue de H24 y E11, T119 y el cron (T122), antes de construir algo nuevo.

## 10. Lo que pasa al Sprint 7

El usuario decidió el 2026-12-11 que el manual y el cron pasan al Sprint 7.

**Tareas que pasan**
- **T119 · Roles en producción:** con H24 desplegada, asignar el rol a cada usuario real y probar con uno de cada rol. Hasta entonces, en producción los usuarios sin rol solo ven el Inicio.
- **T122 · Cron en el cPanel:** la línea de `schedule:run`, para que corra `photos:purge-expired`.
- **T120 y T121 · Manual de SIGLA 2.0 (H52):** armarlo y escribirlo. Con H24 ya en `main`, puede ir por rol.
- **T123 · Tablas con Desde y Hasta:** sin decisión del usuario; se decide al planificar o se descarta.

**Para desplegar**
- El despliegue corre las migraciones de H24 (roles, permisos y el admin actual como Administrador) y de E11 (el plazo de certificación y los permisos de los reportes).
- Después de desplegar, el Administrador y el Supervisor ven el dashboard y los reportes, y el Usuario de bodega, el reporte de despachos de kits.
- Sigue en pie lo de H50: reiniciar el worker de la cola al desplegar.

**Por decidir**
- La rama `docs/glosario-h53` del colega, con 2 commits del glosario de H53 que no están en `main` ni tienen PR.
- Lo que H24 dejó como pendiente: el DNI y el brevete en los modales de edición, en la búsqueda de conductores y trabajadores y en el PDF de la certificación (criterio 11).
- Si el usuario probó H44 (T107 en `docs/sprint-5.md` dice que sí, sin confirmar).

**Ideas para después, sin historia**
- Del dashboard y los reportes (fuera de E11): actualización en tiempo real, exportar el dashboard, metas por naviera, el checkpoint y las reinspecciones en el dashboard, comparar períodos, y los reportes en PDF, por correo o programados.
- Ver en el mapa el recorrido de una asignación terminada, con `MapView` (H51).
- La alerta de batería baja, si se vuelve a pedir.

**Abiertas desde antes**
- Si las dos correcciones que salieron al probar T93 (hora de Lima y fotos del checkpoint) se anotan como tareas aparte.
- El módulo de solicitudes de SIGLA 2.0, para pasar el origen a `web` (T81).
- Los filtros de naviera de las tablas de kits, anuncios y certificaciones, que muestran solo el código (fuera de T84).
- Las horas estimadas de T78 a T92, T94 y T95 (Sprint 4), que no todas tienen la aprobación del usuario anotada.
- Lo que falta del documento «Proceso de certificación de contenedores»: la cantidad de fotos por ítem, las fotos extra al final de cada inspección, las cintas numeradas y los tipos de dispositivo que nombra y aún no existen.
- Licencia de la plantilla de ThemeForest: revisar qué permite antes de usarla como referencia en producción. Arrastrada del Sprint 1.
- Al terminar la prueba con el cliente: correr `migrate:fresh` en producción y solo los seeders necesarios (T57, T76 y T78). Con H24, los roles y permisos tienen que quedar también después de un `migrate:fresh`, y antes del primer despacho debe haber candados Disponibles en cada sucursal (H44).
