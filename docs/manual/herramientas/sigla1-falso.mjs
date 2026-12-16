// SIGLA 1.0 falso para las capturas del manual (H52).
// Responde como la API de SIGLA 1.0 (op=GetDespatch), pero solo con solicitudes inventadas,
// para que en las capturas no salgan embarcadores, conductores ni contenedores reales.
// Uso: node docs/manual/herramientas/sigla1-falso.mjs   (escucha en http://127.0.0.1:8011)

import { createServer } from 'node:http';

const PUERTO = 8011;

/** Las solicitudes que quedan para asignar en pantalla: una de Chiquita y una de Seatrade. */
export const SOLICITUDES = [
    {
        id_solicitud: 'MAN-101',
        reserva_booking: 'CHQTBK20460',
        num_contenedor: 'CXRU1172093',
        linea_booking: 'CHQT',
        producto_booking: 'BANANO ORGÁNICO',
        nave_booking: null,
        viaje_booking: '0412E',
        destino_booking: 'AMBERES',
        ruc_operador: '20999990012',
        nombre_operador: 'BANANERA DEL PACÍFICO S.A.',
        ruc_shippers: '20999990022',
        nombre_shippers: 'COOPERATIVA AGRARIA SOL NACIENTE',
        ruc_transporte: '20999990031',
        nombre_transporte: 'TRANSPORTES RUTA SEGURA S.A.C.',
        nombre_conductor: 'ALBERTO MANUEL SOTO PRADO',
        brevete_conductor: 'Q99500101',
        placa_tracto: 'M4B907',
        marca_tracto: 'VOLVO',
        categoria_tracto: 'N3',
        carroceria_tracto: null,
        color_tracto: 'BLANCO',
        placa_carreta: 'T4B907',
        marca_carreta: 'RANDON',
        categoria_carreta: 'O4',
        carroceria_carreta: null,
        color_carreta: 'GRIS',
    },
    {
        id_solicitud: 'MAN-102',
        reserva_booking: 'SEATBK20461',
        num_contenedor: 'SZLU9230518',
        linea_booking: 'SEAT',
        producto_booking: 'PALTA HASS',
        nave_booking: null,
        viaje_booking: '118S',
        destino_booking: 'ROTTERDAM',
        ruc_operador: '20999990013',
        nombre_operador: 'PALTAS DEL NORTE S.A.C.',
        ruc_shippers: '20999990023',
        nombre_shippers: 'HUERTOS DE OLMOS S.A.C.',
        ruc_transporte: '20999990031',
        nombre_transporte: 'TRANSPORTES RUTA SEGURA S.A.C.',
        nombre_conductor: 'HÉCTOR JAVIER LUNA CÁRDENAS',
        brevete_conductor: 'Q99500102',
        placa_tracto: 'B8C214',
        marca_tracto: 'SCANIA',
        categoria_tracto: 'N3',
        carroceria_tracto: null,
        color_tracto: 'ROJO',
        placa_carreta: 'T8C214',
        marca_carreta: 'RANDON',
        categoria_carreta: 'O4',
        carroceria_carreta: null,
        color_carreta: 'GRIS',
    },
];

createServer((peticion, respuesta) => {
    const url = new URL(peticion.url, `http://127.0.0.1:${PUERTO}`);
    const booking = (url.searchParams.get('booking') ?? '').trim().toUpperCase();
    const contenedor = (url.searchParams.get('container') ?? '').trim().toUpperCase();
    const hora = new Date(Date.now() - 2 * 3600 * 1000).toLocaleString('sv-SE', { timeZone: 'America/Lima' });

    const encontradas = SOLICITUDES
        .filter((s) => s.reserva_booking === booking && s.num_contenedor === contenedor)
        .map((s) => ({ ...s, fecha_despacho: hora }));

    respuesta.writeHead(200, { 'Content-Type': 'application/json' });
    respuesta.end(JSON.stringify(encontradas));
}).listen(PUERTO, '127.0.0.1', () => console.log(`SIGLA 1.0 falso en http://127.0.0.1:${PUERTO}`));
