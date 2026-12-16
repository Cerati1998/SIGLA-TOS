// Arma el índice del manual y la lista de secciones de cada separador de capítulo, a partir de los títulos.
// Los números de página salen de paginas.js, que escribe herramientas/armar-pdf.mjs al exportar el PDF.
// Con ?marcas en la dirección, pone en cada título una marca invisible para que armar-pdf.mjs encuentre su página.

(function () {
    const paginas = window.PAGINAS || {};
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

// Figuras: numera cada captura y le pone sus marcadores y su leyenda, desde capturas/marcadores.js
// (lo escribe herramientas/armar-pdf.mjs a partir de capturas/marcadores.json, que escribe capturar.mjs).
(function () {
    const marcadores = window.MARCADORES || {};
    let numero = 0;

    document.querySelectorAll('figure[data-captura]').forEach((figura) => {
        numero++;
        const nombre = figura.dataset.captura;
        const caja = figura.querySelector('.captura');
        const pie = figura.querySelector('figcaption');
        const lista = marcadores[nombre] || [];
        const elegidos = figura.dataset.marcadores ? figura.dataset.marcadores.split(',').map(Number) : null;
        const visibles = lista.filter((m) => !elegidos || elegidos.includes(m.n));

        if (pie) {
            pie.innerHTML = `<b>Figura ${numero}.</b> ${pie.innerHTML}`;
        }

        if (figura.dataset.sinMarcadores !== undefined || visibles.length === 0) {
            return;
        }

        const leyenda = document.createElement('ol');
        leyenda.className = 'leyenda';
        visibles.forEach((m, i) => {
            const punto = document.createElement('span');
            punto.className = 'marcador';
            punto.textContent = i + 1;
            punto.style.left = `${m.x}%`;
            punto.style.top = `${m.y}%`;
            caja.appendChild(punto);
            const item = document.createElement('li');
            item.textContent = m.texto;
            leyenda.appendChild(item);
        });
        figura.appendChild(leyenda);
    });
})();

// Paginación: cada título de sección viaja a la página siguiente junto con su texto y su primera captura, tabla o
// figura, para que no quede un título al pie de una hoja y su captura en la otra. Si no hay ninguna antes del título
// siguiente, el título se queda con su primer párrafo.
(function () {
    const visual = 'figure, .par, .solo-telefono, table, .flujo, .clave';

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
