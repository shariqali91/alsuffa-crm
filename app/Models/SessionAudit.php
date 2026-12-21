<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class SessionAudit extends Model
{
    use HasUlids;

    protected $table = 'session_audits';
    protected $guarded = [];
    const CREATED_AT = null;
    protected $casts = ['flagged' => 'boolean', 'reviewed_at' => 'datetime', 'teacher_notified_at' => 'datetime'];

    public function session() { return $this->belongsTo(ClassSession::class, 'session_id'); }
    public function reviewer() { return $this->belongsTo(User::class, 'reviewer_id'); }
}
