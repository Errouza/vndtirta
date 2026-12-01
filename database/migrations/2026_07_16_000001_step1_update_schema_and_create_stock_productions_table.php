<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Perbarui tabel users: enum role mencakup 'pelanggan' dan tambah kolom phone
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['superadmin', 'pemilik', 'kurir', 'pelanggan'])
                ->default('pelanggan')
                ->change();

            if (!Schema::hasColumn('users', 'phone')) {
                $table->string('phone', 30)->nullable()->after('role');
            }
        });

        // 2. Tambah kolom user_id (nullable FK ke users) pada tabel customers
        Schema::table('customers', function (Blueprint $table) {
            if (!Schema::hasColumn('customers', 'user_id')) {
                $table->foreignId('user_id')
                    ->nullable()
                    ->after('id')
                    ->constrained('users')
                    ->nullOnDelete();
            }
        });

        // 3. Perbarui tabel transactions:
        //    Aman untuk data lama yang masih berstatus 'menunggu' sebelum mengubah enum final
        Schema::table('transactions', function (Blueprint $table) {
            $table->enum('status', ['menunggu', 'menunggu_bayar', 'diproses', 'dikirim', 'selesai', 'batal'])
                ->default('menunggu_bayar')
                ->change();
        });

        DB::table('transactions')
            ->where('status', 'menunggu')
            ->update(['status' => 'diproses']);

        Schema::table('transactions', function (Blueprint $table) {
            $table->enum('status', ['menunggu_bayar', 'diproses', 'dikirim', 'selesai', 'batal'])
                ->default('menunggu_bayar')
                ->change();

            if (!Schema::hasColumn('transactions', 'payment_proof')) {
                $table->string('payment_proof')->nullable()->after('is_paid');
            }

            if (!Schema::hasColumn('transactions', 'payment_status')) {
                $table->enum('payment_status', ['pending', 'lunas', 'ditolak'])
                    ->default('pending')
                    ->after('payment_proof');
            }

            if (!Schema::hasColumn('transactions', 'delivery_address')) {
                $table->text('delivery_address')->nullable()->after('payment_status');
            }

            if (!Schema::hasColumn('transactions', 'dest_latitude')) {
                $table->decimal('dest_latitude', 10, 8)->nullable()->after('delivery_address');
            }

            if (!Schema::hasColumn('transactions', 'dest_longitude')) {
                $table->decimal('dest_longitude', 11, 8)->nullable()->after('dest_latitude');
            }
        });

        // 4. Buat tabel baru stock_productions
        if (!Schema::hasTable('stock_productions')) {
            Schema::create('stock_productions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->integer('qty_produced');
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_productions');

        Schema::table('transactions', function (Blueprint $table) {
            $table->enum('status', ['menunggu', 'menunggu_bayar', 'diproses', 'dikirim', 'selesai', 'batal'])
                ->default('menunggu')
                ->change();
        });

        DB::table('transactions')
            ->whereIn('status', ['menunggu_bayar', 'diproses'])
            ->update(['status' => 'menunggu']);

        Schema::table('transactions', function (Blueprint $table) {
            $table->enum('status', ['menunggu', 'dikirim', 'selesai', 'batal'])
                ->default('menunggu')
                ->change();

            $columnsToDrop = array_filter([
                Schema::hasColumn('transactions', 'payment_proof') ? 'payment_proof' : null,
                Schema::hasColumn('transactions', 'payment_status') ? 'payment_status' : null,
                Schema::hasColumn('transactions', 'delivery_address') ? 'delivery_address' : null,
                Schema::hasColumn('transactions', 'dest_latitude') ? 'dest_latitude' : null,
                Schema::hasColumn('transactions', 'dest_longitude') ? 'dest_longitude' : null,
            ]);

            if (!empty($columnsToDrop)) {
                $table->dropColumn($columnsToDrop);
            }
        });

        Schema::table('customers', function (Blueprint $table) {
            if (Schema::hasColumn('customers', 'user_id')) {
                $table->dropForeign(['user_id']);
                $table->dropColumn('user_id');
            }
        });

        DB::table('users')->where('role', 'pelanggan')->update(['role' => 'kurir']);

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'phone')) {
                $table->dropColumn('phone');
            }

            $table->enum('role', ['superadmin', 'pemilik', 'kurir'])
                ->default('kurir')
                ->change();
        });
    }
};
