<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'unit',
        'refill_price',
        'new_gallon_price',
        'cost_price',
        'current_stock_isi',
        'current_stock_kosong',
    ];

    public function transactionDetails()
    {
        return $this->hasMany(TransactionDetail::class);
    }

    public function stockProductions()
    {
        return $this->hasMany(StockProduction::class);
    }
}
