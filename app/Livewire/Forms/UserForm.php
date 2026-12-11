<?php

namespace App\Livewire\Forms;

use App\Concerns\LooksUpDocuments;
use App\Concerns\ProfileValidationRules;
use App\Models\Branch;
use App\Models\Identity;
use App\Models\Role;
use App\Models\User;
use App\Services\SunatLookupResult;
use Closure;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Form;

class UserForm extends Form
{
    use LooksUpDocuments, ProfileValidationRules;

    /**
     * The digits of each document type whose name is looked up: only the DNI, and only when creating (H04, criterion 12).
     *
     * @var array<array-key, int>
     */
    public const array LOOKUP_DIGITS = [Identity::DNI => 8];

    public bool $openModal = false;

    #[Locked]
    public ?int $userId = null;

    public string $name = '';

    public string $email = '';

    public string $identityId = '';

    public string $documentNumber = '';

    public string $branchId = '';

    public string $roleId = '';

    /**
     * Fill the form with the user being edited.
     */
    public function setUser(User $user): void
    {
        $this->userId = $user->id;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->identityId = $user->identity_id;
        $this->documentNumber = $user->document_number;
        $this->branchId = (string) $user->branch_id;
        $this->roleId = (string) $user->roles->first()?->getKey();
    }

    /**
     * Get the validation rules of the form.
     *
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        return [
            ...$this->profileRules($this->userId),
            'identityId' => ['required', 'string', Rule::exists(Identity::class, 'id')],
            'documentNumber' => [
                'required',
                'string',
                'max:15',
                Rule::unique(User::class, 'document_number')->where('identity_id', $this->identityId)->ignore($this->userId),
            ],
            'branchId' => ['required', 'integer', Rule::exists(Branch::class, 'id')->withoutTrashed()],
            'roleId' => ['required', 'integer', Rule::exists(Role::class, 'id'), $this->keepsOwnRole(...)],
        ];
    }

    /**
     * Fail when the signed-in user tries to change their own role, so that nobody locks themselves out of the users
     * and roles screens (decision of the user of 2026-12-11).
     *
     * @param  Closure(string): void  $fail
     */
    private function keepsOwnRole(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $this->isEditingThemselves()) {
            return;
        }

        $currentRoleId = User::withTrashed()->findOrFail($this->userId)->roles->first()?->getKey();

        if ((int) $value !== $currentRoleId) {
            $fail('No puedes cambiar tu propio rol.');
        }
    }

    /**
     * Whether the user being edited is the signed-in user, whose role cannot be changed.
     */
    public function isEditingThemselves(): bool
    {
        return $this->userId !== null && $this->userId === Auth::id();
    }

    /**
     * Get the messages of the rules that need their own wording.
     *
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'documentNumber.digits' => 'El DNI debe tener :digits dígitos.',
            'roleId.required' => 'Elige el rol del usuario.',
        ];
    }

    /**
     * Get the names of the fields in the validation messages.
     *
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'identityId' => 'tipo de documento',
            'documentNumber' => 'número de documento',
            'branchId' => 'sucursal',
            'roleId' => 'rol',
        ];
    }

    /**
     * Get the document types to choose from.
     *
     * @return Collection<int, Identity>
     */
    public function identities(): Collection
    {
        return Identity::query()->orderBy('id')->get(['id', 'description']);
    }

    /**
     * Get the active branches to choose from.
     *
     * @return Collection<int, Branch>
     */
    public function branches(): Collection
    {
        return Branch::query()->orderBy('name')->get(['id', 'name']);
    }

    /**
     * Get the roles to choose from (H24, criterion 1).
     *
     * @return Collection<int, Role>
     */
    public function roles(): Collection
    {
        return Role::query()->orderBy('id')->get(['id', 'name']);
    }

    /**
     * Get the rules that check the document before looking it up: only a DNI with its digits.
     *
     * @return array<string, array<int, mixed>>
     */
    protected function lookupRules(): array
    {
        return [
            'identityId' => ['required', 'string', Rule::in(array_keys(self::LOOKUP_DIGITS))],
            'documentNumber' => ['required', 'string', 'digits:'.self::LOOKUP_DIGITS[Identity::DNI]],
        ];
    }

    /**
     * Put the name the service found in the form, as given names and then surnames, capitalized.
     */
    protected function fillFromLookup(SunatLookupResult $result): void
    {
        $name = collect([$result->data['first_name'], $result->data['first_last_name'], $result->data['second_last_name']])
            ->filter()
            ->implode(' ');

        $this->name = Str::title(mb_strtolower($name === '' ? (string) $result->data['full_name'] : $name));
    }

    /**
     * Create the user with a random password and its only role (H24, criterion 1), and return the password in plain
     * text, the only time it is available.
     */
    public function store(): string
    {
        $this->validate();

        $password = Str::password(16);

        DB::transaction(function () use ($password): void {
            User::query()->create([...$this->userAttributes(), 'password' => $password])->syncRoles([(int) $this->roleId]);
        });

        return $password;
    }

    /**
     * Save the changes to the given user, with its only role (H24, criterion 1).
     */
    public function update(User $user): void
    {
        $this->validate();

        DB::transaction(function () use ($user): void {
            $user->update($this->userAttributes());
            $user->syncRoles([(int) $this->roleId]);
        });
    }

    /**
     * Get the columns of the user that this form writes.
     *
     * @return array{name: string, email: string, identity_id: string, document_number: string, branch_id: int}
     */
    private function userAttributes(): array
    {
        return [
            'name' => $this->name,
            'email' => $this->email,
            'identity_id' => $this->identityId,
            'document_number' => $this->documentNumber,
            'branch_id' => (int) $this->branchId,
        ];
    }
}
