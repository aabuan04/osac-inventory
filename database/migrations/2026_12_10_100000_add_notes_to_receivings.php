<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddNotesToReceivings extends Migration
{
    public function up()
    {
        // Optional free note written on the paper form (for example "Rejected 2 kgs"); existing rows stay blank
        Schema::table('receivings', function (Blueprint $table) {
            $table->string('notes', 500)->nullable();
        });
    }

    public function down()
    {
        // Not reversed on purpose, to keep the encoded notes
    }
}
