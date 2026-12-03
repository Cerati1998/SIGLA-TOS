<span class="flex flex-col">
    <strong>{{ $gpsDevice->code }}</strong>
    <small class="text-[0.8125rem] text-ink-muted">{{ $gpsDevice->monitoring_asset_id === null ? 'Sin ID' : 'ID '.$gpsDevice->monitoring_asset_id }}</small>
</span>
