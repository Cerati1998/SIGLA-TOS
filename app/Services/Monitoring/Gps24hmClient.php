<?php

namespace App\Services\Monitoring;

use Carbon\CarbonInterface;
use DOMDocument;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Talks with the SOAP service of 24HM, the monitoring platform of the GPS devices (E10). Every operation takes the user
 * and the password in its body and answers a JSON inside a text; an error comes as {"Error": ...}, sometimes with the
 * JSON broken, and a malformed request as a SOAP fault. The credentials never reach a message nor a log.
 */
class Gps24hmClient implements MonitoringPlatform
{
    /**
     * Get the last report of the given asset (H42).
     *
     * @throws MonitoringPlatformException
     */
    public function asset(int $assetId): MonitoringReport
    {
        $answer = $this->call('ConsultarActivoPorIdActivo', ['IdActivo' => (string) $assetId]);

        foreach ($this->listOf($answer, 'Activos') as $asset) {
            if ((int) ($asset['IdActivo'] ?? 0) === $assetId) {
                return $this->report($asset);
            }
        }

        throw new MonitoringPlatformException("24HM no tiene el activo {$assetId}.");
    }

    /**
     * Get the positions of the device with the given code, its «Alias» (H50).
     *
     * @return list<MonitoringPoint>
     *
     * @throws MonitoringPlatformException
     */
    public function positions(string $code, CarbonInterface $from, CarbonInterface $until): array
    {
        return $this->history('ObtenerHistoricoReportePosicion', 'ReportePosicion', $code, $from, $until, (int) config('services.gps_24hm.history_timeout'));
    }

    /**
     * Get the events of the device with the given code, its «Alias» (H50).
     *
     * @return list<MonitoringPoint>
     *
     * @throws MonitoringPlatformException
     */
    public function events(string $code, CarbonInterface $from, CarbonInterface $until): array
    {
        return $this->history('ObtenerHistoricoAlerta', 'Alertas', $code, $from, $until, (int) config('services.gps_24hm.timeout'));
    }

    /**
     * Get what an operation of the history gives. The dates go in UTC and with the «T»: without it the service swaps the
     * day and the month. It takes 7 days at most, and its error for a longer period comes inside the list (checked
     * against the service on 2026-12-03).
     *
     * @return list<MonitoringPoint>
     *
     * @throws MonitoringPlatformException
     */
    private function history(string $operation, string $list, string $code, CarbonInterface $from, CarbonInterface $until, int $timeout): array
    {
        $answer = $this->call($operation, [
            'IdentificadorVehiculo' => $code,
            'FechaHoraDesde' => $from->copy()->utc()->format('Y-m-d\TH:i:s'),
            'FechaHoraHasta' => $until->copy()->utc()->format('Y-m-d\TH:i:s'),
        ], $timeout);

        $rows = $this->listOf($answer, $list);

        if (isset($rows[0]['Codigo'])) {
            throw new MonitoringPlatformException($this->errorMessage($this->text($rows[0], 'Descripcion') ?? ''));
        }

        return array_values(array_filter(array_map($this->point(...), $rows)));
    }

    /**
     * Call an operation of the service and get its answer, already decoded.
     *
     * @param  array<string, string>  $parameters
     * @return array<mixed>
     *
     * @throws MonitoringPlatformException
     */
    private function call(string $operation, array $parameters, ?int $timeout = null): array
    {
        $user = (string) config('services.gps_24hm.user');
        $password = (string) config('services.gps_24hm.password');

        if ($user === '' || $password === '') {
            throw new MonitoringPlatformException('Faltan las credenciales de 24HM en la configuración.');
        }

        try {
            $response = Http::timeout($timeout ?? (int) config('services.gps_24hm.timeout'))
                ->withHeaders(['SOAPAction' => ''])
                ->withBody($this->envelope($operation, ['Usuario' => $user, 'Contrasena' => $password] + $parameters), 'text/xml; charset=utf-8')
                ->post((string) config('services.gps_24hm.url'));
        } catch (ConnectionException) {
            throw new MonitoringPlatformException('24HM no respondió. Inténtalo en unos minutos.');
        }

        return $this->decode($response->body());
    }

