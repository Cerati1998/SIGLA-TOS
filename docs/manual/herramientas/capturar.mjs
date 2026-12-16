// Capturas de pantalla del manual de SIGLA 2.0 (H52), con datos inventados.
//
// Uso, desde la raíz del proyecto (Git Bash):
//   1. Borrar y volver a cargar la base del manual (NUNCA sin DB_DATABASE=sigla_manual):
//        DB_DATABASE=sigla_manual php artisan migrate:fresh --seeder=ManualSeeder --no-interaction
//   2. Levantar el SIGLA 1.0 falso (otra terminal):
//        node docs/manual/herramientas/sigla1-falso.mjs
//   3. Levantar la copia de SIGLA contra la base del manual (otra terminal, desde la carpeta public):
//        cd public && DB_DATABASE=sigla_manual APP_URL=http://127.0.0.1:8010 SESSION_DOMAIN=null SESSION_SECURE_COOKIE=false \
//          SIGLA1_API_URL=http://127.0.0.1:8011 SIGLA1_API_TOKEN=manual PHP_CLI_SERVER_WORKERS=4 \
//          php -S 127.0.0.1:8010 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
//   4. Tomar todas las capturas:
//        node docs/manual/herramientas/capturar.mjs
//      o solo algunas, por nombre:
//        node docs/manual/herramientas/capturar.mjs kits-lista certificacion-kit-listo
//
// Salida: docs/manual/capturas/<nombre>.jpg y docs/manual/capturas/marcadores.json (marcadores numerados, en % del
// ancho y del alto de la imagen). Algunas capturas crean datos (asignar un kit, iniciar un checkpoint): la corrida
// completa está pensada para una base recién cargada. Con una sola captura, marcadores.json conserva las demás.

import { existsSync, mkdirSync, readFileSync, writeFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';
import { abrirChrome } from './chrome.mjs';

const AQUI = dirname(fileURLToPath(import.meta.url));
const RAIZ = join(AQUI, '..', '..', '..');
const SALIDA = join(AQUI, '..', 'capturas');
const BASE = process.env.SIGLA_URL ?? 'http://127.0.0.1:8010';
const TEXTOS = process.env.TEXTOS ?? null;

/** La contraseña de los usuarios del manual, leída del seeder: no se escribe en ningún otro lado. */
const CLAVE = readFileSync(join(RAIZ, 'database', 'seeders', 'ManualSeeder.php'), 'utf8').match(/PASSWORD = '([^']+)'/)[1];

const USUARIOS = {
    administrador: 'administrador@manual.test',
    supervisor: 'supervisor@manual.test',
    bodega: 'bodega@manual.test',
    inspector: 'inspector@manual.test',
    checkpoint: 'checkpoint@manual.test',
};

const ESCRITORIO = { ancho: 1440, alto: 900, telefono: false, escala: 1.5 };
const TELEFONO = { ancho: 390, alto: 844, telefono: true, escala: 2 };

const esperar = (ms) => new Promise((resolver) => setTimeout(resolver, ms));

// Pasos reutilizables.
const abrirMenuTelefono = async (p) => p.clic('[x-on\\:click="toggleMenu()"]');
const abrirNuevo = (texto) => async (p) => {
    await p.clic('button', texto);
    await esperar(1500);
    await p.calma();
};
const buscarSolicitud = async (p) => {
    await p.escribir('[wire\\:model="form.containerOwner"]', 'CXRU');
    await p.escribir('[wire\\:model="form.containerNumber"]', '1172093');
    await p.escribir('[wire\\:model="form.booking"]', 'CHQTBK20460');
    await p.clic('form[wire\\:submit="search"] button[type=submit]');
    await esperar(1200);
    await p.calma();
};
const ingresarKit = async (p) => {
    await p.escribir('[wire\\:model="form.pouchCode"]', 'FCQ0000003');
    await p.clic('[wire\\:click="findKit"]');
    await esperar(1000);
    await p.calma();
};

// Marcadores: selector CSS y, si se da, texto que debe contener el elemento.
const m = (sel, texto, etiqueta) => ({ sel, texto, etiqueta });
const TITULO = 'h1, [data-flux-heading], main h2';
/** La tabla; si la pantalla no tiene, el bloque de Livewire con la lista. */
const TABLA = ['table', 'main [wire\\:key]'];
const BUSCAR = 'input[type=search], input[placeholder*="Buscar"], input[wire\\:model\\.live\\.debounce\\.300ms]';
const FILTROS = 'button';

