// Control mínimo de Chrome por el protocolo de DevTools (CDP), sin paquetes: usa el WebSocket de Node 22.
// Lo usan capturar.mjs y armar-pdf.mjs.

import { spawn } from 'node:child_process';
import { mkdtempSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

export const RUTA_CHROME = process.env.CHROME ?? 'C:/Program Files/Google/Chrome/Application/chrome.exe';

const esperar = (ms) => new Promise((resolver) => setTimeout(resolver, ms));

/** Abre Chrome sin ventana y devuelve una pestaña lista para usar. */
export async function abrirChrome() {
    const perfil = mkdtempSync(join(tmpdir(), 'sigla-manual-'));
    const puerto = 9300 + Math.floor(Math.random() * 500);
    const proceso = spawn(RUTA_CHROME, [
        '--headless=new',
        `--remote-debugging-port=${puerto}`,
        `--user-data-dir=${perfil}`,
        '--no-first-run',
        '--no-default-browser-check',
        '--hide-scrollbars',
        '--lang=es-PE',
        'about:blank',
    ], { stdio: 'ignore' });

    let objetivos = [];
    for (let intento = 0; intento < 50 && objetivos.length === 0; intento++) {
        await esperar(200);
        try {
            objetivos = (await (await fetch(`http://127.0.0.1:${puerto}/json`)).json()).filter((o) => o.type === 'page');
        } catch {
            objetivos = [];
        }
    }
    if (objetivos.length === 0) {
        proceso.kill();
        throw new Error('Chrome no respondió.');
    }

    const pestana = await Pestana.conectar(objetivos[0].webSocketDebuggerUrl);
    pestana.cerrarChrome = async () => {
        pestana.socket.close();
        proceso.kill();
        await esperar(500);
        try {
            rmSync(perfil, { recursive: true, force: true, maxRetries: 5, retryDelay: 300 });
        } catch {
            // Chrome a veces deja un archivo tomado: la carpeta temporal se borra después.
        }
    };

    return pestana;
}

export class Pestana {
    static async conectar(url) {
        const pestana = new Pestana();
        pestana.socket = new WebSocket(url);
        pestana.siguiente = 0;
        pestana.pendientes = new Map();
        pestana.oyentes = [];
        pestana.socket.addEventListener('message', (evento) => {
            const mensaje = JSON.parse(evento.data);
            if (mensaje.id !== undefined && pestana.pendientes.has(mensaje.id)) {
                const { resolver, rechazar } = pestana.pendientes.get(mensaje.id);
                pestana.pendientes.delete(mensaje.id);
                mensaje.error ? rechazar(new Error(mensaje.error.message)) : resolver(mensaje.result);
            } else if (mensaje.method) {
                pestana.oyentes.forEach((oyente) => oyente(mensaje));
            }
        });
        await new Promise((resolver) => pestana.socket.addEventListener('open', resolver, { once: true }));
        await pestana.enviar('Page.enable');
        await pestana.enviar('Runtime.enable');

        return pestana;
    }

    enviar(metodo, parametros = {}) {
        const id = ++this.siguiente;
        this.socket.send(JSON.stringify({ id, method: metodo, params: parametros }));

        return new Promise((resolver, rechazar) => this.pendientes.set(id, { resolver, rechazar }));
    }

    esperarEvento(metodo, ms = 30000) {
        return new Promise((resolver, rechazar) => {
            const plazo = setTimeout(() => rechazar(new Error(`No llegó ${metodo}.`)), ms);
            const oyente = (mensaje) => {
                if (mensaje.method === metodo) {
                    clearTimeout(plazo);
                    this.oyentes = this.oyentes.filter((o) => o !== oyente);
                    resolver(mensaje.params);
                }
            };
            this.oyentes.push(oyente);
        });
    }

    /** Fija el tamaño de la pantalla: escritorio o teléfono. */
    async tamano(ancho, alto, telefono = false, escala = null) {
        await this.enviar('Emulation.setDeviceMetricsOverride', { width: ancho, height: alto, deviceScaleFactor: escala ?? (telefono ? 3 : 2), mobile: telefono });
        await this.enviar('Emulation.setTouchEmulationEnabled', { enabled: telefono });
    }

    async ir(url) {
        const cargada = this.esperarEvento('Page.loadEventFired');
        await this.enviar('Page.navigate', { url });
        await cargada;
        await this.calma();
    }

    /** Evalúa una expresión en la página y devuelve su valor. */
    async js(expresion) {
        const { result, exceptionDetails } = await this.enviar('Runtime.evaluate', { expression: expresion, awaitPromise: true, returnByValue: true });
        if (exceptionDetails) {
            throw new Error(`Error en la página: ${exceptionDetails.exception?.description ?? exceptionDetails.text}`);
        }

        return result.value;
    }

    /** Espera a que Livewire y las animaciones terminen. */
    async calma(ms = 600) {
        await esperar(ms);
        await this.js(`new Promise((listo) => { let vueltas = 0; const mirar = () => { const ocupado = document.querySelector('[wire\\\\:loading]:not([style*="display: none"])'); if (++vueltas > 40 || !ocupado) { listo(true); } else { setTimeout(mirar, 100); } }; mirar(); })`);
        await this.js('document.fonts.ready.then(() => true)');
        await esperar(300);
    }

    async esperarSelector(selector, ms = 15000) {
        const inicio = Date.now();
        while (Date.now() - inicio < ms) {
            if (await this.js(`!!document.querySelector(${JSON.stringify(selector)})`)) {
                return;
            }
            await esperar(150);
        }
        throw new Error(`No apareció ${selector}.`);
    }

    async escribir(selector, texto) {
        await this.esperarSelector(selector);
        await this.js(`(() => { const campo = document.querySelector(${JSON.stringify(selector)}); campo.focus(); campo.value = ''; campo.dispatchEvent(new Event('input', { bubbles: true })); })()`);
        await this.enviar('Input.insertText', { text: texto });
        await this.js(`document.querySelector(${JSON.stringify(selector)}).dispatchEvent(new Event('change', { bubbles: true }))`);
    }

    /** Hace clic en el primer elemento que calza con el selector y, si se da, contiene el texto. */
    async clic(selector, texto = null) {
        const buscar = `[...document.querySelectorAll(${JSON.stringify(selector)})].find((e) => e.offsetParent !== null && (${JSON.stringify(texto)} === null || e.textContent.trim().includes(${JSON.stringify(texto)})))`;
        const inicio = Date.now();
        while (!(await this.js(`!!${buscar}`))) {
            if (Date.now() - inicio > 15000) {
                throw new Error(`No encontré ${selector} ${texto ?? ''}.`);
            }
            await esperar(150);
        }
        await this.js(`${buscar}.click()`);
        await this.calma();
    }

    /** Borra las cookies, para entrar con otro usuario. */
    async borrarCookies() {
        await this.enviar('Network.clearBrowserCookies');
    }

    /** Guarda una captura de toda la pantalla o de un elemento: JPEG si el archivo termina en .jpg, si no PNG. */
    async capturar(archivo, selector = null, calidad = 85) {
        let clip;
        if (selector) {
            const caja = await this.js(`(() => { const r = document.querySelector(${JSON.stringify(selector)}).getBoundingClientRect(); return { x: r.x + scrollX, y: r.y + scrollY, width: r.width, height: r.height }; })()`);
            clip = { ...caja, scale: 1 };
        }
        const jpeg = /\.jpe?g$/i.test(archivo);
        const { data } = await this.enviar('Page.captureScreenshot', { format: jpeg ? 'jpeg' : 'png', quality: jpeg ? calidad : undefined, clip, captureBeyondViewport: !!selector });
        writeFileSync(archivo, Buffer.from(data, 'base64'));
    }

    async imprimirPdf(archivo) {
        const { data } = await this.enviar('Page.printToPDF', { preferCSSPageSize: true, printBackground: true, displayHeaderFooter: false });
        writeFileSync(archivo, Buffer.from(data, 'base64'));
    }
}
