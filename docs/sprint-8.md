# Sprint 8 · SIGLA 2.0 (TOS)

**Estado:** abierto por el usuario el 2026-12-22. El Sprint Goal, las fechas, la capacidad y las horas son una propuesta de Claude Code, por confirmar.
**Fechas:** desde el martes 22 de diciembre de 2026. El cierre está por confirmar: el sprint dura 1 semana y el viernes 25 es feriado.
**Capacidad:** por confirmar.
**Unidad de estimación:** horas.
**Repositorio:** https://github.com/Cerati1998/SIGLA-TOS.git
**Lienzo de Claude Design:** https://claude.ai/artifact/3zgDe8hgTDesp32V3Shhca
**Sprint anterior:** `docs/sprint-7.md` y su reporte `docs/sprint-7-report.md`.

## Dónde quedamos
Al cierre del Sprint 7 todas sus tareas están hechas y en `main`. El 2026-12-22 el usuario contó que, al tomar fotos seguidas (una cada menos de 5 s), se pierden: de unas 20 tomadas quedan 5 o 6, y las secciones siguientes salen sin fotos.

La revisión del código de ese día encontró que las fotos esperan en una cola en la memoria del navegador (`resources/js/photo-uploads.js`), que usan la inspección (H18) y el checkpoint (H34):
- **Se traba.** Si se corta la red al pedir el permiso de subida o al confirmarla, Livewire no avisa del error y la cola espera sin fin. En una simulación con 20 fotos y un corte en la sexta, se guardaron 5 y 15 quedaron pendientes.
- **Se pierde.** Al recargar o salir de la pantalla, lo que no subió desaparece sin aviso.
- **Es lenta.** Sube de a una foto, con 7 viajes al servidor por cada una.
- **Tiene un tope.** Livewire permite 60 archivos por minuto y usuario: 30 fotos, porque cada una lleva su miniatura.

Es la causa más probable; falta confirmarla en producción.

## Sprint Goal
Propuesto por Claude Code, por confirmar: que ninguna foto tomada en una inspección o un checkpoint se pierda, aunque el inspector tome muchas seguidas, falle la red o salga de la pantalla.

## Historias y trabajo del sprint
- **Mejora de la subida de fotos (H18, E5, y H34, E6):** que no se pierdan y que suban más rápido (T147).

## Tareas
Marca de avance: `[ ]` pendiente, `[x]` terminada. Las tareas nuevas siguen desde T147. Las horas son una propuesta de Claude Code.

