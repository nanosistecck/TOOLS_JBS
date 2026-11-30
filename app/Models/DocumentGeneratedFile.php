<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DocumentGeneratedFile extends Model
{
    use HasFactory;

    protected $fillable = [
        'submission_id',
        'user_id',
        'template_id',
        'template_name',
        'file_name',
        'file_path',
    ];

    public function submission()
    {
        return $this->belongsTo(DocumentSubmission::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function template()
    {
        return $this->belongsTo(DocumentTemplate::class);
    }
}
