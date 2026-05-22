<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UploadedFile extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'classroom_id',
        'original_name',
        'stored_name',
        'path',
        'mime_type',
        'size_bytes',
        'status',
        'extracted_text',
        'extraction_metadata',
        'extracted_at',
        'notes_title',
        'notes_markdown',
        'notes_metadata',
        'notes_generated_at',
        'processing_error',
    ];

    protected $casts = [
        'size_bytes' => 'integer',
        'extraction_metadata' => 'array',
        'extracted_at' => 'datetime',
        'notes_metadata' => 'array',
        'notes_generated_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function classroom()
    {
        return $this->belongsTo(Classroom::class);
    }
}
