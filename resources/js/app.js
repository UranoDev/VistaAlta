//

/*
 * Renglones repetibles del formulario de /registro (lotes y contactos).
 *
 * El HTML de cada renglón lo arma el servidor; el <template> trae uno vacío con
 * `__I__` donde va el índice, y aquí solo se clona. Sin este script el formulario
 * sigue sirviendo con un lote, que es el mínimo.
 */
document.querySelectorAll('[data-repetible]').forEach((bloque) => {
    const items = bloque.querySelector('[data-items]');
    const plantilla = bloque.querySelector('template[data-plantilla]');
    const minimo = Number(bloque.dataset.minimo || 0);
    // Los títulos ordinales («Primer Lote») los trae el servidor, para no
    // escribirlos en dos lugares.
    const ordinales = bloque.dataset.ordinales ? JSON.parse(bloque.dataset.ordinales) : [];
    let siguiente = Number(bloque.dataset.siguiente || 0);

    const actualizar = () => {
        const filas = items.querySelectorAll('[data-item]');

        filas.forEach((fila, n) => {
            const numero = fila.querySelector('[data-numero]');
            if (numero) numero.textContent = String(n + 1);

            const ordinal = fila.querySelector('[data-ordinal]');
            if (ordinal) ordinal.textContent = ordinales[n] ?? `${n + 1}.º`;

            // Con el mínimo exacto no hay nada que quitar.
            fila.querySelector('[data-quitar]')?.classList.toggle('hidden', filas.length <= minimo);
        });
    };

    bloque.querySelector('[data-agregar]')?.addEventListener('click', () => {
        const html = plantilla.innerHTML.replaceAll('__I__', String(siguiente++));
        items.insertAdjacentHTML('beforeend', html);
        actualizar();

        items.lastElementChild?.querySelector('input:not([type=radio])')?.focus();
    });

    items.addEventListener('click', (evento) => {
        const quitar = evento.target.closest('[data-quitar]');
        if (!quitar) return;

        quitar.closest('[data-item]')?.remove();
        actualizar();
    });

    actualizar();
});

/*
 * Un doble toque en «Enviar» no debe mandar dos registros.
 */
document.querySelectorAll('form[data-una-vez]').forEach((formulario) => {
    formulario.addEventListener('submit', () => {
        formulario.querySelectorAll('button[type=submit]').forEach((boton) => {
            boton.disabled = true;
        });
    });
});

// Al volver con «atrás» el navegador puede devolver la página con el botón apagado.
window.addEventListener('pageshow', () => {
    document.querySelectorAll('form[data-una-vez] button[type=submit]').forEach((boton) => {
        boton.disabled = false;
    });
});

/*
 * «En este momento» de /vigilancia: cada minuto vuelve a pedir la página y
 * cambia solo la tarjeta, para que la hora y quien está de guardia no se queden
 * viejos en una pestaña abierta.
 *
 * El cálculo sigue siendo del servidor: aquí no hay horarios ni reloj propio,
 * y por lo tanto nada que el visitante no viera ya al recargar. Sin este
 * script, o si una petición falla, la tarjeta se queda como llegó.
 */
document.querySelectorAll('[data-en-este-momento]').forEach((tarjeta) => {
    const actualizar = async () => {
        if (document.hidden) {
            return;
        }

        try {
            const respuesta = await fetch(window.location.href, { headers: { Accept: 'text/html' }, cache: 'no-store' });

            if (!respuesta.ok) {
                return;
            }

            const documento = new DOMParser().parseFromString(await respuesta.text(), 'text/html');
            const nueva = documento.querySelector('[data-en-este-momento]');

            if (nueva !== null && nueva.innerHTML !== tarjeta.innerHTML) {
                tarjeta.innerHTML = nueva.innerHTML;
            }
        } catch {
            // Sin red, se queda la última lectura.
        }
    };

    window.setInterval(actualizar, 60_000);
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) {
            actualizar();
        }
    });
});

/*
 * Calendario de las solicitudes de sábado y de maquinaria: el campo de fecha del navegador no puede
 * apagar días sueltos, así que se cambia por una cuadrícula donde solo se tocan
 * los que manda el servidor. Los feriados obligatorios salen tachados.
 */
