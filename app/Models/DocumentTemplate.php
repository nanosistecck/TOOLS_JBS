<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class DocumentTemplate extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'name',
        'slug',
        'form_type',
        'variant',
        'file_path',
        'original_name',
        'tags',
        'active',
        'uploaded_by',
    ];

    protected $casts = [
        'tags' => 'array',
        'active' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function files()
    {
        return $this->hasMany(DocumentTemplateFile::class, 'template_id');
    }

    public function scopeForUser(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('active', true);
    }

    public static function storageFolderFor(string $formType, string $variant): string
    {
        $configured = config("forms.{$formType}.variants.{$variant}");

        if (is_string($configured) && $configured !== '') {
            return $configured;
        }

        $slug = Str::slug($variant);

        return $slug === '' ? 'modelos' : "modelos-{$slug}";
    }
}
