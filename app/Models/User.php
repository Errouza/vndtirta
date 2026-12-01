<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'phone',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Get the customer profile associated with the user (for role 'pelanggan').
     */
    public function customer()
    {
        return $this->hasOne(Customer::class);
    }

    /**
     * Get the transactions created by the user.
     */
    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }

    /**
     * Get the transactions assigned to the user as a courier.
     */
    public function courierTransactions()
    {
        return $this->hasMany(Transaction::class, 'courier_id');
    }

    /**
     * Get the stock production records created by the user.
     */
    public function stockProductions()
    {
        return $this->hasMany(StockProduction::class);
    }

    /**
     * Get the courier's latest GPS location.
     */
    public function courierLocation()
    {
        return $this->hasOne(CourierLocation::class);
    }
}
