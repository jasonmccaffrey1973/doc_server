<?php

use Database\Seeders\AuthorizationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['admin.user_emails' => ['admin@example.test']]);
    $this->seed(AuthorizationSeeder::class);
    $admin = actingAsSystemAdmin();
    $this->adminId = $admin->id;
});

test('frontend document ME_GQL executes against the backend', function () {
    $doc = json_decode('"\r\n  query Me {\r\n    me {\r\n      id\r\n      username\r\n      email\r\n    }\r\n  }\r\n"');
    $response = $this->postJson('/graphql', ['query' => $doc]);
    $response->assertOk();
    expect($response->json('errors'))->toBeNull();
});

test('frontend document ROLES_GQL executes against the backend', function () {
    $doc = json_decode('"\n  query Roles {\n    roles {\n      id\n      key\n      label\n      description\n      role_type\n      organization_id\n      is_active\n      created_at\n      updated_at\n    }\n  }\n"');
    $response = $this->postJson('/graphql', ['query' => $doc]);
    $response->assertOk();
    expect($response->json('errors'))->toBeNull();
});

test('frontend document ORGANIZATIONS_GQL executes against the backend', function () {
    $doc = json_decode('"\n  query Organizations {\n    organizations {\n      \n  id\n  name\n  slug\n  description\n  is_global\n  primary_contact_user_id\n  primaryContact {\n    id\n    givenName\n    familyName\n    email\n  }\n  addresses {\n    id\n    organization_id\n    type\n    custom_type\n    street\n    address2\n    city\n    state\n    postal_code\n    country\n    is_primary\n    archived\n    contact_name\n    contact_email\n    contact_phone\n  }\n  availableRoles {\n    id\n    key\n    label\n    description\n    role_type\n    organization_id\n    is_active\n    created_at\n    updated_at\n  }\n  memberships {\n    id\n    user_id\n    organization_id\n    role\n    title\n  }\n\n    }\n  }\n"');
    $response = $this->postJson('/graphql', ['query' => $doc]);
    $response->assertOk();
    expect($response->json('errors'))->toBeNull();
});

test('frontend document USERS_CONNECTION_QUERY executes against the backend', function () {
    $doc = json_decode('"\r\n  query GetUsers(\r\n    $first: Int!\r\n    $after: String\r\n    $search: String\r\n    $filters: [UsersFilter!]\r\n    $selections: [DataGridSelectionInput!]\r\n    $sort: UsersSortInput\r\n  ) {\r\n    users(\r\n      first: $first\r\n      after: $after\r\n      search: $search\r\n      filters: $filters\r\n      selections: $selections\r\n      sort: $sort\r\n    ) {\r\n      edges {\r\n        cursor\r\n        node {\r\n          ...UserFields\r\n        }\r\n      }\r\n      pageInfo {\r\n        hasNextPage\r\n        hasPreviousPage\r\n        startCursor\r\n        endCursor\r\n      }\r\n    }\r\n  }\r\n  \r\n  fragment UserFields on User {\r\n    id\r\n    givenName\r\n    familyName\r\n    suffix\r\n    title\r\n    email\r\n    created_at\r\n    updated_at\r\n  }\r\n\r\n"');
    $response = $this->postJson('/graphql', ['query' => $doc, 'variables' => ['first' => 10]]);
    $response->assertOk();
    expect($response->json('errors'))->toBeNull();
});

test('frontend document USERS_META_QUERY executes against the backend', function () {
    $doc = json_decode('"\r\n  query GetUsersMeta(\r\n    $search: String\r\n    $filters: [UsersFilter!]\r\n    $selections: [DataGridSelectionInput!]\r\n    $sort: UsersSortInput\r\n  ) {\r\n    usersMeta(\r\n      search: $search\r\n      filters: $filters\r\n      selections: $selections\r\n      sort: $sort\r\n    ) {\r\n      totalCount\r\n      filteredCount\r\n    }\r\n  }\r\n"');
    $response = $this->postJson('/graphql', ['query' => $doc]);
    $response->assertOk();
    expect($response->json('errors'))->toBeNull();
});

test('frontend document DATA_GRID_FACETS_QUERY executes against the backend', function () {
    $doc = json_decode('"\n  query DataGridFacets(\n    $fields: [String!]!\n    $search: String\n    $selections: [DataGridSelectionInput!]\n    $facetSearch: String\n    $limit: Int = 50\n    $offset: Int = 0\n    $resource: String = \"users\"\n  ) {\n    dataGridFacets(\n      fields: $fields\n      search: $search\n      selections: $selections\n      facetSearch: $facetSearch\n      limit: $limit\n      offset: $offset\n      resource: $resource\n    ) {\n      field\n      totalCount\n      hasMore\n      options {\n        value\n        label\n        count\n      }\n    }\n  }\n"');
    $response = $this->postJson('/graphql', ['query' => $doc, 'variables' => ['fields' => ['name', 'username']]]);
    $response->assertOk();
    expect($response->json('errors'))->toBeNull();
});

test('frontend document USER_GQL executes against the backend', function () {
    $doc = json_decode('"\n  query User($id: ID!) {\n    user(id: $id) {\n      id\n      givenName\n      familyName\n      username\n      email\n      email_verified_at\n      two_factor_confirmed_at\n      created_at\n      updated_at\n      activities {\n        id\n        activity_type\n        path\n        method\n        response_status\n        created_at\n      }\n      roles {\n        id\n        key\n        label\n        description\n        created_at\n        updated_at\n      }\n      roleAssignments {\n        id\n        user_id\n        role_id\n        role {\n          id\n          key\n          label\n        }\n        scope_type\n        scope_id\n        status\n        starts_at\n        expires_at\n        assigned_by\n        revoked_by\n        revoked_at\n        created_at\n        updated_at\n      }\n    }\n  }\n"');
    $response = $this->postJson('/graphql', ['query' => $doc, 'variables' => ['id' => $this->adminId, 'userId' => $this->adminId]]);
    $response->assertOk();
    expect($response->json('errors'))->toBeNull();
});

test('frontend document USER_META_GQL executes against the backend', function () {
    $doc = json_decode('"\n  query UserMetadata($userId: ID!) {\n    userMetadata(user_id: $userId) {\n      id\n      user_id\n      meta_key\n      meta_value\n      position\n      created_at\n      updated_at\n    }\n  }\n"');
    $response = $this->postJson('/graphql', ['query' => $doc, 'variables' => ['id' => $this->adminId, 'userId' => $this->adminId]]);
    $response->assertOk();
    expect($response->json('errors'))->toBeNull();
});
