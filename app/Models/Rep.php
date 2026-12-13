<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Rep extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'active'];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'assigned_count' => 'integer'];
    }

    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class);
    }
}