/**
 * La lista de capturas, en orden: algunas dependen de lo que hizo la anterior.
 *
 * @type {Array<{ nombre: string, rol: string|null, vista: object, url: string, pasos?: Function, marcadores?: Array, pagina?: boolean, diametro?: number }>}
 */
const CAPTURAS = [
    // Cap. 1 · Primeros pasos
    { nombre: '01-ingreso', rol: null, vista: ESCRITORIO, url: '/login', diametro: 92, marcadores: [m('input[name=email]', null, 'Correo'), m('input[name=password]', null, 'Contraseña'), m('[data-test=login-button]', null, 'Iniciar sesión')] },
    { nombre: '01-ingreso-telefono', rol: null, vista: TELEFONO, url: '/login', marcadores: [m('input[name=email]', null, 'Correo'), m('input[name=password]', null, 'Contraseña'), m('[data-test=login-button]', null, 'Iniciar sesión')] },
    { nombre: '01-inicio', rol: 'administrador', vista: ESCRITORIO, url: '/intranet/dashboard', marcadores: [m('a', 'Inicio', 'Menú'), m(TITULO, null, 'Título de la pantalla'), m('main section, main .grid', null, 'Indicadores')] },
    { nombre: '01-menu-telefono', rol: 'administrador', vista: TELEFONO, url: '/intranet/dashboard', pasos: abrirMenuTelefono, marcadores: [m('[data-open]', null, 'Menú abierto')] },
    { nombre: '01-perfil', rol: 'administrador', vista: ESCRITORIO, url: '/settings/profile', marcadores: [m(TITULO, null, 'Perfil'), m('input', null, 'Datos'), m('button[type=submit]', null, 'Guardar')] },
    { nombre: '01-menu-inspector', rol: 'inspector', vista: ESCRITORIO, url: '/intranet/dashboard', marcadores: [m('a', 'Inicio', 'Menú del inspector'), m('a', 'Solicitudes de retiro', 'Solo sus opciones')] },

    // Cap. 2 · Bodega
    { nombre: '02-anuncios-lista', rol: 'bodega', vista: ESCRITORIO, url: '/intranet/security-device-announcements', marcadores: [m(TITULO, null, 'Anuncios'), m('a,button', 'Nuevo', 'Nuevo anuncio'), m(TABLA, null, 'Lista')] },
    { nombre: '02-anuncio-nuevo', rol: 'bodega', vista: ESCRITORIO, url: '/intranet/security-device-announcements/create', marcadores: [m(TITULO, null, 'Nuevo anuncio'), m('form input, form select, form button', null, 'Datos del anuncio')] },
    { nombre: '02-anuncio-detalle', rol: 'bodega', vista: ESCRITORIO, url: '/intranet/security-device-announcements/1', marcadores: [m(TITULO, null, 'Anuncio'), m(TABLA, null, 'Lotes')] },
    { nombre: '02-lote-detalle', rol: 'bodega', vista: ESCRITORIO, url: '/intranet/security-device-lots/1', marcadores: [m(TITULO, null, 'Lote'), m('button', 'Registrar aprobación', 'Registrar aprobación'), m(TABLA, null, 'Dispositivos')] },
    { nombre: '02-tipos-kit-lista', rol: 'bodega', vista: ESCRITORIO, url: '/intranet/kit-types', marcadores: [m(TITULO, null, 'Tipos de kit'), m('button', 'Nuevo', 'Nuevo tipo'), m(TABLA, null, 'Lista')] },
    { nombre: '02-tipo-kit-nuevo', rol: 'bodega', vista: ESCRITORIO, url: '/intranet/kit-types', pasos: abrirNuevo('Nuevo'), marcadores: [m('[role=dialog] input, .modal input, input:not([type=search])', null, 'Datos del tipo')] },
    { nombre: '02-kits-lista', rol: 'bodega', vista: ESCRITORIO, url: '/intranet/kits', marcadores: [m(TITULO, null, 'Kits'), m('a,button', 'Nuevo', 'Nuevo kit'), m(BUSCAR, null, 'Buscar'), m(TABLA, null, 'Lista')] },
    { nombre: '02-kit-armar', rol: 'bodega', vista: ESCRITORIO, url: '/intranet/kits/create', marcadores: [m(TITULO, null, 'Armar kit'), m('input, select', null, 'Datos del kit')] },
    { nombre: '02-kit-detalle', rol: 'bodega', vista: ESCRITORIO, url: '/intranet/kits/3', marcadores: [m(TITULO, null, 'Kit'), m(TABLA, null, 'Dispositivos')] },
    { nombre: '02-gps-lista', rol: 'bodega', vista: ESCRITORIO, url: '/intranet/gps-devices', marcadores: [m(TITULO, null, 'Dispositivos GPS'), m('button', 'Nuevo', 'Nuevo dispositivo GPS'), m(TABLA, null, 'Lista')] },
    { nombre: '02-gps-detalle', rol: 'bodega', vista: ESCRITORIO, url: '/intranet/gps-devices/1', marcadores: [m(TITULO, null, 'GPS')] },
    { nombre: '02-despachos-lista', rol: 'bodega', vista: ESCRITORIO, url: '/intranet/kit-dispatches', marcadores: [m(TITULO, null, 'Despachos'), m('button', 'Despachar kits', 'Despachar kits'), m(TABLA, null, 'Lista')] },
    { nombre: '02-despacho-nuevo', rol: 'bodega', vista: ESCRITORIO, url: '/intranet/kit-dispatches', pasos: abrirNuevo('Despachar kits'), marcadores: [m('input[wire\\:model^="form"], select[wire\\:model^="form"]', null, 'Trabajador que recibe'), m('table input[type=checkbox]', null, 'Marcar kits')] },
    { nombre: '02-despachos-masivos', rol: 'bodega', vista: ESCRITORIO, url: '/intranet/bulk-dispatches', marcadores: [m(TITULO, null, 'Despachos a granel'), m(TABLA, null, 'Lista')] },

    // Cap. 3 · Certificación
    { nombre: '03-solicitudes-retiro', rol: 'inspector', vista: ESCRITORIO, url: '/intranet/gate-out-requests', pasos: async (p) => { await p.escribir('input[wire\\:model="container"]', 'CXRU1172093'); await p.escribir('input[wire\\:model="booking"]', 'CHQTBK20460'); await p.clic('button', 'Consultar'); await esperar(1200); await p.calma(); }, marcadores: [m(TITULO, null, 'Solicitudes de retiro'), m('input[wire\\:model="booking"]', null, 'Booking'), m('button', 'Consultar', 'Consultar')] },
    { nombre: '03-anuncios-nave', rol: 'administrador', vista: ESCRITORIO, url: '/intranet/vessel-calls', marcadores: [m(TITULO, null, 'Anuncios de nave'), m(TABLA, null, 'Lista')] },
    { nombre: '03-asignar-buscar-telefono', rol: 'inspector', vista: TELEFONO, url: '/intranet/certifications/create', pasos: buscarSolicitud, marcadores: [m('[wire\\:model="form.containerOwner"]', null, 'Contenedor'), m('[wire\\:model="form.booking"]', null, 'Booking')] },
    { nombre: '03-asignar-kit-telefono', rol: 'inspector', vista: TELEFONO, url: '/intranet/certifications/create', pasos: async (p) => { await buscarSolicitud(p); await p.clic('button', 'Siguiente').catch(() => {}); await ingresarKit(p); }, marcadores: [m('[wire\\:model="form.pouchCode"]', null, 'Funda'), m('[wire\\:model="form.inspectionSheetCode"]', null, 'Formato')] },
    { nombre: '03-asignar-buscar', rol: 'inspector', vista: ESCRITORIO, url: '/intranet/certifications/create', pasos: buscarSolicitud, marcadores: [m('[wire\\:model="form.containerOwner"]', null, 'Contenedor'), m('[wire\\:model="form.booking"]', null, 'Booking'), m('form[wire\\:submit="search"] button[type=submit]', null, 'Buscar')] },
    { nombre: '03-asignar-kit-listo', rol: 'inspector', vista: ESCRITORIO, url: '/intranet/certifications/create', pagina: true, pasos: async (p) => { await buscarSolicitud(p); await ingresarKit(p); await p.clic('input[wire\\:model="form.yardZoneId"]'); }, marcadores: [m('[wire\\:model="form.pouchCode"]', null, 'Funda del kit'), m('input[wire\\:model="form.yardZoneId"]', null, 'Zona de patio'), m('[wire\\:click="start"]', null, 'Iniciar')] },
    { nombre: '03-asignar-hecho', rol: 'inspector', vista: ESCRITORIO, url: '/intranet/certifications/create', pasos: async (p) => { await buscarSolicitud(p); await ingresarKit(p); await p.clic('input[wire\\:model="form.yardZoneId"]'); await p.clic('[wire\\:click="start"]'); await esperar(2500); await p.calma(); }, marcadores: [m(TITULO, null, 'Certificación iniciada')] },
    { nombre: '03-inspecciones-internas', rol: 'inspector', vista: ESCRITORIO, url: '/intranet/inspections/internal', marcadores: [m(TITULO, null, 'Inspección interna'), m(TABLA, null, 'Lista')] },
    { nombre: '03-inspecciones-externas', rol: 'inspector', vista: ESCRITORIO, url: '/intranet/inspections/external', marcadores: [m(TITULO, null, 'Inspección externa'), m(TABLA, null, 'Lista')] },
    { nombre: '03-inspeccion-telefono', rol: 'inspector', vista: TELEFONO, url: '/intranet/inspections/internal/6', marcadores: [m(TITULO, null, 'Inspección'), m('button', 'Tomar foto', 'Tomar foto'), m('button', 'Siguiente sección', 'Siguiente sección')] },
    { nombre: '03-inspeccion', rol: 'inspector', vista: ESCRITORIO, url: '/intranet/inspections/internal/6', marcadores: [m(TITULO, null, 'Inspección'), m('button', '1 EIR', 'Secciones')] },
    { nombre: '03-certificaciones-lista', rol: 'inspector', vista: ESCRITORIO, url: '/intranet/certifications/list', marcadores: [m(TITULO, null, 'Certificaciones'), m(BUSCAR, null, 'Buscar'), m(TABLA, null, 'Lista')] },
    { nombre: '03-certificaciones-tablero', rol: 'inspector', vista: ESCRITORIO, url: '/intranet/certifications', marcadores: [m(TITULO, null, 'Certificaciones')] },
    { nombre: '03-certificacion-cerrada', rol: 'inspector', vista: ESCRITORIO, url: '/intranet/certifications/1', marcadores: [m(TITULO, null, 'Certificación cerrada')] },

    // Cap. 4 · Checkpoint
    { nombre: '04-checkpoint-pendientes-telefono', rol: 'checkpoint', vista: TELEFONO, url: '/intranet/checkpoints/pending', marcadores: [m(TITULO, null, 'Registrar checkpoint'), m('button[wire\\:click^="open("]', null, 'Unidad pendiente')] },
    { nombre: '04-checkpoint-pendientes', rol: 'checkpoint', vista: ESCRITORIO, url: '/intranet/checkpoints/pending', marcadores: [m(TITULO, null, 'Registrar checkpoint'), m('button[wire\\:click^="open("]', null, 'Unidad pendiente')] },
    { nombre: '04-checkpoint-en-proceso-telefono', rol: 'checkpoint', vista: TELEFONO, url: '/intranet/checkpoints/pending', pasos: async (p) => { await p.clic('button[wire\\:click="open(4)"]'); await esperar(2500); await p.calma(); }, marcadores: [m(TITULO, null, 'Checkpoint'), m('button', 'Tomar foto', 'Tomar foto'), m('button', 'Siguiente paso', 'Siguiente paso')] },
    { nombre: '04-checkpoint-en-proceso', rol: 'checkpoint', vista: ESCRITORIO, url: '/intranet/checkpoints/4', marcadores: [m(TITULO, null, 'Checkpoint'), m('button', '1 Placa', 'Pasos')] },
    { nombre: '04-checkpoints-lista', rol: 'checkpoint', vista: ESCRITORIO, url: '/intranet/checkpoints', marcadores: [m(TITULO, null, 'Checkpoints'), m(BUSCAR, null, 'Buscar'), m(TABLA, null, 'Lista')] },
    { nombre: '04-checkpoint-cerrado', rol: 'checkpoint', vista: ESCRITORIO, url: '/intranet/checkpoints/1', marcadores: [m(TITULO, null, 'Checkpoint cerrado'), m('button', '1 Placa', 'Pasos')] },

    // Cap. 5 · Reportes
    { nombre: '05-reporte-certificaciones', rol: 'administrador', vista: ESCRITORIO, url: '/intranet/reports/certifications', marcadores: [m(TITULO, null, 'Reporte'), m('button,a', 'Exportar a Excel', 'Exportar a Excel'), m('button,a', 'Exportar plantilla GWF', 'Plantilla GWF'), m(TABLA, null, 'Resultado')] },
    { nombre: '05-reporte-despachos', rol: 'administrador', vista: ESCRITORIO, url: '/intranet/reports/kit-dispatches', marcadores: [m(TITULO, null, 'Reporte'), m('button,a', 'Exportar', 'Exportar'), m(TABLA, null, 'Resultado')] },

    // Cap. 6 · Maestros
    ...[
        ['lineas-naviera', '/intranet/shipping-lines'],
        ['naves', '/intranet/vessels'],
        ['proveedores', '/intranet/providers'],
        ['clientes', '/intranet/clients'],
        ['embarcadores', '/intranet/shippers'],
        ['trabajadores', '/intranet/workers'],
        ['zonas-patio', '/intranet/yard-zones'],
        ['tipos-dispositivo', '/intranet/security-device-types'],
        ['modelos-gps', '/intranet/gps-device-models'],
        ['secciones-certificacion', '/intranet/certification-sections'],
        ['secciones-reporte-embarque', '/intranet/shipping-report-sections'],
        ['transportistas', '/intranet/carriers'],
        ['vehiculos', '/intranet/vehicles'],
        ['carrocerias', '/intranet/vehicle-bodies'],
    ].map(([nombre, url]) => ({ nombre: `06-${nombre}`, rol: 'administrador', vista: ESCRITORIO, url, marcadores: [m(TITULO, null, 'Título'), m('button', 'Nuev', 'Nuevo'), m(BUSCAR, null, 'Buscar'), m(TABLA, null, 'Lista')] })),
    { nombre: '06-embarcador-nuevo', rol: 'administrador', vista: ESCRITORIO, url: '/intranet/shippers', pasos: abrirNuevo('Nuev'), marcadores: [m('input[wire\\:model^="form"]', null, 'Datos'), m('button', 'Guardar', 'Guardar')] },

    // Cap. 7 · Administración
    { nombre: '07-usuarios', rol: 'administrador', vista: ESCRITORIO, url: '/intranet/users', marcadores: [m(TITULO, null, 'Usuarios'), m('button', 'Nuevo', 'Nuevo usuario'), m(TABLA, null, 'Lista')] },
    { nombre: '07-roles', rol: 'administrador', vista: ESCRITORIO, url: '/intranet/roles', marcadores: [m(TITULO, null, 'Roles'), m('a,button', 'Nuevo', 'Nuevo rol'), m(TABLA, null, 'Lista')] },
    { nombre: '07-rol-editar', rol: 'administrador', vista: ESCRITORIO, url: '/intranet/roles/4/edit', marcadores: [m(TITULO, null, 'Editar rol'), m('button', 'Marcar todos', 'Marcar todos'), m('input[type=checkbox]', null, 'Permisos')] },
    { nombre: '07-sedes', rol: 'administrador', vista: ESCRITORIO, url: '/intranet/branches', marcadores: [m(TITULO, null, 'Sucursales'), m(TABLA, null, 'Lista')] },
    { nombre: '07-empresa', rol: 'administrador', vista: ESCRITORIO, url: '/intranet/company', marcadores: [m(TITULO, null, 'Empresa'), m('input[wire\\:model="form.ruc"]', null, 'Datos'), m('button', 'Subir logo', 'Logo')] },
];

