<?php

namespace App\GraphQL\Organizations\Mutations;

use App\GraphQL\Users\UserAdministrationAuthorizer;
use App\Models\Organization;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class UpdateOrganizationMutation
{
    public function __construct(
        private readonly UserAdministrationAuthorizer $authorizer,
        private readonly OrganizationSyncHelper $syncHelper,
    ) {}

    /** @param array{id: string, input: array<string, mixed>} $args */
    public function __invoke(mixed $root, array $args): Organization
    {
        $organization = Organization::query()->findOrFail($args['id']);
        Gate::authorize('update', $organization);
        $input = $args['input'];

        $this->syncHelper->validateOrganizationInput($input, (string) $organization->getKey());

        DB::transaction(function () use ($organization, $input): void {
            $organization->fill([
                'name' => $input['name'],
                'slug' => $input['slug'] ?? null,
                'description' => $input['description'] ?? null,
                'primary_contact_user_id' => $input['primary_contact_user_id'] ?? null,
            ])->save();

            if (array_key_exists('addresses', $input) && is_array($input['addresses'])) {
                $this->syncHelper->syncAddresses($organization, $input['addresses']);
            }

            if (array_key_exists('available_role_ids', $input) && is_array($input['available_role_ids'])) {
                $this->syncHelper->syncAvailableRoles($organization, $input['available_role_ids']);
            }
        });

        return $organization->refresh();
    }
}
