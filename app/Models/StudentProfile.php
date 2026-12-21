<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class StudentProfile extends Model
{
    use HasUlids;

    protected $table = 'student_profiles';
    protected $guarded = [];
    const UPDATED_AT = null;
    protected $casts = ['preferred_days' => 'array', 'guardian_consent_at' => 'datetime'];

    public function user() { return $this->belongsTo(User::class); }
    public function parent() { return $this->belongsTo(User::class, 'parent_id'); }
    public function requestedCourse() { return $this->belongsTo(Course::class, 'requested_course_id'); }
}
