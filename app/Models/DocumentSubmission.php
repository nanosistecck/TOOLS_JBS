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

    public static function identityFor(string $formType, string $producerName, ?string $farmName): string
    {
        $normalize = static function ($value): string {
            return mb_strtoupper(
                preg_replace('/\s+/u', ' ', trim((string) $value)),
                'UTF-8'
            );
        };

        return implode('|', [
            $formType,
            $normalize($producerName),
            $normalize($farmName),
        ]);
    }

    public function identity(): string
    {
        $values = $this->values ?? [];
        $raw = $this->raw_data ?? [];

        $farm = $values['nomeTerra'] ?? $values['nomeFazenda']
            ?? $raw['nomeTerra'] ?? $raw['nomeFazenda'] ?? null;

        return self::identityFor($this->form_type, (string) $this->producer_name, $farm);
    }

    public static function dedupeForUser(int $userId): int
    {
        $groups = [];

        foreach (self::forUser($userId)->orderBy('id')->get() as $submission) {
            $groups[$submission->identity()][] = $submission;
        }

        $removed = 0;
        foreach ($groups as $submissions) {
            foreach (array_slice($submissions, 0, -1) as $old) {
                $old->delete();
                $removed++;
            }
        }

        return $removed;
    }
}
