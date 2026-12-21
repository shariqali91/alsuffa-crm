<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class ScheduleChange extends Model
{
    use HasUlids;

    protected $table = 'schedule_changes';
    protected $guarded = [];
    const UPDATED_AT = null;
    protected $casts = ['from_start' => 'datetime', 'to_start' => 'datetime'];

    public function session() { return $this->belongsTo(ClassSession::class, 'session_id'); }
    public function by() { return $this->belongsTo(User::class, 'by_id'); }
}
