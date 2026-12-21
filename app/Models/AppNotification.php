<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class AppNotification extends Model
{
    use HasUlids;

    protected $table = 'notifications';
    protected $guarded = [];
    const UPDATED_AT = null;
    protected $casts = ['read_at' => 'datetime'];

    public function user() { return $this->belongsTo(User::class); }
}
