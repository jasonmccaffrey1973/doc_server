<?php

namespace App\Models;

use App\Authorization\AuthorizationService;
// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Sanctum\HasApiTokens;

/**
 * @property string $id
 * @property string|null $given_name
 * @property string|null $family_name
 * @property string|null $suffix
 * @property string|null $title
 * @property string|null $name
 * @property string|null $username
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'username', 'email', 'password', 'given_name', 'family_name', 'suffix', 'title'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasUuids, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * The "type" of the auto-incrementing ID.
     *
     * @var string
     */
    protected $keyType = 'string';

    /**
     * Indicates if the IDs are auto-incrementing.
     *
     * @var bool
     */
    public $incrementing = false;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    /**
     * Get the fillable attributes for name fields.
     *
     * @return array<string, string>
     */
    public function getFillableAttributes(): array
    {
        return [
            'given_name' => 'string:100',
            'family_name' => 'string:100',
            'suffix' => 'string:50',
            'title' => 'string:50',
        ];
    }

    /**
     * Get the attributes that should be converted to date objects.
     *
     * @return array<string, string>
     */
    public function getDates(): array
    {
        return [
            'email_verified_at',
            'two_factor_confirmed_at',
            'created_at',
            'updated_at',
        ];
    }

    /**
     * Navigation item names gated by a permission key. Items without an entry
     * (public pages, and pages whose permissions are not yet registered) stay
     * visible to everyone until their catalog entries are added.
     *
     * @var array<string, string>
     */
    private const NAVIGATION_PERMISSIONS = [
        'Users' => 'users.manage',
        'Courses' => 'courses.view',
        'Lessons' => 'lessons.view',
        'Organizations' => 'organizations.view',
        'Roles' => 'admin.roles.view',
        'Editor' => 'lessons.view',
        'Media Management' => 'media.view',
    ];

    /**
     * Lazily computed authorization results for the mapped navigation keys.
     *
     * @var array<string, bool>|null
     */
    private ?array $navigationPermissionCache = null;

    /**
     * Get the navigation links this user can access.
     *
     * @return array<int, array{name: string, path?: string, itemList?: array<int, array{name: string, path: string, itemList?: array<int, array{name: string, path: string}>}>}>
     */
    public function navigationLinks(): array
    {
        $navigation = [
            ['name' => 'Home', 'path' => '/', 'visits' => 0],
            ['name' => 'About', 'path' => '/about', 'visits' => 0],
            ['name' => 'Contact', 'path' => '/contact', 'visits' => 0],
            [
                'name' => 'Dashboard',
                'visits' => 0,
                'itemList' => [
                    ['name' => 'Analytics', 'path' => '/dashboard/analytics', 'visits' => 0],
                    ['name' => 'Reports', 'path' => '/dashboard/reports', 'visits' => 0],
                    ['name' => 'Settings', 'path' => '/dashboard/settings', 'visits' => 0],
                ],
            ],
            ['name' => 'Users', 'path' => '/admin/users', 'visits' => 0],
            [
                'name' => 'Courses',
                'visits' => 0,
                'itemList' => [
                    ['name' => 'Courses', 'path' => '/admin/courses', 'visits' => 0],
                    ['name' => 'Chapters', 'path' => '/admin/chapters', 'visits' => 0],
                    ['name' => 'Lessons', 'path' => '/admin/lessons', 'visits' => 0],
                    ['name' => 'Quizzes', 'path' => '/admin/quizzes', 'visits' => 0],
                ],
            ],
            [
                'name' => 'Organizations',
                'visits' => 0,
                'itemList' => [
                    ['name' => 'Organizations', 'path' => '/admin/organizations', 'visits' => 0],
                    ['name' => 'Roles', 'path' => '/admin/roles', 'visits' => 0],
                ],
            ],
            [
                'name' => 'Documents',
                'visits' => 0,
                'itemList' => [
                    ['name' => 'Editor', 'path' => '/lesson-editor', 'visits' => 0],
                    ['name' => 'Media Management', 'path' => '/media-manager', 'visits' => 0],
                ],
            ],
            ['name' => 'Generated Assets',
                'visits' => 0,
                'itemList' => [
                    ['name' => 'Characters', 'path' => '/assets/characters', 'visits' => 0],
                    ['name' => 'Scenes', 'path' => '/assets/scenes', 'visits' => 0],
                    ['name' => 'Equipment', 'path' => '/assets/equipment', 'visits' => 0],
                ],
            ],
        ];

        return collect($navigation)
            ->map(function (array $item): array {
                if (! empty($item['itemList'])) {
                    $item['itemList'] = array_values(array_filter(
                        $item['itemList'],
                        fn (array $child): bool => $this->canAccessNavigationItem($child),
                    ));
                }

                return $item;
            })
            ->filter(fn (array $item): bool => $this->canAccessNavigationItem($item)
                && (! array_key_exists('itemList', $item) || $item['itemList'] !== []))
            ->values()
            ->all();
    }

    /**
     * Determine whether the user can access a navigation item.
     *
     * A group stays visible when at least one of its children is visible.
     * Items without a path (groups and placeholders) are always accessible.
     *
     * @param  array{name: string, path?: string, itemList?: array<int, array{name: string, path: string}>}  $item
     */
    protected function canAccessNavigationItem(array $item): bool
    {
        $children = $item['itemList'] ?? [];

        if ($children !== []) {
            return collect($children)->contains(fn (array $child): bool => $this->canAccessNavigationItem($child));
        }

        if (! array_key_exists('path', $item)) {
            return true;
        }
        $permissionKey = self::NAVIGATION_PERMISSIONS[$item['name']] ?? null;

        if ($permissionKey === null) {
            return true;
        }

        if ($this->navigationPermissionCache === null) {
            $this->navigationPermissionCache = [];

            foreach (array_unique(array_values(self::NAVIGATION_PERMISSIONS)) as $key) {
                $this->navigationPermissionCache[$key] = $this->canUsePermissionAnywhere($key);
            }
        }

        return $this->navigationPermissionCache[$permissionKey];
    }

    /**
     * Whether the user holds the permission globally, in any organization, or
     * in any course — matching how the page-level authorizers gate access.
     *
     * The allowsAny* helpers ignore pivot deny effects, so each visible
     * scope is re-checked with allows() to keep deny-precedence intact.
     */
    private function canUsePermissionAnywhere(string $permissionKey): bool
    {
        $authorization = app(AuthorizationService::class);

        if ($authorization->allows($this, $permissionKey)) {
            return true;
        }

        $organizationIds = $authorization->visibleOrganizationIds($this, $permissionKey);

        if ($organizationIds === null) {
            return true;
        }

        foreach ($organizationIds as $organizationId) {
            $organization = Organization::query()->find($organizationId);

            if ($organization !== null && $authorization->allows($this, $permissionKey, $organization)) {
                return true;
            }
        }

        $courseIds = $authorization->visibleCourseIds($this, $permissionKey);

        if ($courseIds === null) {
            return true;
        }

        foreach ($courseIds as $courseId) {
            $course = Course::query()->find($courseId);

            if ($course !== null && $authorization->allows($this, $permissionKey, $course)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get all activities for this user.
     */
    public function activities(): HasMany
    {
        return $this->hasMany(UserActivity::class);
    }

    /** Get the user's organization memberships. */
    public function organizationMemberships(): HasMany
    {
        return $this->hasMany(UserOrganization::class);
    }

    /** Get the user's repeatable metadata values. */
    public function userMeta(): HasMany
    {
        return $this->hasMany(UserMeta::class);
    }

    /** Get the roles directly assigned to this user. */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_roles')->withTimestamps();
    }

    public function roleAssignments(): HasMany
    {
        return $this->hasMany(UserRoleAssignment::class);
    }
}
