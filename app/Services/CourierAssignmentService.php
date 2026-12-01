<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\User;

class CourierAssignmentService
{
    /**
     * Cari user dengan role 'kurir' yang memiliki jumlah transaksi aktif
     * ('diproses' atau 'dikirim') paling sedikit, lalu isi courier_id pada transaksi.
     */
    public function assign(Transaction $transaction): ?User
    {
        $courier = User::where('role', 'kurir')
            ->withCount([
                'courierTransactions as active_tasks_count' => function ($query) {
                    $query->whereIn('status', ['diproses', 'dikirim']);
                },
            ])
            ->orderBy('active_tasks_count', 'asc')
            ->orderBy('id', 'asc')
            ->first();

        if ($courier) {
            $transaction->update([
                'courier_id' => $courier->id,
            ]);
        }

        return $courier;
    }
}