document.querySelectorAll('[data-calendario]').forEach((bloque) => {
    const campo = bloque.querySelector('input');
    const dias = new Set(JSON.parse(bloque.dataset.dias));
    const feriados = new Set(JSON.parse(bloque.dataset.feriados));

    if (dias.size === 0) return;

    const ordenados = [...dias].sort();
    const primero = ordenados[0].slice(0, 7);
    const ultimo = ordenados[ordenados.length - 1].slice(0, 7);
    let elegido = dias.has(campo.value) ? campo.value : '';
    let mes = (elegido || ordenados[0]).slice(0, 7);

    campo.type = 'hidden';
    campo.value = elegido;

    const tablero = document.createElement('div');
    tablero.className = 'border border-linea bg-papel-alto p-2';
    bloque.append(tablero);

    const boton = (texto, clases, apagado, alTocar) => {
        const b = document.createElement('button');
        b.type = 'button';
        b.textContent = texto;
        b.className = clases;
        b.disabled = apagado;
        b.addEventListener('click', alTocar);
        return b;
    };

    const nombre = (fecha, formato) => fecha.toLocaleDateString('es-MX', formato);

    const pintar = () => {
        const [anio, numero] = mes.split('-').map(Number);
        const cambiarMes = (paso) => () => {
            const otro = new Date(anio, numero - 1 + paso, 1);
            mes = `${otro.getFullYear()}-${String(otro.getMonth() + 1).padStart(2, '0')}`;
            pintar();
        };

        const flecha = 'size-11 text-xl disabled:opacity-25';
        const titulo = document.createElement('span');
        titulo.className = 'font-semibold first-letter:uppercase';
        titulo.textContent = nombre(new Date(anio, numero - 1, 1), { month: 'long', year: 'numeric' });

        const anterior = boton('‹', flecha, mes <= primero, cambiarMes(-1));
        anterior.setAttribute('aria-label', 'Mes anterior');
        const siguiente = boton('›', flecha, mes >= ultimo, cambiarMes(1));
        siguiente.setAttribute('aria-label', 'Mes siguiente');

        const cabecera = document.createElement('div');
        cabecera.className = 'flex items-center justify-between';
        cabecera.append(anterior, titulo, siguiente);

        const rejilla = document.createElement('div');
        rejilla.className = 'grid grid-cols-7 gap-1 text-center';

        ['lu', 'ma', 'mi', 'ju', 'vi', 'sá', 'do'].forEach((dia) => {
            const celda = document.createElement('span');
            celda.className = 'text-xs text-grafito/70';
            celda.textContent = dia;
            rejilla.append(celda);
        });

        const huecos = (new Date(anio, numero - 1, 1).getDay() + 6) % 7;
        for (let i = 0; i < huecos; i++) rejilla.append(document.createElement('span'));

        const total = new Date(anio, numero, 0).getDate();
        for (let d = 1; d <= total; d++) {
            const fecha = `${mes}-${String(d).padStart(2, '0')}`;
            let clases = 'min-h-11 text-base ';

            if (fecha === elegido) clases += 'bg-tinta font-semibold text-papel-alto';
            else if (dias.has(fecha)) clases += 'border border-linea hover:border-tinta';
            else if (feriados.has(fecha)) clases += 'text-sello line-through';
            else clases += 'text-grafito/35';

            const dia = boton(String(d), clases, !dias.has(fecha), () => {
                elegido = fecha;
                campo.value = fecha;
                pintar();
            });
            dia.setAttribute('aria-label', nombre(new Date(anio, numero - 1, d), { weekday: 'long', day: 'numeric', month: 'long' }));
            dia.setAttribute('aria-pressed', String(fecha === elegido));
            rejilla.append(dia);
        }

        const pie = document.createElement('p');
        pie.className = 'mt-2 text-sm font-medium first-letter:uppercase';
        pie.setAttribute('aria-live', 'polite');
        pie.textContent = elegido
            ? nombre(new Date(`${elegido}T00:00:00`), { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' })
            : 'Toca un día';

        tablero.replaceChildren(cabecera, rejilla, pie);
    };

    pintar();
});
