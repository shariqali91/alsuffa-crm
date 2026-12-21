<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class Course extends Model
{
    use HasUlids;

    protected $table = 'courses';
    protected $guarded = [];
    const UPDATED_AT = null;
    protected $casts = ['active' => 'boolean'];

    public function feePlans() { return $this->hasMany(FeePlan::class); }
    public function enrollments() { return $this->hasMany(Enrollment::class); }
    public function sessions() { return $this->hasMany(ClassSession::class); }
}
