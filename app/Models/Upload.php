<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class Upload extends Model
{
    use HasUlids;

    protected $table = 'uploads';
    protected $guarded = [];
    const UPDATED_AT = null;
    protected $hidden = ['data'];

    public function owner() { return $this->belongsTo(User::class, 'owner_id'); }
}
