<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AssessmentQuestion extends Model
{
    use HasFactory;

    protected $fillable = [
        'assessment_id',
        'type',
        'prompt',
        'options',
        'correct_option',
        'expected_answer',
        'points',
        'order_column',
        'metadata',
    ];

    protected $casts = [
        'options' => 'array',
        'points' => 'float',
        'order_column' => 'integer',
        'metadata' => 'array',
    ];

    protected $hidden = [
        'correct_option',
        'expected_answer',
    ];

    public function assessment()
    {
        return $this->belongsTo(Assessment::class);
    }

    public function answers()
    {
        return $this->hasMany(AssessmentAnswer::class, 'question_id');
    }

    public function isMultipleChoice()
    {
        return $this->type === 'multiple_choice';
    }

    public function isOpen()
    {
        return $this->type === 'open';
    }
}
