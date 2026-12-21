<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    use HasUlids;

    protected $table = 'invoices';
    protected $guarded = [];

    protected $casts = ['issued_at' => 'datetime', 'due_date' => 'datetime', 'last_reminder_at' => 'datetime'];

    public function student() { return $this->belongsTo(User::class, 'student_id'); }
    public function items() { return $this->hasMany(InvoiceItem::class); }
    public function payments() { return $this->hasMany(Payment::class); }
    public function balance(): int { return max(0, $this->total_cents - $this->paid_cents); }
    public function isOpen(): bool { return in_array($this->status, ['UNPAID', 'PARTIALLY_PAID', 'OVERDUE'], true); }
}