/**
 * Diámetro del marcador en píxeles de la pantalla capturada: los 7,4 mm del marcador en el PDF, según el ancho con que
 * se imprime la captura (170 mm la de escritorio, unos 50 mm la de teléfono), más un poco de aire.
 */
const DIAMETRO = { escritorio: 66, telefono: 62 };

/**
 * Busca en la página el elemento visible de un marcador y devuelve, en %, el centro de un hueco pegado a él, para que
 * el círculo no tape la pantalla: lo mejor es un hueco sin texto, campos, botones, íconos ni otros marcadores debajo;
 * si no hay, el que tape menos, y nunca palabras si se puede evitar (las de la pantalla y las escritas en los campos).
 * Prefiere la esquina superior izquierda del elemento y su misma zona de la pantalla (menú, contenido o ventana), y no
 * pone el centro dentro de otro botón o campo. Las imágenes de fondo no cuentan (lo que cubre más de un cuarto de la
 * pantalla). `sel` puede ser una lista de selectores: vale el primero que encuentre algo. `ocupados` son los
 * marcadores ya puestos en esta captura.
 */
const POSICION = (sel, texto, diametro, ocupados) => `(() => {
    const visible = (e) => { const r = e.getBoundingClientRect(); return r.width > 0 && r.height > 0 && getComputedStyle(e).visibility !== 'hidden' && r.bottom > 0 && r.top < innerHeight && r.right > 0 && r.left < innerWidth; };
    const e = [].concat(${JSON.stringify(sel)}).map((s) => [...document.querySelectorAll(s)].find((e) => visible(e) && (${JSON.stringify(texto)} === null || e.textContent.includes(${JSON.stringify(texto)})))).find(Boolean);
    if (!e) { return null; }
    const r = e.getBoundingClientRect();
    const radio = ${diametro} / 2;
    const W = innerWidth;
    const H = innerHeight;

    const obstaculos = [];
    const palabras = [];
    const agregar = (q, lista = obstaculos) => { if (q.width * q.height < W * H / 4 && q.width > 0 && q.height > 0 && q.bottom > 0 && q.top < H && q.right > 0 && q.left < W) { lista.push(q); } };
    const recorrido = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT, { acceptNode: (t) => t.textContent.trim() ? NodeFilter.FILTER_ACCEPT : NodeFilter.FILTER_REJECT });
    const rango = document.createRange();
    for (let t = recorrido.nextNode(); t; t = recorrido.nextNode()) {
        if (!t.parentElement || getComputedStyle(t.parentElement).visibility === 'hidden') { continue; }
        rango.selectNodeContents(t);
        [...rango.getClientRects()].forEach((q) => { agregar(q); agregar(q, palabras); });
    }
    document.querySelectorAll('input:not([type=hidden]), select, textarea, button, img, svg, i, canvas, [data-flux-button], [data-flux-badge], [class*="badge"]').forEach((o) => { if (visible(o)) { agregar(o.getBoundingClientRect()); } });
    const regla = document.createElement('canvas').getContext('2d');
    document.querySelectorAll('input:not([type=hidden]), select, textarea').forEach((o) => {
        const escrito = o.tagName === 'SELECT' ? (o.selectedOptions[0]?.text ?? '') : (o.value || o.placeholder || '');
        if (!visible(o) || !escrito) { return; }
        const q = o.getBoundingClientRect();
        const estilo = getComputedStyle(o);
        regla.font = estilo.font;
        const izquierda = q.left + parseFloat(estilo.paddingLeft);
        const ancho = Math.min(regla.measureText(escrito).width, q.right - izquierda);
        agregar({ left: izquierda, right: izquierda + ancho, top: q.top, bottom: q.bottom, width: ancho, height: q.height }, palabras);
    });
    document.querySelectorAll('svg, i, img').forEach((o) => { if (visible(o)) { agregar(o.getBoundingClientRect(), palabras); } });
    ${JSON.stringify(ocupados)}.forEach((m) => {
        const cx = m.x * W / 100;
        const cy = m.y * H / 100;
        const caja = { left: cx - radio, right: cx + radio, top: cy - radio, bottom: cy + radio, width: radio * 2, height: radio * 2 };
        agregar(caja);
        agregar(caja, palabras);
    });

    /** Cuánto tapa un círculo en (cx, cy) de una lista de rectángulos, en píxeles cuadrados (con su caja, por simpleza). */
    const tapa = (cx, cy, lista) => lista.reduce((suma, o) => suma + Math.max(0, Math.min(o.right, cx + radio) - Math.max(o.left, cx - radio)) * Math.max(0, Math.min(o.bottom, cy + radio) - Math.max(o.top, cy - radio)), 0);
    const zona = (x, y) => document.elementFromPoint(x, y)?.closest('aside, nav, header, main, [role=dialog], [data-flux-sidebar]') ?? null;
    const suZona = zona(Math.min(Math.max(r.left + 2, 0), W - 1), Math.min(Math.max(r.top + 2, 0), H - 1));
    const control = 'button, a, input, select, textarea, label, [role=button]';
    /** Si el centro cae dentro de otro botón o campo, el marcador parecería señalar ese y no el suyo. */
    const enOtroControl = (x, y) => { const c = document.elementFromPoint(x, y)?.closest(control); return Boolean(c) && !e.contains(c) && !c.contains(e); };

    // Puntaje de cada hueco: lo más cerca posible del elemento y de su esquina superior izquierda, en su misma zona,
    // y lo que tape de otras cosas cuesta caro (las palabras, mucho más).
    const alcance = 150;
    let mejor = null;
    for (let cy = Math.max(radio, r.top - alcance); cy <= Math.min(H - radio, r.bottom + alcance); cy += 6) {
        for (let cx = Math.max(radio, r.left - alcance); cx <= Math.min(W - radio, r.right + alcance); cx += 6) {
            const lejos = Math.hypot(Math.max(r.left - cx, 0, cx - r.right), Math.max(r.top - cy, 0, cy - r.bottom));
            if (lejos > alcance) { continue; }
            let puntaje = lejos + 0.25 * Math.hypot(cx - Math.max(r.left, 0), cy - Math.max(r.top, 0));
            if (mejor && puntaje >= mejor.puntaje) { continue; }
            if (zona(cx, cy) !== suZona) { puntaje += 120; }
            if (enOtroControl(cx, cy)) { puntaje += 1000; }
            if (mejor && puntaje >= mejor.puntaje) { continue; }
            const palabrasTapadas = tapa(cx, cy, palabras);
            puntaje += 20 * palabrasTapadas + 0.5 * tapa(cx, cy, obstaculos);
            if (!mejor || puntaje < mejor.puntaje) { mejor = { cx, cy, puntaje, palabrasTapadas }; }
        }
    }
    const x = mejor ? mejor.cx : Math.max(r.left, 0) + Math.min(14, r.width / 2);
    const y = mejor ? mejor.cy : Math.max(r.top, 0) + Math.min(14, r.height / 2);
    const acotar = (v) => Math.round(Math.min(97, Math.max(3, v)) * 10) / 10;
    return { x: acotar(x / W * 100), y: acotar(y / H * 100), libre: Boolean(mejor) && mejor.palabrasTapadas === 0 };
})()`;

