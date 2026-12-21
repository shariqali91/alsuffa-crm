<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    use HasUlids;

    protected $table = 'activity_logs';
    protected $guarded = [];
    const UPDATED_AT = null;
    protected $casts = ['details' => 'array'];

    public function actor() { return $this->belongsTo(User::class, 'actor_id'); }
}
