# Reporte final del Sprint 5 · SIGLA 2.0 (TOS)

**Sprint:** 5 · martes 1 al viernes 4 de diciembre de 2026 (1 semana; la planificación fue el martes 1).
**Fecha del reporte:** viernes 4 de diciembre de 2026.
**Fuente:** `docs/sprint-5.md`, `docs/product-backlog.md`, `.ai/rules/` y los PR #139 a #161 de GitHub.
**Estado:** sprint cerrado por el usuario el 2026-12-04. Las observaciones de la sección 9 y los acuerdos propuestos se confirman con el Scrum Master al planificar el Sprint 6.

## 1. Resumen

| Indicador | Resultado |
| --- | --- |
| Tareas del sprint | 19 de 19 terminadas (100 %) |
| Horas estimadas del compromiso | 7.25 h al planificar, 10.25 h cuando el usuario subió T98 y T101; todas terminadas |
| Horas estimadas terminadas en total | 28.75 h (compromiso 10.25 h y 18.5 h agregadas durante el sprint) |
| Horas reales registradas | Unas 8.3 h, en 15 de las 19 tareas (sección 5) |
| Capacidad del sprint | 30 h, unas 28 h para tareas (103 % usado) |
| Historias entregadas | 9 nuevas: H43, H44, H45, H46, H47, H48, H49, H50 y H51, más 6 correcciones y mejoras |
| Historias aprobadas en el sprint | H43 (2026-12-01), H44 a H49 (2026-12-02), H50 (2026-12-03) y H51 (2026-12-04) |
| Historias descartadas | Ninguna |
| Historias pendientes del sprint | Ninguna |
| PR del sprint | 23 (#139 a #161), todos mergeados |
| Pruebas automáticas | 809 pasan al cierre (10 se saltan desde antes); eran 658 el 2026-12-01, con T101 |

## 2. Resultado frente al Sprint Goal

Sprint Goal: guardar las fotos de la app en el S3 de SILO, con su plazo de retención; dejar cómodo el inicio de sesión en el celular, y dejar armadas y aprobadas las historias de E10 que faltan para construirlas.

**Resultado: cumplido, y se fue más allá.** El compromiso quedó terminado el jueves 3, con T103. Las historias de E10 no solo se armaron y aprobaron: el usuario las sumó al sprint y se construyeron todas (H44 a H50), más H51 el viernes. Con eso E10 quedó cerrada.

| Parte del objetivo | Resultado | Tareas |
| --- | --- | --- |
| Fotos en el S3 de SILO | Cumplido, probado en producción el 2026-12-01 | T99, T105, T106 |
| Plazo de retención de las fotos | Cumplido | T100, T101 |
| Inicio de sesión cómodo en el celular | Cumplido, con el carrusel de escritorio que sumó el usuario | T98 |
| Historias de E10 armadas y aprobadas | Cumplido el 2026-12-02 (H44 a H49), y después construidas | T102, T107 a T114, T116 |

El colega del equipo hizo T98, T103, T111 y T115, en sus ramas y en paralelo; el resto lo trabajó el usuario con Claude Code.

## 3. Historias

| Historia | Épica | Estado | Tarea | PR |
| --- | --- | --- | --- | --- |
| H43 · Retención de fotos | E1 | Entregada | T100, T101 | #144, #145 |
| H44 · Despachar el kit con su candado | E10 | Entregada (sumada el 2026-12-02) | T107 | #150 |
| H45 · Instalar y retirar el candado | E10 | Entregada (sumada el 2026-12-02) | T108 | #153 |
| H47 · Mantenimiento de un candado | E10 | Entregada (sumada el 2026-12-02) | T109 | #154 |
| H46 · Confirmar el retorno de un candado | E10 | Entregada (sumada el 2026-12-02) | T110 | #155 |
| H48 · Reasignar un candado | E10 | Entregada (sumada el 2026-12-03) | T112 | #157 |
| H49 · Consultar los candados, sus movimientos y sus hitos | E10 | Entregada (sumada el 2026-12-03) | T113 | #158 |
| H50 · Reporte GPS del candado en la certificación | E10 | Entregada (sumada el 2026-12-03) | T114 | #159 |
| H51 · Ver en el mapa el candado de una asignación | E10 | Entregada (urgente, del 2026-12-04) | T116 | #161 |

H44 a H49 se armaron en T102 (PR #148), con sus diseños en la página E10 del lienzo.

**Correcciones y mejoras**

| Corrección o mejora | Historias | Tarea | PR |
| --- | --- | --- | --- |
| Inicio de sesión más ancho en el celular y carrusel de fotos del patio en escritorio | H01, plantilla de acceso | T98 | #147 |
| Fotos de la operación en el S3 de SILO | H18, H34, H35, H38, H40 y otras | T99 | #140 |
| El sistema vuelve a levantar desde cero | H33, T93 | T104 | #139 |
| Subida de fotos a SILO: probada en producción, sin cambios | T99 | T105 | #142 |
| El SDK de AWS solo con S3, para que el deploy no se quede sin memoria | T99 | T106 | #141 |
| La sección «Candado satelital y sello» en el catálogo | H33 | T111 | #152 |
| Revisiones a 390 px del Sprint 4 | H34, H39, H40 | T103 | #156 |
| Las marcas de verificación del checkpoint se ven al instante | H34 | T115 | #160 |

**Avance del Product Backlog.** Ya están entregadas 49 historias: las 40 de los Sprints 1 a 4 y las 9 de este sprint. Del Product Goal solo queda H24 (roles y permisos), sin aprobar.

Épicas cerradas en el sprint: E10 (H39, H40, H42 y H44 a H51; H41 descartada). Todas las épicas están construidas; solo falta H24 de E1.

## 4. Tareas

| ID | Tarea | Bloque | Horas estimadas | Horas reales | Terminada | PR |
| --- | --- | --- | --- | --- | --- | --- |
| T98 | Inicio de sesión en el celular y carrusel | Compromiso (subida de 0.75 a 2.75 h) | 2.75 | 3 | 2026-12-01 | #147 |
| T99 | Fotos en el S3 de SILO | Compromiso | 2 | 0.35 | 2026-12-01 | #140 |
| T100 | Aprobar H43 | Compromiso | 0.5 | — | 2026-12-01 | #144 |
| T101 | H43 · Retención de fotos | Compromiso (subida de 1.5 a 2.5 h) | 2.5 | 0.3 | 2026-12-01 | #145 |
| T104 | Corrección: levantar desde cero | Agregada el 2026-12-01 | 0.25 | 0.2 | 2026-12-01 | #139 |
| T105 | Subida más rápida a SILO | Agregada el 2026-12-01 | 1.5 | 0 (la prueba la hizo el usuario) | 2026-12-01 | #142 |
| T106 | Corrección: SDK de AWS solo con S3 | Agregada el 2026-12-01 | 0.25 | 0.25 | 2026-12-01 | #141 |
| T102 | Armar y aprobar las historias de E10 | Compromiso | 2 | — | 2026-12-02 | #148 |
| T107 | H44 · Candado en el despacho | Agregada el 2026-12-02 | 3 | 0.45 | 2026-12-02 | #150 |
| T108 | H45 · Instalar y retirar | Agregada el 2026-12-02 | 1.5 | 0.15 | 2026-12-02 | #153 |
| T111 | Corrección: «Candado satelital y sello» | Agregada el 2026-12-02 | 0.5 | 0.25 | 2026-12-02 | #152 |
| T109 | H47 · Mantenimiento | Agregada el 2026-12-02 | 1 | 0.35 | 2026-12-02 | #154 |
| T110 | H46 · Retorno | Agregada el 2026-12-02 | 1 | 0.3 | 2026-12-03 | #155 |
| T103 | Revisiones a 390 px | Compromiso | 0.5 | — | 2026-12-03 | #156 |
| T112 | H48 · Reasignación | Agregada el 2026-12-03 | 1 | 0.15 | 2026-12-03 | #157 |
| T113 | H49 · Consultar los candados | Agregada el 2026-12-03 | 2 | 0.6 | 2026-12-03 | #158 |
| T114 | H50 · Reporte GPS | Agregada el 2026-12-03 | 4 | 0.75 | 2026-12-03 | #159 |
| T115 | Mejora: marcas al instante | Agregada el 2026-12-03 | 0.5 | 0.5 | 2026-12-03 | #160 |
| T116 | H51 · Candado en el mapa | Agregada el 2026-12-04 (urgente) | 2 | 0.7 | 2026-12-04 | #161 |

T106 no anotó sus horas reales: es un solo commit, 15 minutos después del merge de T99, y así se cuenta. T115 no anotó el número de su PR; se agregó al cerrar el sprint.

Otros PR del sprint, sin tarea propia: #143 (claves de GPS y de SILO en `.env.example` y la rule de fotos en el S3), #146 (marca de T101), #149 (H44 sumada al sprint) y #151 (H45, H47 y H46 sumadas al sprint).

## 5. Horas estimadas contra reales

| Grupo | Tareas | Estimadas | Reales |
| --- | --- | --- | --- |
| Con horas reales | 15 tareas | 24.25 h | unas 8.3 h |
| Sin horas reales (aprobaciones, revisión a 390 px y la prueba de T105) | T100, T102, T103, T105 | 4.5 h | sin medir |
| **Total** | 19 tareas | **28.75 h** | — |

En las tareas medidas, las horas reales son **un tercio** de las estimadas (8.3 de 24.25 h, 34 %), igual que en el Sprint 3 y por debajo del 45 % del Sprint 4.

**Ojo con esta lectura.**
- Las historias de E10 (T107 a T114 y T116) llevaron 3.45 h reales en 15.5 h estimadas (22 %). Es la mayor diferencia del sprint, aunque las estimaciones ya habían bajado por el acuerdo 1.
- T98 fue la única que llevó más de lo estimado (3 h frente a 2.75 h): limpiar los logos de las fotos del carrusel y aprobar su diseño tomó más que la construcción.
- Las horas de Claude Code se cuentan desde la rama hasta el último commit de la construcción. No incluyen el diseño en el lienzo antes de la rama, las preguntas para cerrar suposiciones ni la prueba del usuario. En H50, la evaluación de 24HM fue antes de la rama.
- T100 y T102, que armaron 7 historias con sus diseños, no tienen horas reales: es trabajo de conversación y lienzo, sin commits que lo marquen.

Tres sprints seguidos con datos apuntan a lo mismo: las estimaciones de las construcciones de Claude Code siguen altas, y lo que no se mide es el trabajo previo (preguntas, diseño y prueba).

## 6. Avance por día

| Día | Horas estimadas terminadas | Acumulado |
| --- | --- | --- |
| Martes 1 | 9.75 | 9.75 |
| Miércoles 2 | 8 | 17.75 |
| Jueves 3 | 9 | 26.75 |
| Viernes 4 | 2 | 28.75 |

El compromiso quedó terminado el jueves 3, con T103. Por primera vez el último día fue el más liviano: entró solo H51, una historia chica de una épica abierta, marcada urgente (acuerdo 4).

## 7. Cambios de alcance durante el sprint

- **Martes 1.**
  - El usuario aprobó el plan (7.25 h), con 20.75 h de margen para lo que saliera de T102 y T103.
  - Subió T98 de 0.75 h a 2.75 h, al sumar el carrusel de escritorio, y T101 de 1.5 h a 2.5 h, al aprobar H43.
  - Se sumaron T104 (encontrada al hacer el merge del plan), T105 (al ver que una foto tardaba 5 s en subir a SILO) y T106 (al fallar el deploy de T99).
- **Miércoles 2.**
  - Al cerrar T102, el usuario sumó H44 (T107) y, después, H45, H47 y H46 (T108 a T110), para que el candado complete su ciclo y `main` se pueda desplegar.
  - Se sumó T111, al ver que en producción faltaba la sección «Candado satelital y sello».
- **Jueves 3.** El usuario sumó H48 (T112), H49 (T113), H50 (T114, una historia nueva) y T115, las marcas al instante.
- **Viernes 4, último día.** El usuario sumó H51 (T116), marcada urgente por el Scrum Master. El plan se pasó 0.75 h de la capacidad, y el usuario lo aceptó.

Con eso el sprint sumó 28.75 h estimadas contra unas 28 h de capacidad para tareas (103 %). A diferencia de los Sprints 2 a 4, el plan dejó margen para el trabajo agregado, y el margen se usó casi entero en construir E10.

## 8. Decisiones tomadas en el sprint

- **Fotos.**
  - Las fotos de la operación, con sus miniaturas, se guardan en el S3 de SILO a través de `PhotoStorage`. Siguen privadas y se ven a través de SIGLA, sin enlaces de SILO. Se parte de cero: las del disco local no se mueven. El logo y las fotos de perfil siguen en el disco `public` (T99).
  - El SDK de AWS se instala solo con S3, para que el deploy no se quede sin memoria (T106).
  - La subida a SILO quedó como está: en producción anduvo bien y no hizo falta mejorarla (T105).
  - El plazo de retención es un dato de la empresa, en días, de 360 como mínimo; vacío vale 730. `photos:purge-expired` borra las vencidas cada día a las 3:00 a. m., y en su lugar se ve «Foto vencida», en la pantalla y en el PDF (H43).
- **Acceso.** En el celular, los campos ocupan el ancho con el margen de 16 px. En escritorio, desde 1024 px, detrás de la tarjeta rota un carrusel de 5 fotos del patio; en el celular no se descarga ninguna (T98).
- **Candados GPS (E10).**
  - El candado es obligatorio por cada kit en el despacho masivo, y se ve en el PDF del despacho, la asignación y el detalle de la certificación (H44).
  - La instalación y el retiro tienen su botón opcional y se asumen al cerrar la certificación y el checkpoint (H45). El retorno a bodega pasa por Retirados y se confirma a Disponible o En mantenimiento (H46). El mantenimiento lleva su retorno previsto y la marca «Atrasado» (H47).
  - Un candado Despachado o Instalado se puede reasignar, con motivo, y el que sale va a Retirados con el origen «Reasignación» (H48).
  - La consulta tiene Inventario, Retirados y Movimientos, y una ficha con el recorrido del candado (H49).
  - El reporte GPS cubre de la instalación al retiro, sin repetir la consulta sola. Un candado quieto reporta cada 62 minutos, así que un viaje corto puede salir «Sin datos» (H50).
  - El mapa usa Leaflet con OpenStreetMap y una clase reutilizable, `MapView`. El servidor pide la posición a 24HM cada 60 s por HTTP, sin WebSocket, solo con el candado en uso, y guarda la última posición (H51).
- **Checkpoint.** Las marcas de verificación se ven al instante con Alpine y se guardan en segundo plano; las demás acciones siguen esperando al servidor (T115). La sección «Candado satelital y sello» entra al catálogo con una migración (T111).
- **Paquetes nuevos, aprobados por el usuario:** `league/flysystem-aws-s3-v3` (T99) y `leaflet` (T116).
- **Rules nuevas:** fotos de evidencia en el S3 de SILO (T99); menú desplegable con cuatro o más acciones de fila (H47); tablas que crecen con el tiempo, con Desde y Hasta y 30 días al abrir (H49).

## 9. Retrospectiva

Para conversar con el Scrum Master. Son lecturas de los datos; la retrospectiva la decide el equipo.

### 9.1 Observaciones

**Lo que funcionó**
- **Sprint Goal y compromiso:** cumplidos el jueves 3. E10 quedó cerrada, y todas las épicas del Product Goal están construidas salvo H24.
- **Capacidad con todo el equipo (acuerdo 1):** con 30 h, el plan dejó margen y el sprint terminó al 103 % de la capacidad, frente al 306 % del Sprint 4.
- **El último día, liviano (acuerdo 4):** el viernes entró solo H51, chica y de una épica abierta.
- **Tareas sumadas en `main` primero (acuerdo 2):** desde el miércoles, cada historia nueva se sumó al sprint en `main` antes de su rama (#149, #151).
- **Lo que sale al probar (acuerdo 5):** T104, T105 y T106 se anotaron como tareas propias antes de construirse.
- **Historias armadas antes de construir:** las 9 historias nuevas cerraron sus suposiciones y aprobaron su diseño en el lienzo antes de su rama.
- **Pruebas:** la suite pasó de 658 a 809 pruebas en cuatro días, con Pint y Larastan en cada PR.

**Lo que se puede mejorar**
- **Números de tarea que chocan, otra vez.** T111 se anotó primero como T107, número que H44 ya tenía en `main` (#149). La rama y sus primeros commits quedaron con el número viejo. Pasó el martes, antes de que el acuerdo 2 se aplicara siempre.
- **Marcas fuera de su PR (acuerdo 3).** El martes, T99, T100, T101 y T106 anotaron su marca en otro PR (#141, #142, #145, #146), porque su PR se fusionó antes. Desde el miércoles las marcas fueron en su PR, pero T115 quedó sin el número del suyo.
- **Cambios al probar dentro de la historia.** El filtro Desde y Hasta de H49, el modal más grande de H51 y lo que el usuario sumó a H45 salieron al probar o al construir, y se hicieron en la misma rama, sin tarea propia. Fueron chicos, pero el acuerdo 5 pide anotarlos aparte.
- **Trabajo sin medir.** T100, T102 y T103 no tienen horas reales, y en las construcciones no se cuenta el tiempo antes de la rama (preguntas, lienzo) ni la prueba del usuario.
- **Pendientes de producción.** El cPanel todavía no tiene el cron de `schedule:run` (dicho por el usuario el 2026-12-01): sin él, `photos:purge-expired` no corre solo. Además, el deploy de T99 falló una vez por memoria (T106).
- **Una frase sin confirmar.** En T107 dice que «el usuario probó» H44, y el usuario no lo confirmó.

### 9.2 Acuerdos propuestos para el Sprint 6

Por confirmar con el Scrum Master.

1. **Medir el trabajo previo.** Anotar la hora de inicio cuando empiezan las preguntas de una historia, no solo cuando se crea la rama, para que las horas reales incluyan las suposiciones y el lienzo.
2. **Seguir bajando las estimaciones de construcción.** Las de E10 llevaron una quinta parte de lo estimado. Para una historia ya aprobada y con diseño, estimar la construcción en la mitad de lo que se venía estimando, y estimar aparte el armado y el diseño.
3. **Lo que sale al probar, siempre como tarea.** Mantener el acuerdo 5 también para los cambios chicos de la prueba: una línea en el sprint, en la misma rama, con sus horas.
4. **El número del PR en la marca, antes del merge.** Mantener el acuerdo 3 y revisar, antes de pedir el merge, que la marca lleve el número de su PR.
5. **Pendientes de producción en el sprint.** Lo que hay que hacer en el servidor (el cron, una migración especial o datos iniciales) se anota como tarea del sprint, para que no quede solo en una conversación.

## 10. Lo que pasa al Sprint 6

El usuario adelantó el 2026-12-04 que el Sprint 6 lleva roles y permisos, el manual y los ajustes que salgan del Sprint 5.

**Para armar y construir**
- **H24 · Roles y permisos:** sin aprobar. Antes de construir hay que cerrar sus suposiciones: si va un rol por usuario; qué rol anula asignaciones (H32) y descarta dispositivos (T65); el permiso especial para reabrir inspecciones (daily del 2026-11-27); quién cambia la retención de fotos (H43), y quién usa cada acción de E10 (despachar con candado, reasignar, mantenimiento, retorno, reporte GPS y mapa).
- **Manual de SIGLA 2.0:** no tiene historia todavía. Falta decidir:
  - para quién es (por rol, o uno solo);
  - en qué formato (un PDF, páginas dentro de la app o un documento aparte);
  - qué módulos cubre;
  - si lleva capturas de pantalla.
  Si va por rol, conviene hacerlo después de H24.
- **Ajustes del Sprint 5:** lo que salga de la Review, más estos pendientes:
  - el cron de `schedule:run` en el cPanel, para que corra `photos:purge-expired`;
  - adaptar a la rule de tablas que crecen con el tiempo las tablas que ya existen (Asignaciones, Checkpoints, Despachos de kits y a granel, Kits y Anuncios), cuidando los pendientes de más de 30 días; el usuario no lo ha decidido;
  - confirmar si el usuario probó H44 (T107).

**Ideas para después, sin historia**
- Ver en el mapa el recorrido de una asignación terminada, con `MapView` (H51 dejó lista la clase).
- El diseño del dashboard y de los reportes gerenciales (daily del 2026-11-27).

**Por decidir**
- Si las dos correcciones que salieron al probar T93 (hora de Lima y fotos del checkpoint, unas 1.75 h) se anotan como tareas aparte.
- Lo que falta del documento «Proceso de certificación de contenedores»: la cantidad de fotos por ítem, las fotos extra al final de cada inspección, las cintas numeradas y los tipos de dispositivo que nombra y aún no existen (bolsa de seguridad, precinto GPS y precintos de vacío).
- El módulo de solicitudes de SIGLA 2.0, para pasar el origen a `web` (T81).
- Las horas estimadas de T78 a T92, T94 y T95 (Sprint 4) fueron propuesta de Claude Code; no todas tienen la aprobación del usuario anotada.

**Abiertas desde antes**
- Los filtros de naviera de las tablas de kits, anuncios y certificaciones, que muestran solo el código (fuera de T84).
- Licencia de la plantilla de ThemeForest: revisar qué permite antes de usarla como referencia en producción. Arrastrada del Sprint 1.
- Al terminar la prueba con el cliente: correr `migrate:fresh` en producción y solo los seeders necesarios (T57, y la decisión de partir de cero de T76 y T78). Las fotos que queden en el disco local no se migran (T99), y antes del primer despacho debe haber candados Disponibles en cada sucursal (H44).