/** Los textos visibles de la pantalla, para describirla en el manual. */
const LEER_TEXTOS = `(() => {
    const visible = (e) => { const r = e.getBoundingClientRect(); return r.width > 0 && r.height > 0 && r.top < innerHeight && r.bottom > 0; };
    const textos = (sel) => [...new Set([...document.querySelectorAll(sel)].filter(visible).map((e) => (e.innerText || e.value || e.getAttribute('aria-label') || '').replace(/\\s+/g, ' ').trim()).filter((t) => t && t.length < 120))];
    return { titulo: textos('h1'), subtitulos: textos('h2, h3, legend'), botones: textos('button, a[class*="btn"], [data-flux-button]'), columnas: textos('th'), etiquetas: textos('label, [data-flux-label], dt'), insignias: textos('[data-flux-badge], [class*="badge"]'), filas: [...document.querySelectorAll('tbody tr')].filter(visible).slice(0, 3).map((f) => f.innerText.replace(/\\s+/g, ' ').trim().slice(0, 200)), errores: textos('[role=alert], [data-flux-error]'), entradas: [...document.querySelectorAll('input:not([type=hidden]), select, textarea')].filter(visible).slice(0, 12).map((e) => [e.type, e.placeholder, e.getAttribute('wire:model') ?? e.getAttribute('wire:model.live.debounce.500ms') ?? [...e.attributes].map((a) => a.name).find((n) => n.startsWith('wire:model')) ?? '', e.labels?.[0]?.innerText ?? ''].join('|')) };
})()`;

