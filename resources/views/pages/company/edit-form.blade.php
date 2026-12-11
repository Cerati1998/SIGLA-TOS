<form wire:submit="save" x-data="companyForm" class="flex max-w-190 flex-col gap-5.25">
    <x-panel.form-card>
        <x-slot:heading>Identificación</x-slot:heading>

        <flux:input wire:model="form.ruc" label="RUC" type="text" inputmode="numeric" maxlength="11" required autocomplete="off" />
        <flux:input wire:model="form.ubigeo" label="Ubigeo" type="text" inputmode="numeric" maxlength="6" required autocomplete="off" />
        <flux:input wire:model="form.businessName" label="Razón social" type="text" required autocomplete="off" />
        <flux:input wire:model="form.tradeName" label="Nombre comercial (opcional)" type="text" autocomplete="off" />

        <div class="col-span-full">
            <flux:input wire:model="form.address" label="Dirección" type="text" required autocomplete="off" />
        </div>

        <x-pages::company.file-field label="Logo" model="form.logo" accept="image/png,image/jpeg" :button="$this->company->logoUrl() !== null ? 'Cambiar logo' : 'Subir logo'" hint="PNG o JPG, hasta 2 MB.">
            @if ($form->logo?->isPreviewable())
                <img src="{{ $form->logo->temporaryUrl() }}" alt="Logo elegido" class="size-16 rounded-card bg-brand/10 object-contain">
            @elseif ($this->company->logoUrl() !== null)
                <img src="{{ $this->company->logoUrl() }}" alt="Logo de la empresa" class="size-16 rounded-card bg-brand/10 object-contain">
            @else
                <x-status-badge>Sin logo</x-status-badge>
            @endif
        </x-pages::company.file-field>
    </x-panel.form-card>

    <x-panel.form-card>
        <x-slot:heading>Plazos</x-slot:heading>

        <div x-digits-only x-on:change="keepInRange">
            <x-wire-number
                id="company-photo-retention-days"
                wire:model="form.photoRetentionDays"
                label="Retención de fotos (días)"
                description="Entre {{ \App\Models\Company::MIN_PHOTO_RETENTION_DAYS }} y {{ \App\Models\Company::MAX_PHOTO_RETENTION_DAYS }} días, sin decimales. Vacío: {{ \App\Models\Company::DEFAULT_PHOTO_RETENTION_DAYS }} días (2 años). Las fotos de la inspección, la anulación, el reemplazo y el descarte de dispositivos y el checkpoint se borran solas del S3 de SILO al cumplir este plazo, contado desde que se guardó cada foto. La foto de los dispositivos GPS no se borra."
                placeholder="{{ \App\Models\Company::DEFAULT_PHOTO_RETENTION_DAYS }}"
                min="{{ \App\Models\Company::MIN_PHOTO_RETENTION_DAYS }}"
                max="{{ \App\Models\Company::MAX_PHOTO_RETENTION_DAYS }}"
                step="1"
                autocomplete="off"
            />
        </div>

        <div x-digits-only x-on:change="keepInRange">
            <x-wire-number
                id="company-certification-time-limit"
                wire:model="form.certificationTimeLimitMinutes"
                label="Plazo de certificación (minutos)"
                description="Entre {{ \App\Models\Company::MIN_CERTIFICATION_TIME_LIMIT_MINUTES }} y {{ \App\Models\Company::MAX_CERTIFICATION_TIME_LIMIT_MINUTES }} minutos, sin decimales. Por defecto, {{ \App\Models\Company::DEFAULT_CERTIFICATION_TIME_LIMIT_MINUTES }}. Una certificación que tarda más, del inicio al cierre, sale «Fuera del plazo» en el dashboard y en el reporte de certificaciones."
                min="{{ \App\Models\Company::MIN_CERTIFICATION_TIME_LIMIT_MINUTES }}"
                max="{{ \App\Models\Company::MAX_CERTIFICATION_TIME_LIMIT_MINUTES }}"
                step="1"
                autocomplete="off"
            />
        </div>
    </x-panel.form-card>

    <x-panel.form-card>
        <x-slot:heading>Facturación electrónica</x-slot:heading>

        <flux:text class="col-span-full">SIGLA todavía no factura: estos datos, todos opcionales, solo se guardan.</flux:text>

        <div class="col-span-full">
            <flux:input wire:model="form.detractionAccount" label="Cuenta de detracción" type="text" autocomplete="off" />
        </div>

        <flux:input wire:model="form.solUser" label="Usuario SOL" type="text" autocomplete="off" />
        <flux:input
            wire:model="form.solPass"
            label="Clave SOL"
            type="password"
            autocomplete="new-password"
            :description:trailing="$this->company->hasCredential('sol_pass') ? 'Cargada. Déjala vacía para conservarla.' : 'Sin cargar.'"
        />
        <flux:input wire:model="form.clientId" label="Client id" type="text" autocomplete="off" />
        <flux:input
            wire:model="form.clientSecret"
            label="Client secret"
            type="password"
            autocomplete="new-password"
            :description:trailing="$this->company->hasCredential('client_secret') ? 'Cargado. Déjalo vacío para conservarlo.' : 'Sin cargar.'"
        />

        <x-pages::company.file-field label="Certificado" model="form.certificate" accept=".pem" :button="$this->company->hasCredential('certificate') ? 'Cambiar certificado' : 'Subir certificado'" hint="Archivo PEM con el certificado y su clave privada, sin contraseña, hasta 32 KB.">
            @if ($form->certificate !== null)
                <x-status-badge variant="info">{{ $form->certificate->getClientOriginalName() }}: falta guardar</x-status-badge>
            @elseif ($this->company->hasCredential('certificate'))
                <x-status-badge variant="success">Cargado</x-status-badge>
            @else
                <x-status-badge>Sin cargar</x-status-badge>
            @endif
        </x-pages::company.file-field>

        <div class="col-span-full">
            <flux:textarea wire:model="form.invoiceHeader" label="Encabezado de factura" rows="3" />
        </div>

        <div class="col-span-full">
            <flux:textarea wire:model="form.invoiceFooter" label="Pie de factura" rows="3" />
        </div>

        <div class="col-span-full">
            <flux:switch wire:model="form.production" label="Modo de producción" description="Apagado por defecto." align="left" />
        </div>

        <x-slot:actions>
            <flux:button variant="primary" type="submit" wire:loading.attr="disabled" wire:target="save,form.logo,form.certificate">Guardar</flux:button>
        </x-slot:actions>
    </x-panel.form-card>
</form>

@script
<script>
    Alpine.data('companyForm', () => ({
        /**
         * Keep a number between the limits of its field when the field is left: the retention of the photos (H43) and
         * the time limit of a certification (H55). A value below the minimum becomes the minimum and one above the
         * maximum becomes the maximum. Empty stays empty. The server validates it again when it is saved.
         */
        keepInRange(event) {
            const input = event.target;

            if (input.type !== 'number' || input.value === '') {
                return;
            }

            const days = Number.parseInt(input.value, 10);
            const kept = Number.isNaN(days) ? '' : String(Math.min(Math.max(days, Number(input.min)), Number(input.max)));

            if (kept !== input.value) {
                input.value = kept;
                input.dispatchEvent(new Event('input', { bubbles: true }));
            }
        },
    }));
</script>
@endscript
