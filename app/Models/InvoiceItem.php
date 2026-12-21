<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class InvoiceItem extends Model
{
    use HasUlids;

    protected $table = 'invoice_items';
    protected $guarded = [];
    public $timestamps = false;
    public function invoice() { return $this->belongsTo(Invoice::class); }
    public function enrollment() { return $this->belongsTo(Enrollment::class); }
}
