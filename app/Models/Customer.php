<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    use HasFactory;

    protected $table = 'customers';

    protected $fillable = [
        'customer_code',
        'customer_name',
        'address',
        'phone',
        'email',
        'status',
        'notes',
    ];

    /**
     * Relasi ke tarif maklon customer.
     */
    public function tariffs(): HasMany
    {
        return $this->hasMany(Tariff::class, 'customer_id');
    }

    /**
     * Relasi ke orders customer.
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'customer_id');
    }

    /**
     * Relasi ke batch benang milik customer.
     */
    public function yarnBatches(): HasMany
    {
        return $this->hasMany(YarnBatch::class, 'customer_id');
    }

    /**
     * Relasi ke Surat Jalan (Deliveries) customer.
     */
    public function deliveries(): HasMany
    {
        return $this->hasMany(Delivery::class, 'customer_id');
    }

    /**
     * Relasi ke Kontrabon (Contract Bons) customer.
     */
    public function contractBons(): HasMany
    {
        return $this->hasMany(ContractBon::class, 'customer_id');
    }

    /**
     * Cek apakah customer sudah memiliki transaksi/order di database.
     */
    public function hasTransactions(): bool
    {
        return \Illuminate\Support\Facades\DB::table('orders')->where('customer_id', $this->id)->exists()
            || \Illuminate\Support\Facades\DB::table('deliveries')->where('customer_id', $this->id)->exists()
            || \Illuminate\Support\Facades\DB::table('contract_bons')->where('customer_id', $this->id)->exists()
            || $this->tariffs()->exists();
    }

    /**
     * Jumlah order yang dimiliki customer.
     */
    public function ordersCount(): int
    {
        return \Illuminate\Support\Facades\DB::table('orders')->where('customer_id', $this->id)->count();
    }
}
