<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RolePermissionAudit extends Model
{
    use HasUuids;

    protected $fillable = ['role_id', 'organization_id', 'permission_key', 'permission_id', 'old_effect', 'new_effect', 'performed_by'];

    /** @return BelongsTo<Role, $this> */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }
}