    /**
     * Build the SOAP envelope of an operation, with every value escaped.
     *
     * @param  array<string, string>  $parameters
     */
    private function envelope(string $operation, array $parameters): string
    {
        $body = collect($parameters)
            ->map(fn (string $value, string $name): string => "<{$name}>".htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8')."</{$name}>")
            ->implode('');

        return '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:x="http://x.me.org/">'
            ."<soapenv:Header/><soapenv:Body><x:{$operation}>{$body}</x:{$operation}></soapenv:Body></soapenv:Envelope>";
    }

    /**
     * Get the JSON inside the answer, or the reason why there is none.
     *
     * @return array<mixed>
     *
     * @throws MonitoringPlatformException
     */
    private function decode(string $xml): array
    {
        $document = new DOMDocument;

        try {
            $loaded = $xml !== '' && $document->loadXML($xml, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        } catch (Throwable) {
            $loaded = false;
        }

        if (! $loaded) {
            throw new MonitoringPlatformException('24HM respondió algo que no se pudo leer.');
        }

        if ($document->getElementsByTagName('faultstring')->length > 0) {
            throw new MonitoringPlatformException('24HM rechazó la consulta.');
        }

        $text = trim((string) $document->getElementsByTagName('return')->item(0)?->textContent);
        $data = json_decode($text, true);

        if (! is_array($data)) {
            preg_match('/"Error"\s*:\s*"([^"}]*)/', $text, $error);

            throw new MonitoringPlatformException(isset($error[1]) ? $this->errorMessage($error[1]) : '24HM respondió algo que no se pudo leer.');
        }

        if (isset($data['Error'])) {
            throw new MonitoringPlatformException($this->errorMessage((string) $data['Error']));
        }

        return $data;
    }

    /**
     * Get the message shown for an error that 24HM gives. Some name the account or bring the trace of its database, and
     * neither is shown (H50, criterion 8).
     */
    private function errorMessage(string $error): string
    {
        $error = trim($error);

        return match (true) {
            str_contains(mb_strtolower($error), 'autenticado') => '24HM rechazó las credenciales.',
            str_contains($error, 'no existe en cuenta') => '24HM no tiene ese dispositivo en la cuenta.',
            str_contains($error, 'Exception') => '24HM no pudo procesar la consulta.',
            default => '24HM respondió: '.str_replace(array_filter([(string) config('services.gps_24hm.user'), (string) config('services.gps_24hm.password')]), '…', $error),
        };
    }

    /**
     * Get the rows of a list of an answer.
     *
     * @param  array<mixed>  $answer
     * @return list<array<string, mixed>>
     */
    private function listOf(array $answer, string $list): array
    {
        $rows = $answer[$list] ?? [];

        return is_array($rows) ? array_values(array_filter($rows, 'is_array')) : [];
    }

    /**
     * Get a text of a row, or null when it is missing or blank.
     *
     * @param  array<string, mixed>  $row
     */
    private function text(array $row, string $key): ?string
    {
        $value = $row[$key] ?? null;
        $text = is_scalar($value) ? trim((string) $value) : '';

        return $text === '' ? null : $text;
    }

    /**
     * Get a number of a row, or null when it is not one.
     *
     * @param  array<string, mixed>  $row
     */
    private function number(array $row, string $key): ?float
    {
        $value = $row[$key] ?? null;

        return is_numeric($value) ? (float) $value : null;
    }

    /**
     * Get the moment of a row, which comes in UTC.
     *
     * @param  array<string, mixed>  $row
     */
    private function moment(array $row): ?Carbon
    {
        try {
            return Carbon::createFromFormat('Y-m-d H:i:s', $this->text($row, 'FechaHora') ?? '', 'UTC') ?: null;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Get the address of a row, with its parts apart. Without a street, 24HM gives the coordinates instead and they are
     * left out, because they already come in their own fields.
     *
     * @param  array<string, mixed>  $row
     */
    private function address(array $row): ?string
    {
        $address = (string) preg_replace(['/^\(\s*-?[\d.]+\s*,\s*-?[\d.]+\s*\)/', '/\(\((.*?)\)\)/'], ['', '($1)'], $this->text($row, 'Calle') ?? '');
        $address = trim((string) preg_replace('/\s*,[\s,]*/', ', ', $address), ', ');

        return $address === '' ? null : $address;
    }

    /**
     * Turn a row of the history into a point, or null when it does not say when it was.
     *
     * @param  array<string, mixed>  $row
     */
    private function point(array $row): ?MonitoringPoint
    {
        $at = $this->moment($row);
        $heading = $this->number($row, 'Rumbo');

        return $at === null ? null : new MonitoringPoint(
            at: $at,
            latitude: $this->number($row, 'Latitud'),
            longitude: $this->number($row, 'Longitud'),
            speed: $this->number($row, 'Velocidad') ?? 0.0,
            heading: $heading === null ? null : (int) $heading,
            odometer: $this->number($row, 'Odometro'),
            address: $this->address($row),
            event: $this->text($row, 'NombreAlerta'),
        );
    }

    /**
     * Turn an asset of 24HM into its last report. «FechaHora» comes in UTC (checked against a live report on
     * 2026-11-27).
     *
     * @param  array<string, mixed>  $asset
     */
    private function report(array $asset): MonitoringReport
    {
        return new MonitoringReport(
            assetId: (int) $asset['IdActivo'],
            alias: $this->text($asset, 'Alias'),
            productCode: $this->text($asset, 'IdProducto'),
            deviceTypeCode: $this->text($asset, 'IdTipoDispositivo'),
            reportedAt: $this->moment($asset),
            latitude: $this->number($asset, 'Latitud'),
            longitude: $this->number($asset, 'Longitud'),
            address: $this->address($asset),
            serviceStatus: $this->text($asset, 'EstadoServicio'),
            operationalStatus: $this->text($asset, 'EstadoOperativo'),
            supplyVoltage: $this->number($asset, 'VoltajeAlimentacion'),
        );
    }
}
