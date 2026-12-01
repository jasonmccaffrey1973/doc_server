<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserMeta extends Model
{
    use HasUuids;

    protected $table = 'user_meta';

    protected $fillable = ['user_id', 'meta_key', 'meta_value', 'position'];

    protected function casts(): array
    {
        return ['meta_value' => 'json'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