async function entrar(p, rol) {
    await p.borrarCookies();
    if (rol === null) {
        return;
    }
    await p.ir(`${BASE}/login`);
    await p.escribir('input[name=email]', USUARIOS[rol]);
    await p.escribir('input[name=password]', CLAVE);
    const cargada = p.esperarEvento('Page.loadEventFired');
    await p.js('document.querySelector("[data-test=login-button]").click()');
    await cargada;
    await p.calma();
    if (await p.js('location.pathname === "/login"')) {
        throw new Error(`No se pudo entrar como ${rol}.`);
    }
}

async function main() {
    const pedidas = process.argv.slice(2);
    const lista = pedidas.length > 0 ? CAPTURAS.filter((c) => pedidas.includes(c.nombre)) : CAPTURAS;
    if (lista.length === 0) {
        throw new Error(`No hay capturas con esos nombres. Las que hay: ${CAPTURAS.map((c) => c.nombre).join(', ')}`);
    }

    mkdirSync(SALIDA, { recursive: true });
    const archivoMarcadores = join(SALIDA, 'marcadores.json');
    const marcadores = existsSync(archivoMarcadores) && pedidas.length > 0 ? JSON.parse(readFileSync(archivoMarcadores, 'utf8')) : {};
    const textos = {};
    const fallidas = [];

    const p = await abrirChrome();
    await p.enviar('Network.enable');
    let rolActual;
    let vistaActual;

    try {
        for (const captura of lista) {
            try {
                if (vistaActual !== captura.vista) {
                    await p.tamano(captura.vista.ancho, captura.vista.alto, captura.vista.telefono, captura.vista.escala);
                    vistaActual = captura.vista;
                }
                if (rolActual !== captura.rol) {
                    await entrar(p, captura.rol);
                    rolActual = captura.rol;
                }
                await p.ir(BASE + captura.url);
                if (captura.pasos) {
                    await captura.pasos(p);
                }
                await p.calma();
                await p.js('window.scrollTo(0, 0); document.activeElement?.blur?.(); true');
                await esperar(300);
                if (captura.pagina) {
                    const altoPagina = await p.js('Math.ceil(document.documentElement.scrollHeight)');
                    await p.tamano(captura.vista.ancho, Math.max(altoPagina, captura.vista.alto), captura.vista.telefono, captura.vista.escala);
                    vistaActual = null;
                    await esperar(500);
                }

                const puntos = [];
                for (const marcador of captura.marcadores ?? []) {
                    const diametro = captura.diametro ?? (captura.vista.telefono ? DIAMETRO.telefono : DIAMETRO.escritorio);
                    const posicion = await p.js(POSICION(marcador.sel, marcador.texto ?? null, diametro, puntos));
                    if (posicion) {
                        if (!posicion.libre) {
                            console.warn(`  ${captura.nombre}: el marcador "${marcador.etiqueta}" no encontró un hueco libre`);
                        }
                        puntos.push({ n: puntos.length + 1, x: posicion.x, y: posicion.y, texto: marcador.etiqueta });
                    } else {
                        console.warn(`  ${captura.nombre}: sin marcador "${marcador.etiqueta}"`);
                    }
                }
                marcadores[captura.nombre] = puntos;
                textos[captura.nombre] = { url: await p.js('location.pathname'), ...(await p.js(LEER_TEXTOS)) };

                await p.capturar(join(SALIDA, `${captura.nombre}.jpg`));
                console.log(`ok  ${captura.nombre}`);
            } catch (error) {
                fallidas.push(captura.nombre);
                console.error(`MAL ${captura.nombre}: ${error.message}`);
            }
        }
    } finally {
        await p.cerrarChrome();
    }

    writeFileSync(archivoMarcadores, `${JSON.stringify(marcadores, null, 2)}\n`);
    if (TEXTOS) {
        writeFileSync(TEXTOS, JSON.stringify(textos, null, 1));
    }
    console.log(`${lista.length - fallidas.length} de ${lista.length} capturas.${fallidas.length ? ` Fallaron: ${fallidas.join(', ')}` : ''}`);
    process.exitCode = fallidas.length ? 1 : 0;
}

await main();
