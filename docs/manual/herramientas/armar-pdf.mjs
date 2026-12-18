// Exporta a PDF con Chrome el manual general y los manuales por rol (bodega, inspector certificado e inspector
// checkpoint, que salen del mismo index.html con ?rol=, ver manual.js), cada uno en dos pasadas:
// 1. lo imprime con una marca invisible en cada título y busca en qué página quedó cada una (con pdftotext, que trae
//    Git para Windows); esos números van a paginas.js, para el índice y los separadores;
// 2. lo vuelve a imprimir, ya sin marcas, en docs/manual/manual-sigla-2.0.pdf (el general) o
//    docs/manual/manual-sigla-2.0-<rol>.pdf, o en la carpeta que se indique (útil cuando un PDF está abierto en un
//    visor y Windows no deja reemplazarlo).
// Uso: node docs/manual/herramientas/armar-pdf.mjs [carpeta-de-salida]

import { execFileSync } from 'node:child_process';
import { writeFileSync, unlinkSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { dirname, join, resolve } from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';
import { abrirChrome } from './chrome.mjs';

const carpeta = resolve(dirname(fileURLToPath(import.meta.url)), '..');
const manual = pathToFileURL(join(carpeta, 'index.html')).href;
const destino = process.argv[2] ? resolve(process.argv[2]) : carpeta;
const MANUALES = [
    { rol: 'general', archivo: 'manual-sigla-2.0.pdf' },
    { rol: 'bodega', archivo: 'manual-sigla-2.0-bodega.pdf' },
    { rol: 'inspector', archivo: 'manual-sigla-2.0-inspector-certificado.pdf' },
    { rol: 'checkpoint', archivo: 'manual-sigla-2.0-inspector-checkpoint.pdf' },
];
const PDFTOTEXT = process.env.PDFTOTEXT ?? 'C:/Program Files/Git/mingw64/bin/pdftotext.exe';

const pestana = await abrirChrome();

try {
    const todas = {};
    for (const { rol } of MANUALES) {
        const borrador = join(tmpdir(), `manual-marcas-${rol}-${Date.now()}.pdf`);
        await pestana.ir(`${manual}?marcas&rol=${rol}`);
        await pestana.imprimirPdf(borrador);

        const texto = execFileSync(PDFTOTEXT, ['-enc', 'UTF-8', borrador, '-'], { encoding: 'utf8', maxBuffer: 64 * 1024 * 1024 });
        unlinkSync(borrador);
        const hojas = texto.split('\f').filter((hoja, i, lista) => i < lista.length - 1 || hoja.trim() !== '');
        const paginas = { total: hojas.length };
        hojas.forEach((hoja, i) => {
            for (const [, id] of hoja.matchAll(/@@([\w-]+)@@/g)) {
                paginas[id] ??= i + 1;
            }
        });
        todas[rol] = paginas;
    }
    writeFileSync(join(carpeta, 'paginas.js'), `// Lo escribe herramientas/armar-pdf.mjs: la página de cada título, por manual. No se edita a mano.\nwindow.PAGINAS = ${JSON.stringify(todas, null, 4)};\n`);

    for (const { rol, archivo } of MANUALES) {
        const salida = join(destino, archivo);
        await pestana.ir(`${manual}?rol=${rol}`);
        await pestana.imprimirPdf(salida);
        console.log(`PDF listo: ${salida} (${todas[rol].total} páginas).`);
    }
} finally {
    await pestana.cerrarChrome();
}
