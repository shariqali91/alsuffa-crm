<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class Payout extends Model
{
    use HasUlids;

    protected $table = 'payouts';
    protected $guarded = [];
    const UPDATED_AT = null;
    protected $casts = ['paid_at' => 'datetime'];

    public function teacher() { return $this->belongsTo(User::class, 'teacher_id'); }
}
