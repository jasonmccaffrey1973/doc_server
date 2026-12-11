# doc_wrapper

`doc_wrapper` is a Laravel 13 application with Inertia, React, Sanctum, Fortify, Lighthouse GraphQL, and GraphiQL. It provides a web dashboard, GraphQL auth flows, settings pages, and activity tracking for authenticated user actions.

## Tech Stack

- Laravel 13
- PHP 8.3
- React 19 + Inertia
- TypeScript
- Sanctum for API tokens
- Fortify for web authentication
- Lighthouse for GraphQL
- GraphiQL for API exploration
- Vite, Tailwind CSS, ESLint, Prettier, Pint, PHPStan, Pest

## Features

- Web authentication and profile/settings pages
- GraphQL login, logout, and me queries
- Sanctum token auth for API requests
- Deny-by-default role and permission system with global and organization-scoped roles, an audited role permission editor, and user role assignments
- User activity tracking for login, logout, and page views
- User session metadata capture, including IP address, user agent, and browser details
- Navigation analytics data collection for source and destination paths

## Project Structure

- `app/` - application code, models, controllers, GraphQL resolvers, middleware, and providers
- `bootstrap/` - application bootstrap files
- `config/` - framework and package configuration
- `database/` - migrations, factories, and seeders
- `graphql/` - GraphQL schema and examples
- `resources/` - React, CSS, and frontend assets
- `routes/` - web and settings routes
- `tests/` - Pest feature and unit tests

## Requirements

- PHP 8.3 or newer
- Composer
- Node.js 20+ recommended
- A database supported by Laravel

## Setup

Install dependencies:

```bash
composer install
npm install
```

Copy the environment file and generate the app key:

```bash
cp .env.example .env
php artisan key:generate
```

Run migrations:

```bash
php artisan migrate
```

Build frontend assets:

```bash
npm run build
```

## Development

Run the app locally:

```bash
composer run dev
```

That starts the Laravel server, queue listener, and Vite dev server together.

## Useful Scripts

```bash
composer run lint
composer run lint:check
composer run types:check
composer run ci:check
composer run test
```

Frontend scripts:

```bash
npm run dev
npm run build
npm run lint
npm run lint:check
npm run format
npm run format:check
npm run types:check
```

## Authentication

The app uses two auth flows:

- Web auth via Fortify
- API auth via Sanctum bearer tokens

GraphQL login and logout are available through the schema in `graphql/schema.graphql`.

## Activity Tracking

This repository includes user activity tracking documentation and implementation files for recording authenticated user activity. The tracking system is centered around the `user_activities` table and supports:

- page view logging
- login and logout events
- request metadata capture
- browser and device metadata
- query helpers for activity history

See the following docs for more detail:

- `README_ACTIVITY_TRACKING.md`
- `QUICK_START.md`
- `ACTIVITY_TRACKING.md`
- `IMPLEMENTATION_SUMMARY.md`
- `ARCHITECTURE.md`

## GraphQL

The GraphQL schema is organized into modular domain directories under `graphql/` and imported into `graphql/schema.graphql`:

- `graphql/common/`: Shared scalar types (`DateTime`, `JSON`, `Upload`) and DataGrid facet queries (`dataGridFacets`)
- `graphql/users/`: User administration, repeatable user metadata (`user_meta`), listing (`users`), and sort/filter inputs
- `graphql/roles/`: Role administration, the permission catalog, grouped role queries, and role permission assignments
- `graphql/organizations/`: Organizations and user organization memberships
- `graphql/auth/`: User queries, authentication mutations (`login`, `logout`, `register`, `me`)
- `graphql/navigation/`: Navigation link queries
- `graphql/courses/`: LMS authoring queries and mutations (courses, chapters, lessons)
- `graphql/media/`: File and media management (local, S3, GCS)
- `graphql/ai/`: AI video projects, scenes, generation jobs, and AI provider catalog/connections

