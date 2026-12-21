<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class Announcement extends Model
{
    use HasUlids;

    protected $table = 'announcements';
    protected $guarded = [];
    const UPDATED_AT = null;
    public function author() { return $this->belongsTo(User::class, 'author_id'); }
}
