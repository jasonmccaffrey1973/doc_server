<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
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
            ['name' => 'Users', 'path' => '/admin/users','visits' => 0],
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
            ]
        ];

        return array_values(array_filter($navigation, fn (array $item): bool => $this->canAccessNavigationItem($item)));
    }

    /**
     * Determine whether the user can access a navigation item.
     *
     * @param  array{name: string, path?: string, itemList?: array<int, array{name: string, path: string}>}  $item
     */
    protected function canAccessNavigationItem(array $item): bool
    {
        return true;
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