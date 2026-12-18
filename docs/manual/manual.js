// Arma el índice del manual y la lista de secciones de cada separador de capítulo, a partir de los títulos.
// Los números de página salen de paginas.js, que escribe herramientas/armar-pdf.mjs al exportar el PDF.
// Con ?marcas en la dirección, pone en cada título una marca invisible para que armar-pdf.mjs encuentre su página.

// Manuales por rol: con ?rol=<clave> en la dirección, el manual deja solo los capítulos y las secciones de ese rol y
// los renumera (capítulos, secciones y, más abajo, figuras). Cada capítulo dice sus roles en data-roles; un h2 con
// data-roles propio se aparta de su capítulo (data-roles="" es solo para el manual general). Las referencias a un
// capítulo que el manual del rol no trae pasan a decir «del manual general». Va antes del índice, que se arma con lo
// que queda.
window.MANUALES_POR_ROL = {
    bodega: { codigo: 'MM-MAN-001-BOD', nombre: 'Usuario de bodega', bajada: 'Guía del Usuario de bodega: recibir los lotes de dispositivos, armar los kits, despacharlos y consultar sus despachos.' },
    inspector: { codigo: 'MM-MAN-001-ICE', nombre: 'Inspector certificado', bajada: 'Guía del Inspector certificado: consultar la solicitud de retiro, asignar el kit al contenedor e inspeccionarlo.' },
    checkpoint: { codigo: 'MM-MAN-001-ICK', nombre: 'Inspector checkpoint', bajada: 'Guía del Inspector checkpoint: revisar los contenedores certificados antes del embarque.' },
};

(function () {
    const rol = new URLSearchParams(location.search).get('rol');
    const manual = window.MANUALES_POR_ROL[rol];
    if (!manual) {
        return;
    }

    const esDelRol = (elemento, siNoDice) => (elemento.hasAttribute('data-roles') ? elemento.dataset.roles.split(/\s+/).includes(rol) : siNoDice);

    // 1. Quita las secciones y los capítulos que no son del rol, y anota el número nuevo de cada capítulo.
    const numeroNuevo = {};
    document.querySelectorAll('section.capitulo').forEach((capitulo) => {
        const delCapitulo = esDelRol(capitulo, false);
        let quedaAlguna = false;
        capitulo.querySelectorAll(':scope > h2').forEach((titulo) => {
            if (esDelRol(titulo, delCapitulo)) {
                quedaAlguna = true;

                return;
            }
            let elemento = titulo;
            do {
                const siguiente = elemento.nextElementSibling;
                elemento.remove();
                elemento = siguiente;
            } while (elemento && !elemento.matches('h2'));
        });

        const separador = document.querySelector(`section.separador[data-capitulo="${capitulo.dataset.capitulo}"]`);
        if (!quedaAlguna) {
            capitulo.remove();
            separador?.remove();

            return;
        }
        numeroNuevo[capitulo.dataset.capitulo] = String(Object.keys(numeroNuevo).length + 1);
    });

    // 2. Las referencias del texto a un capítulo («capítulo 2»).
    const recorrido = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT);
    const textos = [];
    for (let nodo = recorrido.nextNode(); nodo; nodo = recorrido.nextNode()) {
        if (/cap[ií]tulo \d/i.test(nodo.textContent) && !nodo.parentElement.closest('.eyebrow, .separador, .portada')) {
            textos.push(nodo);
        }
    }
    textos.forEach((nodo) => {
        nodo.textContent = nodo.textContent.replace(/(cap[ií]tulo) (\d+)/gi, (todo, palabra, numero) => (numeroNuevo[numero] ? `${palabra} ${numeroNuevo[numero]}` : `${palabra} ${numero} del manual general`));
    });

    // 3. Renumera capítulos, separadores, secciones y subsecciones.
    document.querySelectorAll('section.capitulo').forEach((capitulo) => {
        const viejo = capitulo.dataset.capitulo;
        const nuevo = numeroNuevo[viejo];
        const separador = document.querySelector(`section.separador[data-capitulo="${viejo}"]`);
        capitulo.dataset.capitulo = nuevo;
        if (nuevo !== viejo) {
            capitulo.classList.replace(`pagina-cap${viejo}`, `pagina-cap${viejo}-n${nuevo}`);
        }
        const cejilla = capitulo.querySelector('.eyebrow');
        if (cejilla) {
            cejilla.textContent = `Capítulo ${nuevo}`;
        }
        if (separador) {
            separador.dataset.capitulo = nuevo;
            separador.querySelector('.separador__numero').textContent = nuevo.padStart(2, '0');
        }
        let seccion = 0;
        let prefijoViejo = '';
        let prefijoNuevo = '';
        capitulo.querySelectorAll('h2 .n, h3 .n').forEach((numero) => {
            if (numero.parentElement.tagName === 'H2') {
                seccion++;
                prefijoViejo = numero.textContent;
                prefijoNuevo = `${nuevo}.${seccion}`;
                numero.textContent = prefijoNuevo;
            } else if (prefijoViejo && numero.textContent.startsWith(`${prefijoViejo}.`)) {
                numero.textContent = prefijoNuevo + numero.textContent.slice(prefijoViejo.length);
            }
        });
    });

    // 4. La portada y el título del documento.
    const titulo = document.querySelector('.portada h1');
    if (titulo) {
        titulo.textContent = `Manual de usuario de SIGLA 2.0: ${manual.nombre}`;
    }
    const bajada = document.querySelector('.portada__bajada');
    if (bajada) {
        bajada.textContent = manual.bajada;
    }
    document.title = `Manual de SIGLA 2.0 · ${manual.nombre}`;

    // 5. El código del documento: el de su rol en la portada, la ficha, los separadores y el pie de cada página.
    document.querySelectorAll('.codigo-doc').forEach((codigo) => {
        codigo.textContent = manual.codigo;
    });
    const pie = document.createElement('style');
    pie.textContent = `@page { @bottom-center { content: '${manual.codigo} · V1.1'; } }`;
    document.head.appendChild(pie);
})();

