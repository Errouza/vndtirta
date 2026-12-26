<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('transactions') && !Schema::hasColumn('transactions', 'rejection_reason')) {
            Schema::table('transactions', function (Blueprint $table) {
                $table->text('rejection_reason')->nullable()->after('payment_status');
            });
        }

        if (Schema::hasTable('stock_productions')) {
            Schema::table('stock_productions', function (Blueprint $table) {
                if (!Schema::hasColumn('stock_productions', 'unit_cost')) {
                    $table->decimal('unit_cost', 15, 2)->nullable()->after('qty_produced');
                }
                if (!Schema::hasColumn('stock_productions', 'total_cost')) {
                    $table->decimal('total_cost', 15, 2)->nullable()->after('unit_cost');
                }
                if (!Schema::hasColumn('stock_productions', 'expense_id')) {
                    $table->foreignId('expense_id')->nullable()->after('total_cost')->constrained('expenses')->nullOnDelete();
                }
            });
        }

        if (!Schema::hasTable('notifications')) {
            Schema::create('notifications', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('type');
                $table->morphs('notifiable');
                $table->text('data');
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('notifications')) {
            Schema::dropIfExists('notifications');
        }

        if (Schema::hasTable('stock_productions')) {
            Schema::table('stock_productions', function (Blueprint $table) {
                if (Schema::hasColumn('stock_productions', 'expense_id')) {
                    $table->dropConstrainedForeignId('expense_id');
                }
                if (Schema::hasColumn('stock_productions', 'total_cost')) {
                    $table->dropColumn('total_cost');
                }
                if (Schema::hasColumn('stock_productions', 'unit_cost')) {
                    $table->dropColumn('unit_cost');
                }
            });
        }

        if (Schema::hasTable('transactions') && Schema::hasColumn('transactions', 'rejection_reason')) {
            Schema::table('transactions', function (Blueprint $table) {
                $table->dropColumn('rejection_reason');
            });
        }
    }
};
