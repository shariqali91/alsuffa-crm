<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    use HasUlids;

    protected $table = 'attendance';
    protected $guarded = [];
    const CREATED_AT = null;
    protected $casts = ['joined_at' => 'datetime', 'left_at' => 'datetime'];

    public function session() { return $this->belongsTo(ClassSession::class, 'session_id'); }
    public function user() { return $this->belongsTo(User::class); }
    public function markedBy() { return $this->belongsTo(User::class, 'marked_by_id'); }
}
