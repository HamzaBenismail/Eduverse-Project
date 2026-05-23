<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AssessmentAnswer extends Model
{
    use HasFactory;

    protected $fillable = [
        'submission_id',
        'question_id',
        'answer_text',
        'selected_option',
        'is_correct',
        'score',
        'max_score',
        'feedback',
        'grading_metadata',
        'teacher_adjusted',
    ];

    protected $casts = [
        'is_correct' => 'boolean',
        'score' => 'float',
        'max_score' => 'float',
        'grading_metadata' => 'array',
        'teacher_adjusted' => 'boolean',
    ];

    public function submission()
    {
        return $this->belongsTo(AssessmentSubmission::class, 'submission_id');
    }

    public function question()
    {
        return $this->belongsTo(AssessmentQuestion::class, 'question_id');
    }
}
