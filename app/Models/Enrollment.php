<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class Enrollment extends Model
{
    use HasUlids;

    protected $table = 'enrollments';
    protected $guarded = [];
    const UPDATED_AT = null;
    protected $casts = ['start_date' => 'datetime'];

    public function student() { return $this->belongsTo(User::class, 'student_id'); }
    public function teacher() { return $this->belongsTo(User::class, 'teacher_id'); }
    public function course() { return $this->belongsTo(Course::class); }
    public function feePlan() { return $this->belongsTo(FeePlan::class); }
    public function sessions() { return $this->hasMany(ClassSession::class); }
}
