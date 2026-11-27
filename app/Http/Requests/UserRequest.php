<?php

namespace App\Http\Requests;

use App\Models\Role;
use App\Models\User;
use App\Services\PermissionService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

abstract class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        $target = $this->route('user');
        $actor = $this->user();

        if ($target instanceof User && $actor !== null && ! app(PermissionService::class)->isAdmin($actor) && $target->role?->isDefault()) {
            throw new AuthorizationException('Administrator accounts cannot be viewed or modified here.');
        }

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $target = $this->route('user');
        $userId = $this->isUpdate() && $target instanceof User ? $target->id : null;

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($userId)],
            'user_name' => ['nullable', 'string', 'max:100', Rule::unique('users', 'user_name')->ignore($userId)],
            'password' => [$this->isUpdate() ? 'nullable' : 'required', 'string', 'min:6'],
            // Hierarchy: the admin role can only ever be assigned by an admin
            'role_id' => [
                'nullable',
                'integer',
                'exists:user_role_master,userRoleID',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $actor = $this->user();

                    if ($value !== null && $actor !== null && ! app(PermissionService::class)->isAdmin($actor)) {
                        $role = Role::query()->find($value);

                        if ($role !== null && $role->isDefault()) {
                            $fail('The administrator role cannot be assigned here.');
                        }
                    }
                },
            ],
            'status' => ['nullable', 'integer', 'in:0,1'],
            'center_ids' => ['nullable', 'array'],
            'center_ids.*' => ['integer', 'exists:center_master,centerID'],
            'main_center_id' => ['nullable', 'integer', 'exists:center_master,centerID'],
        ];
    }

    abstract protected function isUpdate(): bool;
}
