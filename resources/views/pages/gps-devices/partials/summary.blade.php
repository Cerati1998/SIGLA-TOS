{{-- The lock a window acts on. --}}
<div class="flex items-center gap-3 rounded-control border border-line bg-surface p-3">
    <i class="fa-solid fa-lock text-xl text-brand" aria-hidden="true"></i>
    <span class="flex min-w-0 flex-1 flex-col gap-0.5">
        <strong class="text-base">{{ $gpsDevice->code }}</strong>
        <span class="text-sm text-ink-muted">{{ $gpsDevice->gpsDeviceModel->name }} · {{ $gpsDevice->gpsDeviceModel->brand->business_name }}</span>
    </span>
    <x-status-badge :variant="$gpsDevice->status->badgeVariant()">{{ $gpsDevice->status->label() }}</x-status-badge>
</div>

@error('form.gpsDeviceId')
    <p role="alert" class="m-0 flex gap-2.5 rounded-control bg-badge-danger p-3.5 text-sm text-badge-danger-ink">
        <x-feather name="alert-triangle" class="mt-0.5 size-4.5 flex-none" />
        <span>{{ $message }}</span>
    </p>
@enderror
