<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class AdvancePayment extends Model
{
    use HasUlids;

    protected $guarded = [];
    const UPDATED_AT = null;
    protected $casts = ['paid_at' => 'datetime', 'refunded_at' => 'datetime'];

    public function student() { return $this->belongsTo(User::class, 'student_id'); }
    public function recordedBy() { return $this->belongsTo(User::class, 'recorded_by_id'); }
    public function uses() { return $this->hasMany(Payment::class, 'advance_id'); }
}
