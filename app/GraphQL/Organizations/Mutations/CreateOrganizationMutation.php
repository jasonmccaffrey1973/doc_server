<?php

namespace App\GraphQL\Organizations\Mutations;

use App\GraphQL\Users\UserAdministrationAuthorizer;
use App\Models\Organization;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class CreateOrganizationMutation
{
    public function __construct(
        private readonly UserAdministrationAuthorizer $authorizer,
        private readonly OrganizationSyncHelper $syncHelper,
    ) {}

    /** @param array{input: array<string, mixed>} $args */
    public function __invoke(mixed $root, array $args): Organization
    {
        Gate::authorize('create', Organization::class);
        $input = $args['input'];

        $this->syncHelper->validateOrganizationInput($input);

        /** @var Organization $organization */
        $organization = DB::transaction(function () use ($input): Organization {
            $organization = Organization::query()->create([
                'name' => $input['name'],
                'slug' => $input['slug'] ?? null,
                'description' => $input['description'] ?? null,
                'primary_contact_user_id' => $input['primary_contact_user_id'] ?? null,
            ]);

            if (isset($input['addresses']) && is_array($input['addresses'])) {
                $this->syncHelper->syncAddresses($organization, $input['addresses']);
            }

            if (isset($input['available_role_ids']) && is_array($input['available_role_ids'])) {
                $this->syncHelper->syncAvailableRoles($organization, $input['available_role_ids']);
            }

            return $organization;
        });

        return $organization->refresh();
    }
}
