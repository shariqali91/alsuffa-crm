<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class RecordingConsent extends Model
{
    use HasUlids;

    protected $table = 'recording_consents';
    protected $guarded = [];
    public $timestamps = false;
    protected $casts = ['accepted_at' => 'datetime'];

    public function user() { return $this->belongsTo(User::class); }
}
