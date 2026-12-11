<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    use HasUuids;

    protected $fillable = [
        'key', 'slug', 'label', 'description', 'role_type', 'scope',
        'organization_id', 'is_system', 'is_active', 'created_by',
    ];

    protected function casts(): array
    {
        return ['is_system' => 'boolean', 'is_active' => 'boolean'];
    }

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /** @return BelongsToMany<User, $this> */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_roles')->withTimestamps();
    }

    /** @return BelongsToMany<Permission, $this> */
    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class)->withPivot('effect')->withTimestamps();
    }

    /** @return HasMany<RolePermissionAudit, $this> */
    public function audits(): HasMany
    {
        return $this->hasMany(RolePermissionAudit::class);
    }

    public function isGlobalRole(): bool
    {
        return $this->organization_id === null;
    }

    public function isSystemRole(): bool
    {
        return $this->is_system;
    }
}
