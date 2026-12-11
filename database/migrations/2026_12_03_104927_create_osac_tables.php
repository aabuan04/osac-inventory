<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateOsacTables extends Migration
{
    public function up()
    {
        // Mga nagsu-supply (Receiving Form)
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('address')->nullable();
            $table->string('contact_no')->nullable();
            $table->string('association')->nullable(); // Association/Cooperative
            $table->timestamps();
        });

        // Mga buyer na may credit (pipiliin sa Sales Form)
        Schema::create('buyers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('office_division')->nullable();
            $table->timestamps();
        });

        // Product Receiving Form
        Schema::create('receivings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained('suppliers');
            $table->date('received_date');
            $table->string('terms'); // consignment | cod
            $table->string('received_by')->nullable(); // AMAD staff
            $table->timestamps();
        });

        Schema::create('receiving_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('receiving_id')->constrained('receivings')->onDelete('cascade');
            $table->unsignedBigInteger('product_id');
            $table->decimal('quantity', 10, 2);
            $table->string('unit'); // liter, kilo, bottle
            $table->decimal('unit_price', 10, 2);
            $table->decimal('total', 12, 2);
            $table->timestamps();
        });

        // Sales Form (cash at credit)
        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->date('sale_date');
            $table->string('payment_mode'); // cash | credit
            $table->foreignId('buyer_id')->nullable()->constrained('buyers');
            $table->decimal('total', 12, 2)->default(0);
            $table->string('status')->default('paid'); // paid | unpaid
            $table->date('paid_date')->nullable(); // kailan pumasok ang pera
            $table->timestamps();
        });

        Schema::create('sale_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained('sales')->onDelete('cascade');
            $table->unsignedBigInteger('product_id');
            $table->decimal('quantity', 10, 2);
            $table->string('unit')->nullable();
            $table->decimal('unit_price', 10, 2);
            $table->decimal('total', 12, 2);
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('sale_items');
        Schema::dropIfExists('sales');
        Schema::dropIfExists('receiving_items');
        Schema::dropIfExists('receivings');
        Schema::dropIfExists('buyers');
        Schema::dropIfExists('suppliers');
    }
}