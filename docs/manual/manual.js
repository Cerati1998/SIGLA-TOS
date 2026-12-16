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
