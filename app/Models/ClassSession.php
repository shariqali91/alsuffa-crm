<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class ClassSession extends Model
{
    use HasUlids;

    protected $table = 'class_sessions';
    protected $guarded = [];

    protected $casts = ['start_at' => 'datetime', 'artifacts_synced_at' => 'datetime', 'teacher_joined_at' => 'datetime', 'is_makeup' => 'boolean', 'is_trial' => 'boolean'];

    public function course() { return $this->belongsTo(Course::class); }
    public function teacher() { return $this->belongsTo(User::class, 'teacher_id'); }
    public function enrollment() { return $this->belongsTo(Enrollment::class); }
    public function students() { return $this->belongsToMany(User::class, 'session_students', 'session_id', 'student_id'); }
    public function attendance() { return $this->hasMany(Attendance::class, 'session_id'); }
    public function reports() { return $this->hasMany(LessonReport::class, 'session_id'); }
    public function audit() { return $this->hasOne(SessionAudit::class, 'session_id'); }
    public function changes() { return $this->hasMany(ScheduleChange::class, 'session_id'); }
    public function trial() { return $this->hasOne(TrialRequest::class, 'session_id'); }
    public function endAt() { return $this->start_at->copy()->addMinutes($this->duration_min); }
}
