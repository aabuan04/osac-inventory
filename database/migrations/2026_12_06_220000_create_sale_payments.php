<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreateSalePayments extends Migration
{
    public function up()
    {
        $work = function () {
            Schema::create('sale_payments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('sale_id')->constrained('sales');
                $table->date('paid_date')->index();
                $table->decimal('amount', 12, 2);
                $table->string('method'); // cash | gcash | bank_transfer
                $table->string('reference_no')->nullable();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->timestamp('voided_at')->nullable();
                $table->unsignedBigInteger('voided_by')->nullable();
                $table->string('void_reason')->nullable();
                $table->timestamps();
            });

            $this->backfill();
        };

        // MySQL commits automatically on DDL, so a transaction only helps on SQLite
        if (DB::getDriverName() === 'sqlite') {
            DB::transaction($work);
        } else {
            $work();
        }
    }

    // Each credit sale already marked as paid becomes one full payment.
    // Unpaid sales stay unpaid. The sales themselves are not changed.
    public function backfill()
    {
        $sales = DB::table('sales')
            ->where('payment_mode', 'credit')
            ->where('status', 'paid')
            ->get();

        foreach ($sales as $sale) {
            if ($sale->total <= 0) {
                continue;
            }

            DB::table('sale_payments')->insert([
                'sale_id'    => $sale->id,
                'paid_date'  => substr($sale->paid_date ?: $sale->sale_date, 0, 10),
                'amount'     => round((float) $sale->total, 2),
                'method'     => $sale->paid_via ?: 'cash',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down()
    {
        // Not reversed on purpose, to protect the payment records
    }
}
