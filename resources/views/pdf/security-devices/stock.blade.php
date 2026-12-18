@extends('pdf.layout')

@section('title', 'Existencias de inventario '.$header['branch'])
@section('heading', 'Existencias de inventario')
@section('subheading', $header['company'].' · '.$header['branch'])
@section('number-label', 'Semana')
@section('number', $header['week'])
@section('number-note', $header['cutAt']->format('d/m/Y H:i'))

@section('content')
    <p class="seccion" style="margin-top: 16px;">Detalle de dispositivos en stock</p>
    <p style="margin: 0 0 8px; font-size: 9.5px; color: #4b5563;">Cuenta los dispositivos Inactivos, Disponibles y En un kit de la sucursal al momento del corte. No cuenta los Usados, Despachados, Dañados ni Descartados.</p>

    <table class="lista">
        <thead>
            <tr>
                <th>Tipo de dispositivo de seguridad</th>
                <th style="width: 70px;">Naviera</th>
                <th style="width: 62px; text-align: right;">Inactivos</th>
                <th style="width: 72px; text-align: right;">Disponibles</th>
                <th style="width: 62px; text-align: right;">En un kit</th>
                <th style="width: 62px; text-align: right;">Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr @class(['par' => $loop->even])>
                    <td>{{ $row['type'] }}</td>
                    <td>{{ $row['shippingLine'] }}</td>
                    <td class="derecha">{{ $row['inactive'] }}</td>
                    <td class="derecha">{{ $row['available'] }}</td>
                    <td class="derecha">{{ $row['inKit'] }}</td>
                    <td class="derecha">{{ $row['total'] }}</td>
                </tr>
            @empty
                <tr><td colspan="6" style="text-align: center; color: #4b5563;">No hay dispositivos en stock en esta sucursal.</td></tr>
            @endforelse
            <tr class="total">
                <td colspan="2">Total</td>
                <td class="derecha">{{ $totals['inactive'] }}</td>
                <td class="derecha">{{ $totals['available'] }}</td>
                <td class="derecha">{{ $totals['inKit'] }}</td>
                <td class="derecha">{{ $totals['total'] }}</td>
            </tr>
        </tbody>
    </table>

    <table class="sin-corte" style="width: 280px; margin: 90px auto 0;">
        <tr><td style="border-top: 1px solid #1f2937; padding-top: 6px; font-weight: bold;">Responsable:</td></tr>
        <tr><td style="padding-top: 4px; font-weight: bold;">DNI:</td></tr>
    </table>
@endsection
