<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\BelongsToUnit;
use Illuminate\Database\Eloquent\Model;

/** Sala/consultório. O display_name é o que aparece na TV ("Sala 3"). */
class Room extends Model
{
    use BelongsToTenant, BelongsToUnit;

    protected $fillable = ['tenant_id', 'unit_id', 'display_name', 'internal_type', 'sort', 'active'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }
}
