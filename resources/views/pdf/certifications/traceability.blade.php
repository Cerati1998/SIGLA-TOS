{{--
    The traceability at the end of the PDF of the certification, in a new page per trip of a lock already removed (H50):
    what the lock reported from its installation to its removal, and the points of its route.
--}}
@php
    use App\Enums\GpsDeviceRemovalOrigin;

    $kilometres = fn (?float $value): string => $value === null ? '—' : number_format($value, 1).' km';
    $number = fn (?float $value, int $decimals): string => $value === null ? '—' : number_format($value, $decimals);
    $installed = $trip->installation;
    $removed = $trip->removal;
    $installedHow = $installed->assumedWhen() === null ? 'confirmada' : 'asumida '.$installed->assumedWhen();
    $removedHow = match ($removed->removalOrigin()) {
        GpsDeviceRemovalOrigin::CheckpointConfirmed => 'confirmada',
        GpsDeviceRemovalOrigin::CheckpointAssumed => 'asumida '.$removed->assumedWhen(),
        GpsDeviceRemovalOrigin::Manual => 'manual',
        default => 'por reasignación',
    };
@endphp

<div style="page-break-before: always;">
    <table class="cabecera">
        <tr>
            <td style="width: 150px; height: 34px; padding: 6px;"><img src="{{ $logo }}" alt="SIGLA, Powered by Macromar" style="max-height: 30px; max-width: 130px;"></td>
            <td style="padding: 6px;"><span style="font-size: 12px; font-weight: bold; text-transform: uppercase;">Certificación de contenedor · Trazabilidad</span></td>
            <td style="width: 150px; padding: 6px; background: #f3f5f9;"><span style="font-size: 14px; font-weight: bold; color: #002f7f;">{{ $certification->container }}</span></td>
        </tr>
    </table>

    <p class="seccion" style="margin-top: 12px;">Trazabilidad</p>
    <table class="pareja" style="margin-top: 0;">
        <tr>
            <td>
                <table class="datos">
                    <tr><td class="rotulo">Candado:</td><td style="font-weight: bold;">{{ $installed->gpsDevice->code }}</td></tr>
                    <tr><td class="rotulo">Instalación:</td><td>{{ $installed->happenedAt() }} · {{ $installedHow }}</td></tr>
                    <tr><td class="rotulo">Desinstalación:</td><td>{{ $removed->happenedAt() }} · {{ $removedHow }}</td></tr>
                    <tr><td class="rotulo">Duración:</td><td>{{ $trip->duration() }}</td></tr>
                </table>
            </td>
            <td>
                <table class="datos">
                    <tr><td class="rotulo">Odómetro inicial:</td><td>{{ $kilometres($report['startOdometer'] ?? null) }}</td></tr>
                    <tr><td class="rotulo">Odómetro final:</td><td>{{ $kilometres($report['endOdometer'] ?? null) }}</td></tr>
                    <tr><td class="rotulo">Distancia recorrida:</td><td style="font-weight: bold;">{{ $kilometres($report['distance'] ?? null) }}</td></tr>
                </table>
            </td>
        </tr>
    </table>

    <p class="seccion" style="margin-top: 14px;">Puntos recorridos</p>
    @if ($report === null)
        <p style="margin: 0;">{{ $trip->missingPointsReason() }}</p>
    @else
        <table class="lista" style="font-size: 8.5px;">
            <thead>
                <tr>
                    @foreach (['Fecha y hora' => [13, false], 'Latitud' => [8, true], 'Longitud' => [9, true], 'Velocidad (km/h)' => [9, true], 'Distancia recorrida (km)' => [10, true], 'Localización' => [32, false], 'Estado' => [19, false]] as $heading => [$width, $isNumber])
                        <th style="width: {{ $width }}%; font-size: 8px; padding: 3px 4px; text-align: {{ $isNumber ? 'right' : 'left' }};">{{ $heading }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    @php $cell = 'padding: 2px 4px;'.($row['isEvent'] ? ' background: #fff7ed; font-weight: bold;' : ''); @endphp
                    <tr @class(['par' => $loop->even])>
                        <td style="{{ $cell }}">{{ $lima($row['point']->at)->format('d/m/Y H:i') }}</td>
                        <td class="derecha" style="{{ $cell }}">{{ $number($row['point']->latitude, 6) }}</td>
                        <td class="derecha" style="{{ $cell }}">{{ $number($row['point']->longitude, 6) }}</td>
                        <td class="derecha" style="{{ $cell }}">{{ $number($row['point']->speed, 1) }}</td>
                        <td class="derecha" style="{{ $cell }}">{{ $number($row['distance'], 1) }}</td>
                        <td style="{{ $cell }}">{{ $row['point']->address ?? '—' }}</td>
                        <td style="{{ $cell }}{{ $row['isHighlighted'] ? ' font-weight: bold;' : '' }}">{{ $row['state'] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7">24HM no tiene posiciones en ese período.</td></tr>
                @endforelse
            </tbody>
        </table>
    @endif
</div>