Resolvers are similarly structured under `App\GraphQL\<Domain>\` (`Queries` and `Mutations`).

### Common Operations

#### Authentication & Navigation

- Queries: `me`, `navigation`
- Mutations: `login`, `logout`, `register`

#### Courses & LMS

- Queries: `courses`, `course`, `lessons`, `lesson`, `courseLessons`, `chapterLessons`
- Mutations: `createCourse`, `updateCourse`, `deleteCourse`, `createChapter`, `updateChapter`, `deleteChapter`, `createLesson`, `updateLesson`, `deleteLesson`, `addLessonToCourse`, `updateCourseLesson`, `placeCourseLessonInChapter`, `removeCourseLessonFromChapter`

#### Media Management

- Queries: `listMedia`
- Mutations: `uploadMedia`, `uploadMediaFromUrl`, `bulkUploadMedia`, `deleteMedia`, `updateStorageLocation`
- Supports local filesystem, AWS S3, and Google Cloud Storage
- Media types: image, video, audio (with `mimeType`, `size`, `altText`)

#### AI Video & AI Providers

- Queries: `aiVideoProjects`, `aiVideoProject`, `aiVideoGenerationJob`, `aiGeneratedAssets`, `aiProviders`, `aiProviderConnections`
- Mutations: `createAiVideoProject`, `updateAiVideoProject`, `createAiVideoScene`, `updateAiVideoScene`, `importAiVideo`, `generateAiVideoScript`, `createAiProvider`, `createAIProviderConnection`, `updateAIProviderConnection`, `deleteAIProviderConnection`, `testAIProviderConnection`

#### Users, Pagination & Filter Facets

- Query: `users(after: String, first: Int, search: String, filters: [UsersFilter!], sort: UsersSortInput)` returns a Relay-style `UserConnection` (`edges` with `cursor`/`node` and `pageInfo` with `hasNextPage`/`endCursor`). Global `search` is case-insensitive across `name`, `email`, and `username`.
- Meta query: `usersMeta(search: String, filters: [UsersFilter!], sort: UsersSortInput)` returns `totalCount` and `filteredCount`.
- Facets query: `dataGridFacets(fields: [String!]!, search: String, filters: [DataGridFilterInput!], facetSearch: String, limit: Int = 50, offset: Int = 0, resource: String = "users")` returns distinct `options` (`value`, `label`, `count`), `totalCount`, and `hasMore` for each allowed field (`name`, `username`, `email`), applying global `search` and active `filters` while excluding each facet's own filter.

- Example queries:

```graphql
query GetUsers(
  $first: Int!
  $after: String
  $search: String
  $filters: [UsersFilter!]
  $sort: UsersSortInput
) {
  users(first: $first, after: $after, search: $search, filters: $filters, sort: $sort) {
    edges {
      cursor
      node {
        id
        name
        email
      }
    }
    pageInfo {
      hasNextPage
      endCursor
    }
  }
  usersMeta(search: $search, filters: $filters, sort: $sort) {
    totalCount
    filteredCount
  }
}

query DataGridFacets(
  $fields: [String!]!
  $search: String
  $filters: [DataGridFilterInput!]
  $facetSearch: String
  $limit: Int
  $offset: Int
) {
  dataGridFacets(
    fields: $fields
    search: $search
    filters: $filters
    facetSearch: $facetSearch
    limit: $limit
    offset: $offset
  ) {
    field
    totalCount
    hasMore
    options {
      value
      label
      count
    }
  }
}
```

Open GraphiQL (`/graphiql`) to explore the API during development.

For copy/paste request examples and workflow order, see `graphql/graphiql-examples.md`.

#### Roles & Permissions

Authorization is deny-by-default: a permission that is not explicitly granted through a role (or a user role assignment) is denied. Permissions live in a central catalog (`config/authorization.php`, synced to the `permissions` table by `AuthorizationSeeder`); roles reference the catalog with explicit `ALLOW`/`DENY` effects, and `DENY` takes precedence when multiple roles are combined.

- Queries:
  - `permissions` returns the full permission catalog (`key`, `resource`, `name`, `page_key`, `category`, `action`, `sort_order`, plus `is_delegable`/`is_global_only` flags).
  - `rolesGroupedByScope` returns roles grouped into `globalRoles` and per-organization groups; the backend only includes organizations the caller is authorized to see.
  - `role(id)` returns a single role; `Role.permissionAssignments` exposes its `ALLOW`/`DENY` entries.
- Mutations:
  - `createRole(input)` creates a global role (omit `organization_id`) or an organization role.
  - `updateRole(id, input)` updates label, description, and active status.
  - `updateRolePermissions(role_id, permissions: [{ permission_key, effect }])` transactionally replaces the role's complete permission configuration.
  - `deleteRole(id)` deletes a role; protected system roles are rejected.
- User role assignment mutations (in `graphql/users/`): `assignUserRole`, `revokeUserRoleAssignment`, `upsertUserRoles`, `createCustomRole`, and `setCustomRolePermissions`.
- Role administration operations require the `admin.roles.*` permissions (`admin.roles.view`, `create`, `update`, `delete`, `assign`, `manage_permissions`). System roles (`is_system`) cannot be deleted or deactivated, and permission changes are recorded in the `role_permission_audits` audit table.

```graphql
query GetRolesGrouped {
  rolesGroupedByScope {
    globalRoles {
      id
      key
      label
      is_system
    }
    organizations {
      organization {
        id
        name
      }
      roles {
        id
        label
        scope
      }
    }
  }
}

