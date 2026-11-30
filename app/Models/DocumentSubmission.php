<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class DocumentSubmission extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'form_type',
        'producer_id',
        'property_id',
        'producer_name',
        'producer_cpf',
        'source_submission_id',
        'raw_data',
        'values',
        'warnings',
        'variant',
        'status',
    ];

    protected $casts = [
        'raw_data' => 'array',
        'values' => 'array',
        'warnings' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function files()
    {
        return $this->hasMany(DocumentGeneratedFile::class, 'submission_id');
    }

    public function producer()
    {
        return $this->belongsTo(Producer::class);
    }

    public function property()
    {
        return $this->belongsTo(Property::class);
    }

    public function source()
    {
        return $this->belongsTo(self::class, 'source_submission_id');
    }

    public function scopeForUser(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }
}
