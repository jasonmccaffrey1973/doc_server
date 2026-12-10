<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Organization extends Model
{
    use HasUuids;

    protected $fillable = ['name', 'slug', 'description', 'is_global', 'primary_contact_user_id'];

    protected function casts(): array
    {
        return [
            'is_global' => 'boolean',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function primaryContact(): BelongsTo
    {
        return $this->belongsTo(User::class, 'primary_contact_user_id');
    }

    /** @return HasMany<OrganizationAddress, $this> */
    public function addresses(): HasMany
    {
        return $this->hasMany(OrganizationAddress::class);
    }

    /** @return BelongsToMany<Role, $this> */
    public function availableRoles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'organization_roles')->withTimestamps();
    }

    /** @return HasMany<UserOrganization, $this> */
    public function memberships(): HasMany
    {
        return $this->hasMany(UserOrganization::class);
    }
}
