# Definition of Done · SIGLA 2.0 (TOS)

**Estado:** aprobada por el Product Owner / Scrum Master el 2026-10-28.

Una historia se considera terminada solo si cumple todo lo de abajo. Si falta algo, no cuenta como terminada.

**Duración del sprint:** 1 semana (decisión del 2026-10-28).

## Parte 1 · Funcionamiento
1. Cumple todos los criterios de aceptación de su historia.
2. Cada pantalla se puede usar bien desde el celular.
3. Cada pantalla y acción solo está disponible para los roles que corresponden: la ruta y cada acción de Livewire validan su permiso en el servidor, y el menú, los botones y los atajos solo se muestran con ese permiso. Si la historia necesita un permiso nuevo, dice a qué roles se da y llega a producción con una migración. (Ajustado el 2026-12-11, con H24.)
4. El usuario la probó y dio su visto bueno antes de abrir el PR.

## Parte 2 · Calidad
1. Tiene pruebas automáticas que cubren sus criterios de aceptación, y todas pasan. Las pruebas se escriben con PHPUnit (decisión del 2026-10-29). (A revisar en el Sprint Planning del Sprint 1 si el tiempo alcanza.)
2. Las pruebas que ya existían siguen pasando.
3. El código sigue las rules registradas en `.ai/rules/`: al cerrar la historia se revisan una por una las que cubren sus archivos, y cada `wire:model.live`, `wire:click` o `$wire` tiene una razón de servidor. (Ajustado el 2026-11-17.)
4. Los cambios en la base de datos se aplican desde cero sin errores y el sistema arranca con ellos.
5. Pasa la revisión de formato y estilo del código que se defina en el proyecto.
6. No quedan errores ni avisos en pantalla, ni código sobrante de pruebas.
7. Los datos personales (DNI y brevete) no se muestran ni se guardan donde no corresponde, cuando la historia los toca. No es asesoría legal.

## Parte 3 · Registro y entrega
1. Las pantallas de la historia siguen la identidad del lienzo (colores, tipografía, escala de texto y disposición) y el detalle de la plantilla, como pide `.ai/rules/acceso-e-interfaz.md`. Basta el visto bueno del usuario sobre lo construido. Solo una pantalla sin base en la plantilla necesita antes un diseño aprobado en el lienzo, con el ID de la historia en el nombre. (Ajustado el 2026-11-02.)
2. Las dudas marcadas "por confirmar" en la historia están resueltas y escritas en el backlog antes de empezar a construir.
3. La tarea está marcada como terminada en `docs/sprint-N.md`.
4. Si el trabajo cambió algo del producto (un criterio, una regla o una historia), el cambio queda actualizado en `docs/product-backlog.md` y el usuario lo vio.
5. Si el usuario corrigió algo de la forma de escribir el código, Claude Code le preguntó si lo anota en las rules.
6. Hay un PR abierto con lo hecho, listo para su revisión. El merge lo hace el usuario.
7. Si la historia cambia una pantalla o un proceso que sale en el manual (`docs/manual/`), su parte del manual se actualiza en el mismo PR: el texto, las capturas (se vuelven a tomar con `docs/manual/herramientas/capturar.mjs`) y los PDF (el general y los de rol: bodega, inspector certificado e inspector checkpoint) se vuelven a exportar con `docs/manual/herramientas/armar-pdf.mjs`. Ni las capturas ni los PDF se suben al repositorio. (Agregado el 2026-12-16, con H52; las capturas, el 2026-12-17.)
