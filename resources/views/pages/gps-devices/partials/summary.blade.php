{{-- The lock a window acts on, with its model, and its branch if asked, or, if given, the kit it is with. --}}
<div class="flex items-center gap-3 rounded-control border border-line bg-surface p-3">
    <x-feather name="lock" class="size-6 flex-none text-brand" />
    <span class="flex min-w-0 flex-1 flex-col gap-0.5">
        <strong class="text-base">{{ $gpsDevice->code }}</strong>
        <span class="text-sm text-ink-muted">{{ isset($kit) ? implode(' · ', array_filter([$kit->pouch_code, $kit->certification?->container])) : implode(' · ', [$gpsDevice->gpsDeviceModel->name, $gpsDevice->gpsDeviceModel->brand->business_name, ...(($withBranch ?? false) ? [$gpsDevice->branch->name] : [])]) }}</span>
    </span>
    <x-status-badge :variant="$gpsDevice->status->badgeVariant()">{{ $gpsDevice->status->label() }}</x-status-badge>
</div>

@error('form.gpsDeviceId')
    <p role="alert" class="m-0 flex gap-2.5 rounded-control bg-badge-danger p-3.5 text-sm text-badge-danger-ink">
        <x-feather name="alert-triangle" class="mt-0.5 size-4.5 flex-none" />
        <span>{{ $message }}</span>
    </p>
@enderror
