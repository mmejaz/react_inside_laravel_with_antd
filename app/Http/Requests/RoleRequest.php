<?php

namespace App\Http\Requests;

use App\Models\Role;
use App\Services\PermissionService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class RoleRequest extends FormRequest
{
    public function rules(PermissionService $permissions): array
    {
        $role = $this->route('role');

        return [
            // Chosen once: a role never moves to another portal.
            'portal_id' => [Rule::excludeIf((bool) $role), 'required', 'integer', Rule::exists('portals', 'id')],
            'name' => [
                'required', 'string', 'min:3', 'max:255', Rule::notIn([Role::SUPER_ADMIN]),
                Rule::unique('roles')->where('portal_id', $this->portalId())->ignore($role),
            ],
            'permissions' => ['present', 'array'],
            'permissions.*' => ['string', 'distinct', Rule::in($permissions->namesFor($this->portalId()))],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isEmpty() && ! $this->user()->holdsAll($this->input('permissions'), $this->portalId())) {
                $validator->errors()->add('permissions', 'You can only give permissions that you have yourself in this portal.');
            }
        }];
    }

    public function messages(): array
    {
        return [
            'name.unique' => 'This portal already has a role with this name.',
            'permissions.*.in' => 'This portal does not have one of these permissions.',
        ];
    }

    private function portalId(): int
    {
        return $this->route('role')?->portal_id ?? $this->integer('portal_id');
    }
}
