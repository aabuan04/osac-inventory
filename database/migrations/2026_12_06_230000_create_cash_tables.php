<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreateCashTables extends Migration
{
    public function up()
    {
        $work = function () {
            Schema::create('supplier_payments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('supplier_id')->constrained('suppliers');
                $table->date('date')->index();
                $table->decimal('amount', 12, 2);
                $table->string('method'); // cash | gcash | bank_transfer
                $table->string('reference_no')->nullable();
                $table->string('notes')->nullable();
                $this->common($table);
            });

            Schema::create('expenses', function (Blueprint $table) {
                $table->id();
                $table->date('date')->index();
                $table->string('category');
                $table->string('description');
                $table->decimal('amount', 12, 2);
                $table->string('method');
                $this->common($table);
            });

            Schema::create('cash_advances', function (Blueprint $table) {
                $table->id();
                $table->date('date')->index();
                $table->string('name');
                $table->decimal('amount', 12, 2);
                $table->string('purpose')->nullable();
                $this->common($table);
            });

            Schema::create('cash_advance_repayments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('cash_advance_id')->constrained('cash_advances');
                $table->date('date')->index();
                $table->decimal('amount', 12, 2);
                $table->string('method');
                $this->common($table);
            });

            Schema::create('cash_openings', function (Blueprint $table) {
                $table->id();
                $table->date('date');
                $table->decimal('amount', 12, 2);
                $table->unsignedBigInteger('user_id')->nullable();
                $table->timestamps();
            });
        };

        // MySQL commits automatically on DDL, so a transaction only helps on SQLite
        if (DB::getDriverName() === 'sqlite') {
            DB::transaction($work);
        } else {
            $work();
        }
    }

    private function common(Blueprint $table)
    {
        $table->unsignedBigInteger('user_id')->nullable();
        $table->timestamp('voided_at')->nullable();
        $table->unsignedBigInteger('voided_by')->nullable();
        $table->string('void_reason')->nullable();
        $table->timestamps();
    }

    public function down()
    {
        // Not reversed on purpose, to protect the money records
    }
}
