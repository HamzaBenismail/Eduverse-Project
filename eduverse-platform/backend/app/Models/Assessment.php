<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Assessment extends Model
{
    use HasFactory;

    protected $fillable = [
        'classroom_id',
        'teacher_id',
        'source_file_id',
        'title',
        'description',
        'question_mode',
        'status',
        'duration_minutes',
        'total_points',
        'ai_metadata',
        'published_at',
    ];

    protected $casts = [
        'duration_minutes' => 'integer',
        'total_points' => 'float',
        'ai_metadata' => 'array',
        'published_at' => 'datetime',
    ];

    public function classroom()
    {
        return $this->belongsTo(Classroom::class);
    }

    public function teacher()
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function sourceFile()
    {
        return $this->belongsTo(UploadedFile::class, 'source_file_id');
    }

    public function sourceFiles()
    {
        return $this->belongsToMany(UploadedFile::class, 'assessment_uploaded_file')
            ->withTimestamps();
    }

    public function questions()
    {
        return $this->hasMany(AssessmentQuestion::class)->orderBy('order_column');
    }

    public function submissions()
    {
        return $this->hasMany(AssessmentSubmission::class);
    }

    public function isPublished()
    {
        return $this->status === 'published';
    }
}
