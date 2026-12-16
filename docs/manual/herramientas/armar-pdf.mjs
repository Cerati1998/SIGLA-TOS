// Exporta el manual a PDF con Chrome, en dos pasadas:
// 1. imprime el manual con una marca invisible en cada título y busca en qué página quedó cada una (con pdftotext,
//    que trae Git para Windows), y escribe esos números en paginas.js, para el índice y los separadores;
// 2. vuelve a imprimirlo, ya sin marcas, en docs/manual/manual-sigla-2.0.pdf, o en el archivo que se indique (útil
//    cuando el PDF está abierto en un visor y Windows no deja reemplazarlo).
// Uso: node docs/manual/herramientas/armar-pdf.mjs [salida.pdf]

import { execFileSync } from 'node:child_process';
import { existsSync, readFileSync, writeFileSync, unlinkSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { dirname, join, resolve } from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';
import { abrirChrome } from './chrome.mjs';

const carpeta = resolve(dirname(fileURLToPath(import.meta.url)), '..');
const manual = pathToFileURL(join(carpeta, 'index.html')).href;
const salida = process.argv[2] ? resolve(process.argv[2]) : join(carpeta, 'manual-sigla-2.0.pdf');
const PDFTOTEXT = process.env.PDFTOTEXT ?? 'C:/Program Files/Git/mingw64/bin/pdftotext.exe';

const marcadores = join(carpeta, 'capturas', 'marcadores.json');
if (existsSync(marcadores)) {
    writeFileSync(join(carpeta, 'capturas', 'marcadores.js'), `// Lo escribe herramientas/armar-pdf.mjs desde marcadores.json. No se edita a mano.\nwindow.MARCADORES = ${readFileSync(marcadores, 'utf8').trim()};\n`);
}

const pestana = await abrirChrome();

try {
    const borrador = join(tmpdir(), `manual-marcas-${Date.now()}.pdf`);
    await pestana.ir(`${manual}?marcas`);
    await pestana.imprimirPdf(borrador);

    const texto = execFileSync(PDFTOTEXT, ['-enc', 'UTF-8', borrador, '-'], { encoding: 'utf8', maxBuffer: 64 * 1024 * 1024 });
    unlinkSync(borrador);
    const hojas = texto.split('\f').filter((hoja, i, todas) => i < todas.length - 1 || hoja.trim() !== '');
    const paginas = { total: hojas.length };
    hojas.forEach((hoja, i) => {
        for (const [, id] of hoja.matchAll(/@@([\w-]+)@@/g)) {
            paginas[id] ??= i + 1;
        }
    });
    writeFileSync(join(carpeta, 'paginas.js'), `// Lo escribe herramientas/armar-pdf.mjs: la página de cada título. No se edita a mano.\nwindow.PAGINAS = ${JSON.stringify(paginas, null, 4)};\n`);

    await pestana.ir(manual);
    await pestana.imprimirPdf(salida);
    console.log(`PDF listo: ${salida} (${paginas.total} páginas).`);
} finally {
    await pestana.cerrarChrome();
}
