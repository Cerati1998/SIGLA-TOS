@php
    $modules = array_values($this->modules);
    $moduleNames = array_keys($this->modules);
    $fixed = $this->role?->isAdmin() ? array_map(fn ($permission) => $permission->value, \App\Models\Role::ADMIN_FIXED_PERMISSIONS) : [];

    // On the desktop the modules go in two columns, as in the approved design; on the phone, one under the other.
    $rightColumn = ['Certificación · Inspección', 'Certificación · Checkpoint', 'Datos maestros'];
    $columns = [
        array_keys(array_filter($moduleNames, fn (string $name): bool => ! in_array($name, $rightColumn, true))),
        array_keys(array_filter($moduleNames, fn (string $name): bool => in_array($name, $rightColumn, true))),
    ];
@endphp

<form wire:submit="save" x-data="roleEditor" class="flex flex-col gap-5.25">
    <flux:card class="flex flex-wrap items-end gap-x-6 gap-y-4 p-5.25! max-md:flex-col max-md:items-stretch max-md:p-4!">
        <div class="w-full md:max-w-90">
            <flux:input wire:model="form.name" label="Nombre del rol" type="text" maxlength="100" required autocomplete="off" class="max-md:h-11" />
        </div>

        <span class="flex flex-1 flex-col gap-0.5 md:pb-1.5">
            <strong class="text-lg font-semibold text-ink" x-text="totalText"></strong>
            @if ($this->role)
                <span class="text-base text-ink-muted">{{ trans_choice('Lo tiene :count usuario.|Lo tienen :count usuarios.', $this->role->users_count) }} Los cambios se aplican desde su próxima acción.</span>
            @endif
        </span>
    </flux:card>

    <div class="grid items-start gap-4 md:grid-cols-2 max-md:gap-0 max-md:overflow-hidden max-md:rounded-card max-md:bg-white max-md:shadow-card">
        @foreach ($columns as $column)
            <div class="flex min-w-0 flex-col gap-4 max-md:contents">
                @foreach ($column as $index)
                    <section class="rounded-card bg-white shadow-card max-md:rounded-none max-md:shadow-none" style="order: {{ $index }}" wire:key="module-{{ $index }}">
                        <div class="flex items-center justify-between gap-3 border-b border-line px-4 py-3.5 max-md:hidden">
                            <span class="flex flex-col">
                                <h3 class="m-0 font-heading text-lg font-medium text-brand">{{ $moduleNames[$index] }}</h3>
                                <span class="text-base text-ink-muted" x-text="countText({{ $index }})"></span>
                            </span>
                            <button type="button" class="min-h-11 cursor-pointer px-1 text-base text-brand underline" x-on:click="toggleAll({{ $index }})" x-text="toggleAllText({{ $index }})"></button>
                        </div>

                        <button type="button" class="flex min-h-14 w-full cursor-pointer items-center justify-between gap-2.5 border-b border-line bg-white px-4 text-left md:hidden" x-on:click="toggleOpen({{ $index }})" x-bind:aria-expanded="isOpen({{ $index }})">
                            <span class="flex flex-col">
                                <b class="font-heading text-lg font-medium text-brand">{{ $moduleNames[$index] }}</b>
                                <span class="text-base text-ink-muted" x-text="countText({{ $index }})"></span>
                            </span>
                            <span class="inline-flex text-brand transition-transform" x-bind:class="isOpen({{ $index }}) && 'rotate-180'">
                                <x-feather name="chevron-down" class="size-4.5" />
                            </span>
                        </button>

                        <div class="px-4 pt-0.5 pb-1.5" x-bind:class="isOpen({{ $index }}) || 'max-md:hidden'">
                            <div class="flex justify-end md:hidden">
                                <button type="button" class="min-h-11 cursor-pointer px-1 text-base text-brand underline" x-on:click="toggleAll({{ $index }})" x-text="toggleAllText({{ $index }})"></button>
                            </div>

                            @foreach ($modules[$index] as $permission)
                                @php($isFixed = in_array($permission->value, $fixed, true))
                                <label @class(['flex min-h-11 items-start gap-2.5 border-b border-table-head py-2.5 text-lead leading-[1.4] text-ink last:border-b-0', 'cursor-not-allowed' => $isFixed, 'cursor-pointer' => ! $isFixed])>
                                    <input type="checkbox" wire:model="form.permissions" value="{{ $permission->value }}" class="size-5 flex-none accent-brand" @disabled($isFixed)>
                                    <span>
                                        {{ $permission->label() }}
                                        @if ($isFixed)
                                            <span class="block text-sm text-ink-muted">Fijo: el Administrador siempre lo tiene.</span>
                                        @endif
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </section>
                @endforeach
            </div>
        @endforeach
    </div>

    <flux:card class="flex justify-end gap-3 px-5.25! py-4! max-md:flex-col-reverse max-md:p-4!">
        <flux:button :href="route('intranet.roles.index')" wire:navigate class="max-md:h-11 max-md:w-full">Cancelar</flux:button>
        <flux:button variant="primary" type="submit" class="max-md:h-11 max-md:w-full">Guardar</flux:button>
    </flux:card>
</form>

@script
<script>
    Alpine.data('roleEditor', () => ({
        /**
         * The values of the permissions of each module, in the order of the screen.
         */
        modules: @js(array_map(fn (array $permissions): array => array_map(fn ($permission) => $permission->value, $permissions), $modules)),

        /**
         * The permissions the admin role always keeps: they stay marked (H24, criterion 5).
         */
        fixed: @js($fixed),

        /**
         * The module open on the phone, where the modules fold.
         */
        openModule: null,

        get marked() {
            return this.$wire.form.permissions;
        },

        get total() {
            return this.modules.reduce((sum, values) => sum + values.length, 0);
        },

        get totalText() {
            return `${this.marked.length} de ${this.total} permisos marcados`;
        },

        markedIn(index) {
            return this.modules[index].filter((value) => this.marked.includes(value)).length;
        },

        countText(index) {
            return `${this.markedIn(index)} de ${this.modules[index].length} marcados`;
        },

        allMarked(index) {
            return this.markedIn(index) === this.modules[index].length;
        },

        toggleAllText(index) {
            return this.allMarked(index) ? 'Quitar todos' : 'Marcar todos';
        },

        /**
         * Mark every permission of the module, or take them all off but the fixed ones.
         */
        toggleAll(index) {
            const values = this.modules[index];

            this.$wire.form.permissions = this.allMarked(index)
                ? this.marked.filter((value) => ! values.includes(value) || this.fixed.includes(value))
                : [...new Set([...this.marked, ...values])];
        },

        isOpen(index) {
            return this.openModule === index;
        },

        toggleOpen(index) {
            this.openModule = this.isOpen(index) ? null : index;
        },
    }));
</script>
@endscript