- [ ] **T147** · H18 y H34 · Mejorar la subida de fotos. Pedida por el usuario el 2026-12-22.

  **Experiencia que debe lograr** (dicha por el usuario el 2026-12-22): apenas captura una foto, el inspector pasa a la siguiente sección sin preocuparse de si la anterior terminó de subir.

  Incluye:

  **1. Que no se pierdan fotos**
  - la foto se guarda en el teléfono (IndexedDB) apenas se captura, antes de comprimirla, y recién ahí cuenta como tomada;
  - la cola sube en segundo plano desde cualquier pantalla de SIGLA, no solo la de la inspección, y sigue sola al recargar o volver a abrir SIGLA;
  - cada subida tiene un límite de tiempo: si se corta, no frena a las demás;
  - reintento automático, y al volver la red; tocar la foto para reintentar se mantiene;
  - cambiar de sección o de pantalla nunca espera ni pregunta; solo se avisa al cerrar o recargar la pestaña con fotos sin subir;
  - contador discreto «Faltan subir N fotos», y «En cola» en las que esperan, en vez de «Preparando…».

  **2. Que suban más rápido**
  - una sola petición por foto, con su miniatura, a una ruta propia fuera de Livewire, con las mismas validaciones y permisos que hoy;
  - como máximo 2 fotos a la vez por teléfono, que baja a 1 y espera si el servidor responde lento o saturado;
  - un límite de tiempo en el envío a S3, para no dejar procesos de PHP ocupados;
  - un identificador por foto, para que un reintento no la duplique;
  - un tope de subidas por minuto mayor que el actual.

  **Pruebas de la mejora**
  - automáticas, con PHPUnit: guardar una foto, repetir el mismo identificador sin duplicarla, y rechazarla sin permiso, si no es válida o con la certificación o el checkpoint cerrados;
  - en el navegador, 20 fotos seguidas repartidas en varias secciones: con red normal, con red lenta, con un corte a la mitad, pasando de sección apenas se captura cada foto, y saliendo a otra pantalla y recargando. En todas deben quedar guardadas las 20, sin repetidas y cada una en su sección;
  - carga: 10 inspectores a la vez con 20 fotos cada uno. Deben quedar las 200, y el resto de SIGLA debe seguir respondiendo;
  - comparar el tiempo total de las 20 fotos antes y después;
  - en un teléfono real, con la cámara, a cargo del usuario.

  Quién: el usuario con Claude Code. 3 h. El usuario confirmó el alcance y las suposiciones el 2026-12-22 («confirmado, empieza a construir la T147»).

  **Resultado de las pruebas en navegador** (2026-12-22, en el equipo de desarrollo, con un S3 simulado de 0.4 s por archivo y 5 procesos PHP):
  - 20 fotos en 10 s, en 5 secciones: antes, 17 guardadas a los 70 s; ahora, las 20 a los 16 s;
  - red lenta, corte de 5 s con dos respuestas perdidas, y salir y recargar: las 20 en cada caso, sin repetidas y en su sección;
  - 10 inspectores a una foto cada 5 s: todas guardadas, y otra pantalla responde en 0.7 s;
  - 10 inspectores con 20 fotos cada uno, todas de golpe: las 200 en 65 s; otra pantalla tarda 1.5 s de mediana y 5.4 s en el peor momento.

  **Pendiente para cerrar T147** (código en la rama `feature/T147-subida-de-fotos`):
  - la prueba en un teléfono real y el visto bueno del usuario: se harán en producción, después del merge (decisión del usuario del 2026-12-22);
  - aprobar en el lienzo el aviso «Faltan subir N fotos» (página E5, puesto el 2026-12-22): se construyó sin ese paso;
  - revisar `pm.max_children` en producción;
  - al desplegar, correr la migración que agrega `upload_id` a las dos tablas de fotos.

## Fuera de T147
- Pasar el envío a S3 al worker, o subir directo del teléfono a S3: se evalúa después, si la prueba de carga no pasa.
- Las demás pantallas con una sola foto (descarte, reemplazo, anulación, dispositivos GPS y perfil), que no usan esta cola.
- Recuperar las fotos ya perdidas: no llegaron al servidor.

## Suposiciones
Confirmadas por el usuario el 2026-12-22.

1. Las fotos pendientes suben mientras SIGLA esté abierto y a la vista, en cualquier pantalla, en el mismo teléfono y navegador. Con el teléfono bloqueado o el navegador cerrado pueden pausarse, y siguen al volver a abrir SIGLA con la sesión iniciada.
2. Las pendientes de otro usuario en el mismo teléfono no se suben con la cuenta de quien entra después.
3. No se puede cerrar desde un teléfono que todavía tiene fotos de esa unidad sin subir. El servidor no puede saber de las que quedan en otro teléfono.
4. Si la certificación o el checkpoint se cierra antes de que suban, esas fotos no se guardan y la pantalla lo avisa.

## Riesgos
- **El teléfono puede borrar lo guardado** si se queda sin espacio o el usuario limpia los datos del navegador. En modo incógnito se pierde al cerrar.
- **Más subidas a la vez cargan más al servidor.** Por eso el máximo de 2 y la prueba de carga. Falta saber cuántos procesos PHP permite producción (`pm.max_children`, en MultiPHP Manager de cPanel).

## Temas a resolver durante el sprint
- Confirmar el Sprint Goal, el cierre, la capacidad y las horas.
- Confirmar los acuerdos propuestos en `docs/sprint-7-report.md` (sección 9.2).
- Decidir cuáles de los pendientes de la sección 10 de ese reporte entran a este sprint. El de las fotos de producción que no se ven en una certificación sin checkpoint puede tener otra causa y se revisa aparte.
