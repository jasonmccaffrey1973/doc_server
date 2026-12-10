<?php

namespace App\GraphQL\Organizations\Mutations;

use App\Models\Organization;
use App\Models\Role;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class OrganizationSyncHelper
{
    /**
     * @param  array<string, mixed>  $input
     */
    public function validateOrganizationInput(array $input, ?string $organizationId = null): void
    {
        $uniqueSlugRule = $organizationId
            ? 'unique:organizations,slug,'.$organizationId
            : 'unique:organizations,slug';

        Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'alpha_dash', $uniqueSlugRule],
            'description' => ['nullable', 'string'],
            'primary_contact_user_id' => ['nullable', 'string', 'exists:users,id'],
            'addresses' => ['sometimes', 'array'],
            'addresses.*.type' => ['nullable', 'string', 'max:100'],
            'addresses.*.custom_type' => ['nullable', 'string', 'max:100'],
            'addresses.*.street' => ['nullable', 'string', 'max:255'],
            'addresses.*.address2' => ['nullable', 'string', 'max:255'],
            'addresses.*.city' => ['nullable', 'string', 'max:255'],
            'addresses.*.state' => ['nullable', 'string', 'max:100'],
            'addresses.*.postal_code' => ['nullable', 'string', 'max:50'],
            'addresses.*.country' => ['nullable', 'string', 'max:100'],
            'addresses.*.is_primary' => ['sometimes', 'boolean'],
            'addresses.*.archived' => ['sometimes', 'boolean'],
            'addresses.*.contact_name' => ['nullable', 'string', 'max:255'],
            'addresses.*.contact_email' => ['nullable', 'email', 'max:255'],
            'addresses.*.contact_phone' => ['nullable', 'string', 'max:50'],
            'available_role_ids' => ['sometimes', 'array'],
            'available_role_ids.*' => ['required', 'string', 'exists:roles,id'],
        ])->validate();
    }

    /**
     * @param  list<array<string, mixed>>  $addresses
     */
    public function syncAddresses(Organization $organization, array $addresses): void
    {
        $organization->addresses()->delete();
        foreach ($addresses as $address) {
            $organization->addresses()->create([
                'type' => $address['type'] ?? null,
                'custom_type' => $address['custom_type'] ?? null,
                'street' => $address['street'] ?? null,
                'address2' => $address['address2'] ?? null,
                'city' => $address['city'] ?? null,
                'state' => $address['state'] ?? null,
                'postal_code' => $address['postal_code'] ?? null,
                'country' => $address['country'] ?? null,
                'is_primary' => (bool) ($address['is_primary'] ?? false),
                'archived' => (bool) ($address['archived'] ?? false),
                'contact_name' => $address['contact_name'] ?? null,
                'contact_email' => $address['contact_email'] ?? null,
                'contact_phone' => $address['contact_phone'] ?? null,
            ]);
        }
    }

    /**
     * @param  list<string>  $roleIds
     */
    public function syncAvailableRoles(Organization $organization, array $roleIds): void
    {
        if (! $organization->is_global && $roleIds !== []) {
            $hasSystemRole = Role::query()
                ->whereIn('id', $roleIds)
                ->where(function ($query): void {
                    $query->where('role_type', 'system')
                        ->orWhereHas('permissions', fn ($permQuery) => $permQuery->where('is_global_only', true));
                })
                ->exists();

            if ($hasSystemRole) {
                throw ValidationException::withMessages([
                    'available_role_ids' => ['System and global-only roles are reserved for the Global organization.'],
                ]);
            }
        }

        $organization->availableRoles()->sync($roleIds);
    }
}
