{{-- The device types a checkpoint section of verification limits its series to (T145), among the ones the sections of step 3 carry. Checked in the browser. --}}
<fieldset class="m-0 flex flex-col gap-2 border-0 p-0 lg:ps-10">
    <legend class="sr-only">Tipos de dispositivo que verifica</legend>

    <template x-for="type in verifiableTypes" x-bind:key="'verified-type-' + type.id">
        <label class="flex cursor-pointer items-start gap-2.5 rounded-card border border-control p-3 has-checked:border-2 has-checked:border-brand has-checked:bg-badge-info">
            <input type="checkbox" x-bind:checked="typeIds.includes(type.id)" x-on:change="toggleType(type.id)" class="mt-1 size-4.5 flex-none accent-brand">
            <span class="flex flex-col gap-0.5">
                <span class="font-semibold text-ink" x-text="type.name"></span>
                <span class="text-caption text-ink-muted" x-text="type.sections.join(', ')"></span>
            </span>
        </label>
    </template>

    <div x-show="verifiableTypes.length === 0" class="flex items-center gap-3 rounded-card border-2 border-dashed border-control p-4 text-sm text-ink-muted">
        <x-feather name="check-square" class="size-5.5" />
        Las secciones del paso 3 no llevan dispositivos: verifica todas sus series.
    </div>

    @foreach (collect($errors->get('form.verifiedDeviceTypeIds*'))->flatten()->unique() as $message)
        <p class="text-sm text-danger">{{ $message }}</p>
    @endforeach
</fieldset>
