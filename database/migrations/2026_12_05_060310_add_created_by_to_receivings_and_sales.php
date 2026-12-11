<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddCreatedByToReceivingsAndSales extends Migration
{
    public function up()
    {
        Schema::table('receivings', function (Blueprint $table) {
            $table->unsignedBigInteger('created_by')->nullable();
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('voided_by')->nullable();
        });
    }

    public function down()
    {
        Schema::table('receivings', function (Blueprint $table) {
            $table->dropColumn('created_by');
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->dropColumn('created_by');
            $table->dropColumn('voided_by');
        });
    }
}