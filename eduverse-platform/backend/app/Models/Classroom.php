<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Classroom extends Model
{
    use HasFactory;

    protected $fillable = [
        'teacher_id',
        'name',
        'description',
        'invite_code',
        'default_ai_level',
    ];

    protected $casts = [
        'default_ai_level' => 'integer',
    ];

    protected static function booted()
    {
        static::creating(function (Classroom $classroom) {
            if (! $classroom->invite_code) {
                $classroom->invite_code = static::generateInviteCode();
            }
        });
    }

    public static function generateInviteCode()
    {
        do {
            $code = strtoupper(Str::random(8));
        } while (static::where('invite_code', $code)->exists());

        return $code;
    }

    public function teacher()
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function students()
    {
        return $this->belongsToMany(User::class, 'classroom_user', 'classroom_id', 'student_id')
            ->withPivot('joined_at')
            ->withTimestamps();
    }

    public function uploadedFiles()
    {
        return $this->hasMany(UploadedFile::class);
    }

    public function assessments()
    {
        return $this->hasMany(Assessment::class);
    }
}
