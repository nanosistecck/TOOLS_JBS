<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Producer extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'name', 'cpf'];

    public function scopeForUser(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    public function properties(): HasMany
    {
        return $this->hasMany(Property::class);
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(DocumentSubmission::class);
    }
}
