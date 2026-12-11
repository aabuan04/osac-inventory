<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddPaperRef extends Migration
{
    public function up()
    {
        // Optional paper form number / page; existing rows stay blank
        foreach (['sales', 'receivings'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->string('paper_ref')->nullable()->index();
            });
        }
    }

    public function down()
    {
        // Not reversed on purpose, to keep the encoded references
    }
}