query GetPermissions {
  permissions {
    key
    name
    page_key
    action
  }
}

mutation UpdateRolePermissions($role_id: ID!, $permissions: [PermissionAssignmentInput!]!) {
  updateRolePermissions(role_id: $role_id, permissions: $permissions) {
    id
    permissionAssignments {
      permission { key }
      effect
    }
  }
}
```

#### User metadata and organizations

- `user_meta` stores repeatable user-defined values as PostgreSQL `JSONB`, keyed by `meta_key` and ordered by `position`. Use it for optional details such as multiple phone numbers or addresses. It is intentionally flexible; fields that need frequent relational filtering should use dedicated tables.
- Current profile contact keys consumed by the React admin user form:
  - `profile.phone` (string): preferred/primary phone summary value
  - `profile.phone_numbers` (JSON array): repeatable phone entries
  - `profile.addresses` (JSON array): repeatable address entries
- Example `profile.phone_numbers` item:

  ```json
  {
    "type": "mobile",
    "customType": "",
    "number": "5551234567",
    "isPrimary": true,
    "isDefault": true,
    "archived": false
  }
  ```

- Example `profile.addresses` item:

  ```json
  {
    "type": "primary",
    "customType": "",
    "street": "123 Main St",
    "address2": "Apt 4",
    "city": "Nashville",
    "state": "TN",
    "zip": "37201",
    "postalCode": "37201",
    "country": "US",
    "isPrimary": true,
    "isDefault": true,
    "archived": false
  }
  ```

- `organizations` stores organization names, optional unique slugs, descriptions, `is_global` flag (for the seeded `Global` system administration organization, which cannot be deleted), and `primary_contact_user_id`. `organization_addresses` stores multiple locations per organization along with optional per-location contact details (`contact_name`, `contact_email`, `contact_phone`). `organization_roles` defines which roles are available to each organization (system/global-only roles are reserved for the `Global` organization). `user_organizations` links users to organizations, with optional membership `role` and `title`; each user can have one membership row per organization.
- `roles` stores global roles (`organization_id` null, `scope` = `global`) and organization roles (`scope` = `organization`), with `is_system` marking protected system roles. `role_permissions` holds each role's explicit `allow`/`deny` decision per permission (one row per `role_id` + `permission_id`; no row means inherit, which is deny). `user_role_assignments` links users to roles (a user can hold multiple roles per organization), and `role_permission_audits` records who changed which role permission, from which effect to which effect.
- GraphQL queries: `userMetadata(user_id)`, `User.userMeta`, `organizations`, `organization(id)`, plus the role administration queries listed under "Roles & Permissions".
- GraphQL mutations: `createAdminUser`, `updateAdminUser`, `deleteAdminUsers`, `mergeAdminUsers`, `createUserMeta`, `updateUserMeta`, `deleteUserMeta`, `createOrganization`, `updateOrganization`, `deleteOrganization`, `setOrganizationAvailableRoles`, `assignUserToOrganization`, and `removeUserFromOrganization`.
- These user administration, metadata, and organization operations require an authenticated Sanctum user who is authorized by the permission system. Authorization is deny-by-default: users need the applicable permission through an assigned role. The `AuthorizationSeeder` (part of `php artisan db:seed`) assigns the protected `system_administrator` role, which grants every permission, to users whose email is listed in the backend `ADMIN_USER_EMAILS` environment variable. The allow-list is empty by default, so configure it before using these operations. For example: `ADMIN_USER_EMAILS=admin@example.com,another-admin@example.com`.
- The migrations are applied with the normal `php artisan migrate` command. Deleting a user or organization cascades its metadata or membership rows.
- GraphiQL at `/graphiql` targets `/graphql` and reads the active Lighthouse schema through introspection. The added operations appear in its documentation explorer; no separate GraphiQL schema file or setting needs updating.

## Testing

Laravel tests use PostgreSQL against a dedicated `doc_wrapper_test` database, separate from the application database.

Start the local test database and run the suite:

```bash
docker compose up -d postgres_test
php artisan test
```

The test service listens on port `5433`; `phpunit.xml` selects that connection by default. CI starts its own PostgreSQL service and overrides the port to `5432`. Test migrations and data stay isolated from the development `doc_wrapper` database.

The project also includes Pest, PHPStan, and frontend lint/type checks to keep the codebase consistent.

## Environment Notes

Typical Laravel environment variables apply. Common ones include:

- `APP_NAME`
- `APP_ENV`
- `APP_KEY`
- `APP_URL`
- `DB_CONNECTION`
- `DB_DATABASE`
- `SANCTUM_STATEFUL_DOMAINS`

## License

MIT
