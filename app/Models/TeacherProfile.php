<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class TeacherProfile extends Model
{
    use HasUlids;

    protected $table = 'teacher_profiles';
    protected $guarded = [];
    const UPDATED_AT = null;
    protected $casts = ['course_ids' => 'array'];

    public const EDUCATION = [
        'DARS_E_NIZAMI' => 'Dars-e-Nizami (Alim / Alimah)', 'HIFZ' => 'Hafiz / Hafizah', 'MASTERS' => "Master's degree", 'BACHELORS' => "Bachelor's degree",
        'INTERMEDIATE' => 'Intermediate (FA / FSc / A-levels)', 'MATRIC' => 'Matric / O-levels', 'OTHER' => 'Other',
    ];
    public const ENGLISH = [
        'NATIVE' => ['Native / bilingual', 'Teaches comfortably in English'],
        'FLUENT' => ['Fluent', 'Explains lessons in English with ease'],
        'CONVERSATIONAL' => ['Conversational', 'Simple instructions and greetings'],
        'BASIC' => ['Basic', 'Teaches mainly in Urdu or Arabic'],
    ];
    public const EXPERIENCE = [0 => 'Less than 1 year', 1 => '1 year', 2 => '2 years', 3 => '3–4 years', 5 => '5–9 years', 10 => '10+ years'];

    public function user() { return $this->belongsTo(User::class); }
    public function teaches(string $courseId): bool { return in_array($courseId, $this->course_ids ?? [], true); }
}
