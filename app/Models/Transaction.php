<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'customer_id',
        'courier_id',
        'invoice_number',
        'date',
        'status',
        'total_price',
        'payment_method',
        'is_paid',
        'payment_proof',
        'payment_status',
        'rejection_reason',
        'delivery_address',
        'dest_latitude',
        'dest_longitude',
    ];

    protected function casts(): array
    {
        return [
            'is_paid' => 'boolean',
            'dest_latitude' => 'decimal:8',
            'dest_longitude' => 'decimal:8',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function courier()
    {
        return $this->belongsTo(User::class, 'courier_id');
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function transactionDetails()
    {
        return $this->hasMany(TransactionDetail::class);
    }
}
