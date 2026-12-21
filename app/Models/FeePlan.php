<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class FeePlan extends Model
{
    use HasUlids;

    protected $table = 'fee_plans';
    protected $guarded = [];
    public $timestamps = false;
    protected $casts = ['active' => 'boolean'];

    public function course() { return $this->belongsTo(Course::class); }
    public function enrollments() { return $this->hasMany(Enrollment::class); }
}
