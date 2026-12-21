<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    use HasUlids;

    protected $guarded = [];
    protected $hidden = ['password', 'remember_token'];
    protected $casts = ['approved_at' => 'datetime', 'password' => 'hashed', 'must_change_password' => 'boolean'];

    public const ADMIN_ROLES = ['SUPER_ADMIN', 'ADMIN'];

    public function isAdmin(): bool { return in_array($this->role, self::ADMIN_ROLES, true); }
    public function isSuperAdmin(): bool { return $this->role === 'SUPER_ADMIN'; }
    public function isTeacher(): bool { return $this->role === 'TEACHER'; }
    public function isStudent(): bool { return $this->role === 'STUDENT'; }
    public function isParent(): bool { return $this->role === 'PARENT'; }
    public function isStaff(): bool { return $this->isAdmin() || $this->isTeacher(); }
    public function firstName(): string { return explode(' ', trim((string) $this->name))[0] ?? ''; }

    public function studentProfile() { return $this->hasOne(StudentProfile::class); }
    public function teacherProfile() { return $this->hasOne(TeacherProfile::class); }
    public function children() { return $this->hasMany(StudentProfile::class, 'parent_id'); }
    public function studentEnrollments() { return $this->hasMany(Enrollment::class, 'student_id'); }
    public function teacherEnrollments() { return $this->hasMany(Enrollment::class, 'teacher_id'); }
    public function teachingSessions() { return $this->hasMany(ClassSession::class, 'teacher_id'); }
    public function seats() { return $this->belongsToMany(ClassSession::class, 'session_students', 'student_id', 'session_id'); }
    public function attendance() { return $this->hasMany(Attendance::class); }
    public function invoices() { return $this->hasMany(Invoice::class, 'student_id'); }
    public function payouts() { return $this->hasMany(Payout::class, 'teacher_id'); }
    public function appNotifications() { return $this->hasMany(AppNotification::class); }
    public function trialRequests() { return $this->hasMany(TrialRequest::class, 'student_id'); }
    public function trialsTaught() { return $this->hasMany(TrialRequest::class, 'teacher_id'); }
    public function lessonReports() { return $this->hasMany(LessonReport::class, 'student_id'); }
    public function advances() { return $this->hasMany(AdvancePayment::class, 'student_id'); }
    public function consents() { return $this->hasMany(RecordingConsent::class); }
}
