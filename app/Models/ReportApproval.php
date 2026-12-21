<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

/** An admin's approval of one student's monthly report. Without it, students and parents can't open that month. */
class ReportApproval extends Model
{
    use HasUlids;

    protected $guarded = [];
    public $timestamps = false;
    protected $casts = ['approved_at' => 'datetime'];

    public function student() { return $this->belongsTo(User::class, 'student_id'); }
    public function approver() { return $this->belongsTo(User::class, 'approved_by'); }

    public static function isApproved(string $studentId, string $period): bool
    {
        return self::where('student_id', $studentId)->where('period', $period)->exists();
    }

    /** Approved months for a student, newest first. */
    public static function periodsFor(string $studentId): array
    {
        return self::where('student_id', $studentId)->orderByDesc('period')->pluck('period')->all();
    }
}
