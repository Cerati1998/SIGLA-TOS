<span class="flex flex-col">
    <strong>{{ $gpsDevice->code }}</strong>
    <small class="text-caption text-ink-muted">{{ $gpsDevice->monitoring_asset_id === null ? 'Sin ID' : 'ID '.$gpsDevice->monitoring_asset_id }}</small>
</span>
