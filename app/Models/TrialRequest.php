<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class TrialRequest extends Model
{
    use HasUlids;

    protected $table = 'trial_requests';
    protected $guarded = [];
    const UPDATED_AT = null;
    protected $casts = ['prefer_female_teacher' => 'boolean', 'scheduled_at' => 'datetime', 'completed_at' => 'datetime', 'decided_at' => 'datetime'];

    public function student() { return $this->belongsTo(User::class, 'student_id'); }
    public function teacher() { return $this->belongsTo(User::class, 'teacher_id'); }
    public function course() { return $this->belongsTo(Course::class); }
    public function session() { return $this->belongsTo(ClassSession::class, 'session_id'); }
}
