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
// Salida: docs/manual/capturas/<nombre>.jpg, sin marcadores: lo que muestra cada captura se explica en el texto del
// manual. Algunas capturas crean datos (asignar un kit, iniciar un checkpoint): la corrida completa está pensada para
// una base recién cargada.

import { mkdirSync, readFileSync, writeFileSync } from 'node:fs';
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
/** Para un modal largo, que no cabe en la altura del escritorio. */
const ESCRITORIO_ALTO = { ...ESCRITORIO, alto: 1300 };
const TELEFONO = { ancho: 390, alto: 844, telefono: true, escala: 2 };

const esperar = (ms) => new Promise((resolver) => setTimeout(resolver, ms));

// Pasos reutilizables.
const abrirMenuTelefono = async (p) => p.clic('[x-on\\:click="toggleMenu()"]');
const abrirNuevo = (texto) => async (p) => {
    await p.clic('button', texto);
    await esperar(1500);
    await p.calma();
};
const irAlUltimoPaso = async (p) => {
    await p.js(`(() => { for (const el of document.querySelectorAll('[x-data]')) { const d = Alpine.$data(el); if ('current' in d && typeof d.next === 'function') { for (let i = 0; i < 60; i++) { d.next(); } } } scrollTo(0, 0); })()`);
    await esperar(800);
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

/**
 * La lista de capturas, en orden: algunas dependen de lo que hizo la anterior.
 *
 * @type {Array<{ nombre: string, rol: string|null, vista: object, url: string, pasos?: Function, pagina?: boolean }>}
 */
const CAPTURAS = [
    // Cap. 1 · Primeros pasos
    { nombre: '01-ingreso', rol: null, vista: ESCRITORIO, url: '/login' },
    { nombre: '01-ingreso-telefono', rol: null, vista: TELEFONO, url: '/login' },
    { nombre: '01-inicio', rol: 'administrador', vista: ESCRITORIO, url: '/intranet/dashboard' },
    { nombre: '01-menu-telefono', rol: 'administrador', vista: TELEFONO, url: '/intranet/dashboard', pasos: abrirMenuTelefono },
    { nombre: '01-perfil', rol: 'administrador', vista: ESCRITORIO, url: '/settings/profile' },
    { nombre: '01-menu-perfil', rol: 'administrador', vista: ESCRITORIO, url: '/intranet/dashboard', pasos: async (p) => { await p.clic('button[aria-label="Menú de usuario"]'); } },
    { nombre: '01-menu-inspector', rol: 'inspector', vista: ESCRITORIO, url: '/intranet/dashboard' },

    // Cap. 2 · Bodega
    { nombre: '02-anuncios-lista', rol: 'bodega', vista: ESCRITORIO, url: '/intranet/security-device-announcements' },
    { nombre: '02-reporte-stock', rol: 'bodega', vista: ESCRITORIO, url: '/intranet/security-device-announcements', pasos: async (p) => { await p.clic('button', 'Reporte de stock'); } },
    { nombre: '02-anuncio-nuevo', rol: 'bodega', vista: ESCRITORIO, url: '/intranet/security-device-announcements/create' },
    { nombre: '02-anuncio-detalle', rol: 'bodega', vista: ESCRITORIO, url: '/intranet/security-device-announcements/1' },
    { nombre: '02-lote-detalle', rol: 'bodega', vista: ESCRITORIO, url: '/intranet/security-device-lots/1' },
    { nombre: '02-tipos-kit-lista', rol: 'bodega', vista: ESCRITORIO, url: '/intranet/kit-types' },
    { nombre: '02-tipo-kit-nuevo', rol: 'bodega', vista: ESCRITORIO, url: '/intranet/kit-types', pasos: abrirNuevo('Nuevo') },
    { nombre: '02-kits-lista', rol: 'bodega', vista: ESCRITORIO, url: '/intranet/kits' },
    { nombre: '02-kit-armar', rol: 'bodega', vista: ESCRITORIO, url: '/intranet/kits/create' },
    { nombre: '02-kit-detalle', rol: 'bodega', vista: ESCRITORIO, url: '/intranet/kits/3' },
    { nombre: '02-gps-lista', rol: 'bodega', vista: ESCRITORIO, url: '/intranet/gps-devices' },
    { nombre: '02-gps-detalle', rol: 'bodega', vista: ESCRITORIO, url: '/intranet/gps-devices/1' },
    { nombre: '02-despachos-lista', rol: 'bodega', vista: ESCRITORIO, url: '/intranet/kit-dispatches' },
    { nombre: '02-despacho-nuevo', rol: 'bodega', vista: ESCRITORIO, url: '/intranet/kit-dispatches', pasos: abrirNuevo('Despachar kits') },
    { nombre: '02-despachos-masivos', rol: 'bodega', vista: ESCRITORIO, url: '/intranet/bulk-dispatches' },

    // Cap. 3 · Certificación
    { nombre: '03-solicitudes-retiro', rol: 'inspector', vista: ESCRITORIO, url: '/intranet/gate-out-requests', pasos: async (p) => { await p.escribir('input[wire\\:model="container"]', 'CXRU1172093'); await p.escribir('input[wire\\:model="booking"]', 'CHQTBK20460'); await p.clic('button', 'Consultar'); await esperar(1200); await p.calma(); } },
    { nombre: '03-anuncios-nave', rol: 'administrador', vista: ESCRITORIO, url: '/intranet/vessel-calls' },
    { nombre: '03-asignar-buscar-telefono', rol: 'inspector', vista: TELEFONO, url: '/intranet/certifications/create', pasos: buscarSolicitud },
    { nombre: '03-asignar-kit-telefono', rol: 'inspector', vista: TELEFONO, url: '/intranet/certifications/create', pasos: async (p) => { await buscarSolicitud(p); await p.clic('button', 'Siguiente').catch(() => {}); await ingresarKit(p); } },
    { nombre: '03-asignar-zona-telefono', rol: 'inspector', vista: TELEFONO, url: '/intranet/certifications/create', pasos: async (p) => { await buscarSolicitud(p); await p.clic('button', 'Siguiente').catch(() => {}); await ingresarKit(p); await p.clic('button', 'Siguiente').catch(() => {}); await esperar(500); await p.clic('input[wire\\:model="form.yardZoneId"]'); await p.calma(); } },
    { nombre: '03-asignar-buscar', rol: 'inspector', vista: ESCRITORIO, url: '/intranet/certifications/create', pasos: buscarSolicitud },
    { nombre: '03-asignar-kit-listo', rol: 'inspector', vista: ESCRITORIO, url: '/intranet/certifications/create', pagina: true, pasos: async (p) => { await buscarSolicitud(p); await ingresarKit(p); await p.clic('input[wire\\:model="form.yardZoneId"]'); } },
    { nombre: '03-asignar-hecho', rol: 'inspector', vista: ESCRITORIO, url: '/intranet/certifications/create', pasos: async (p) => { await buscarSolicitud(p); await ingresarKit(p); await p.clic('input[wire\\:model="form.yardZoneId"]'); await p.clic('[wire\\:click="start"]'); await esperar(2500); await p.calma(); } },
    { nombre: '03-inspecciones-internas', rol: 'inspector', vista: ESCRITORIO, url: '/intranet/inspections/internal' },
    { nombre: '03-inspecciones-externas', rol: 'inspector', vista: ESCRITORIO, url: '/intranet/inspections/external' },
    { nombre: '03-inspeccion-telefono', rol: 'inspector', vista: TELEFONO, url: '/intranet/inspections/internal/6' },
    { nombre: '03-inspeccion', rol: 'inspector', vista: ESCRITORIO, url: '/intranet/inspections/internal/6' },
    { nombre: '03-certificaciones-lista', rol: 'inspector', vista: ESCRITORIO, url: '/intranet/certifications/list' },
    { nombre: '03-certificaciones-tablero', rol: 'inspector', vista: ESCRITORIO, url: '/intranet/certifications' },
    { nombre: '03-certificacion-cerrada', rol: 'inspector', vista: ESCRITORIO, url: '/intranet/certifications/1' },
    // La reinspección: la certificación 8 está en reinspección (ManualSeeder, REINSPECTIONS).
    { nombre: '03-reinspeccion-unidades-telefono', rol: 'inspector', vista: TELEFONO, url: '/intranet/inspections/internal' },
    { nombre: '03-reinspeccion-telefono', rol: 'inspector', vista: TELEFONO, url: '/intranet/inspections/internal/8' },
    { nombre: '03-reinspeccion-asignaciones', rol: 'inspector', vista: ESCRITORIO, url: '/intranet/certifications/list' },

    // Cap. 4 · Checkpoint
    { nombre: '04-checkpoint-pendientes-telefono', rol: 'checkpoint', vista: TELEFONO, url: '/intranet/checkpoints/pending' },
    { nombre: '04-checkpoint-pendientes', rol: 'checkpoint', vista: ESCRITORIO, url: '/intranet/checkpoints/pending' },
    { nombre: '04-checkpoint-en-proceso-telefono', rol: 'checkpoint', vista: TELEFONO, url: '/intranet/checkpoints/pending', pasos: async (p) => { await p.clic('button[wire\\:click="open(4)"]'); await esperar(2500); await p.calma(); } },
    { nombre: '04-checkpoint-final-telefono', rol: 'checkpoint', vista: TELEFONO, url: '/intranet/checkpoints/pending', pasos: async (p) => { await p.clic('button[wire\\:click="open(4)"]'); await esperar(2500); await irAlUltimoPaso(p); } },
    // El checkpoint 7 es el que inicia 04-checkpoint-en-proceso-telefono: los 4 a 6 son los de la reinspección.
    { nombre: '04-checkpoint-en-proceso', rol: 'checkpoint', vista: ESCRITORIO, url: '/intranet/checkpoints/7' },
    // La reinspección: el checkpoint 6 tiene una serie incorrecta y el 4 vuelve de la reinspección (ManualSeeder).
    { nombre: '04-reinspeccion-motivo-telefono', rol: 'checkpoint', vista: TELEFONO, url: '/intranet/checkpoints/6', pasos: async (p) => { await irAlUltimoPaso(p); await p.clic('button', 'Iniciar reinspección'); await esperar(800); await p.escribir('#reinspection-start-reason', 'La cinta del ventilador está despegada.'); await p.calma(); } },
    { nombre: '04-reinspeccion-vuelve-telefono', rol: 'checkpoint', vista: TELEFONO, url: '/intranet/checkpoints/pending' },
    { nombre: '04-reinspeccion-segunda-vuelta-telefono', rol: 'checkpoint', vista: TELEFONO, url: '/intranet/checkpoints/4' },
    { nombre: '04-checkpoints-lista', rol: 'checkpoint', vista: ESCRITORIO, url: '/intranet/checkpoints' },
    { nombre: '04-checkpoint-cerrado', rol: 'checkpoint', vista: ESCRITORIO, url: '/intranet/checkpoints/1' },

    // Cap. 5 · Reportes
    { nombre: '05-reporte-certificaciones', rol: 'administrador', vista: ESCRITORIO, url: '/intranet/reports/certifications' },
    { nombre: '05-reporte-despachos', rol: 'administrador', vista: ESCRITORIO, url: '/intranet/reports/kit-dispatches' },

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
    ].map(([nombre, url]) => ({ nombre: `06-${nombre}`, rol: 'administrador', vista: ESCRITORIO, url })),
    // Un paso de verificación del checkpoint, con los tipos de dispositivo que verifica (T145).
    { nombre: '06-seccion-verificacion', rol: 'administrador', vista: ESCRITORIO_ALTO, url: '/intranet/certification-sections', pasos: async (p) => { await p.escribir('input[placeholder="Buscar por nombre"]', 'Verificación de cintas'); await esperar(1500); await p.calma(); await p.clic('tbody tr button[title="Editar"]'); await esperar(1500); await p.calma(); } },
    { nombre: '06-embarcador-nuevo', rol: 'administrador', vista: ESCRITORIO, url: '/intranet/shippers', pasos: abrirNuevo('Nuev') },

    // Cap. 7 · Administración
    { nombre: '07-usuarios', rol: 'administrador', vista: ESCRITORIO, url: '/intranet/users' },
    { nombre: '07-roles', rol: 'administrador', vista: ESCRITORIO, url: '/intranet/roles' },
    { nombre: '07-rol-editar', rol: 'administrador', vista: ESCRITORIO, url: '/intranet/roles/4/edit' },
    { nombre: '07-sedes', rol: 'administrador', vista: ESCRITORIO, url: '/intranet/branches' },
    // La base del manual tiene dos sucursales (ManualSeeder, secondBranch).
    { nombre: '07-cambiar-sucursal', rol: 'administrador', vista: ESCRITORIO, url: '/intranet/branches/choose' },
    { nombre: '07-empresa', rol: 'administrador', vista: ESCRITORIO, url: '/intranet/company' },
];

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

    if (TEXTOS) {
        writeFileSync(TEXTOS, JSON.stringify(textos, null, 1));
    }
    console.log(`${lista.length - fallidas.length} de ${lista.length} capturas.${fallidas.length ? ` Fallaron: ${fallidas.join(', ')}` : ''}`);
    process.exitCode = fallidas.length ? 1 : 0;
}

await main();
