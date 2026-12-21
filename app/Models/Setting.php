<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $primaryKey = 'key';
    public $incrementing = false;
    protected $keyType = 'string';
    const CREATED_AT = null;
    protected $guarded = [];
    protected $casts = ['value' => 'array'];
}
