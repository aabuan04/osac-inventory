<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCsmResponsesTable extends Migration
{
    public function up()
    {
        Schema::create('csm_responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('receiving_id')->nullable()->constrained('receivings')->nullOnDelete();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->json('interventions');
            $table->string('intervention_other')->nullable();
            $table->string('quantity')->nullable();
            $table->text('intervention_details')->nullable();
            $table->unsignedTinyInteger('cc1')->nullable();
            $table->unsignedTinyInteger('cc2')->nullable();
            $table->unsignedTinyInteger('cc3')->nullable();
            $table->unsignedTinyInteger('overall_rating')->nullable();
            for ($i = 1; $i <= 8; $i++) {
                $table->unsignedTinyInteger('sqd' . $i)->nullable();
            }
            $table->unsignedTinyInteger('tdd1')->nullable();
            $table->text('suggestions')->nullable();
            $table->timestamps();
            $table->index('created_at');
        });
    }

    public function down()
    {
        Schema::dropIfExists('csm_responses');
    }
}