(function () {
    const paginas = (window.PAGINAS || {})[new URLSearchParams(location.search).get('rol') || 'general'] || {};
    const conMarcas = location.search.includes('marcas');
    const pagina = (id) => (paginas[id] !== undefined ? String(paginas[id]) : '');

    const marcar = (elemento, id) => {
        if (!conMarcas) {
            return;
        }
        const marca = document.createElement('span');
        marca.className = 'marca-pagina';
        marca.textContent = `@@${id}@@`;
        elemento.appendChild(marca);
    };

    const fila = (num, titulo, id) => {
        const enlace = document.createElement('a');
        enlace.href = `#${id}`;
        enlace.className = 'fila';
        enlace.innerHTML = `<span class="num"></span><span class="titulo"></span><span class="pag"></span>`;
        enlace.querySelector('.num').textContent = num;
        enlace.querySelector('.titulo').textContent = titulo;
        enlace.querySelector('.pag').textContent = pagina(id);

        return enlace;
    };

    const indice = document.getElementById('indice');

    document.querySelectorAll('section.capitulo').forEach((capitulo) => {
        const numero = capitulo.dataset.capitulo;
        const titulo = capitulo.querySelector('.capitulo-titulo');
        const separador = document.querySelector(`section.separador[data-capitulo="${numero}"]`);
        const idSeparador = `separador-${numero}`;

        if (separador) {
            separador.id = idSeparador;
            marcar(separador.querySelector('h1'), idSeparador);
        }

        const item = document.createElement('li');
        item.appendChild(fila(numero.padStart(2, '0'), titulo.textContent, separador ? idSeparador : capitulo.id));
        const secciones = document.createElement('ul');
        const lista = separador ? separador.querySelector('.separador__secciones') : null;

        capitulo.querySelectorAll('h2[id]').forEach((h2) => {
            const num = h2.querySelector('.n')?.textContent ?? '';
            const texto = h2.textContent.replace(num, '').trim();
            marcar(h2, h2.id);

            const li = document.createElement('li');
            li.appendChild(fila(num, texto, h2.id));
            secciones.appendChild(li);

            if (lista) {
                const liSeparador = document.createElement('li');
                liSeparador.innerHTML = '<span class="num"></span><span class="titulo"></span><span class="pag"></span>';
                liSeparador.querySelector('.num').textContent = num;
                liSeparador.querySelector('.titulo').textContent = texto;
                liSeparador.querySelector('.pag').textContent = pagina(h2.id);
                lista.appendChild(liSeparador);
            }
        });

        item.appendChild(secciones);
        indice?.appendChild(item);

        if (separador) {
            const pie = separador.querySelector('.separador__pagina');
            if (pie) {
                pie.textContent = pagina(idSeparador) ? `PÁGINA ${pagina(idSeparador)} DE ${paginas.total ?? ''}` : '';
            }
        }
    });
})();

// Figuras: numera cada captura en su pie («Figura 1.»). Las capturas van sin marcadores: lo que muestran se explica
// en el texto.
(function () {
    document.querySelectorAll('figure[data-captura]').forEach((figura, indice) => {
        const pie = figura.querySelector('figcaption');
        if (pie) {
            pie.innerHTML = `<b>Figura ${indice + 1}.</b> ${pie.innerHTML}`;
        }
    });
})();

// Paginación: cada título de sección viaja a la página siguiente junto con su texto y su primera captura, tabla o
// figura, para que no quede un título al pie de una hoja y su captura en la otra. Si no hay ninguna antes del título
// siguiente, el título se queda con su primer párrafo.
(function () {
    const visual = 'figure, .dos-capturas, .par, .solo-telefono, table, .flujo, .clave';

    document.querySelectorAll('section.capitulo h2').forEach((titulo) => {
        const grupo = [titulo];
        let siguiente = titulo.nextElementSibling;

        while (siguiente && !siguiente.matches('h2, h1')) {
            grupo.push(siguiente);
            if (siguiente.matches(visual)) {
                break;
            }
            siguiente = siguiente.nextElementSibling;
        }

        if (!grupo[grupo.length - 1].matches(visual)) {
            grupo.splice(2);
        }

        const juntos = document.createElement('div');
        juntos.className = 'juntos';
        titulo.before(juntos);
        grupo.forEach((elemento) => juntos.appendChild(elemento));
    });
})();
