<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class LessonReport extends Model
{
    use HasUlids;

    protected $table = 'lesson_reports';
    protected $guarded = [];
    const UPDATED_AT = null;
    protected $casts = ['date' => 'datetime', 'pages_memorized' => 'float'];

    public function session() { return $this->belongsTo(ClassSession::class, 'session_id'); }
    public function student() { return $this->belongsTo(User::class, 'student_id'); }
    public function teacher() { return $this->belongsTo(User::class, 'teacher_id'); }
    public function course() { return $this->belongsTo(Course::class); }
}
