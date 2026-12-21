<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use HasUlids;

    protected $table = 'payments';
    protected $guarded = [];
    const UPDATED_AT = null;
    protected $casts = ['paid_at' => 'datetime'];

    public function invoice() { return $this->belongsTo(Invoice::class); }
    public function recordedBy() { return $this->belongsTo(User::class, 'recorded_by_id'); }
    public function advance() { return $this->belongsTo(AdvancePayment::class, 'advance_id'); }
    public function receiptUpload() { return $this->belongsTo(Upload::class, 'receipt_upload_id'); }
}
