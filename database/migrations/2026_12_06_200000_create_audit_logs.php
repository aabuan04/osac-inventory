<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateAuditLogs extends Migration
{
    public function up()
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('action'); // edit | void | delete | adjust | paid | price_override
            $table->string('model');
            $table->unsignedBigInteger('model_id');
            $table->text('old_values')->nullable();
            $table->text('new_values')->nullable();
            $table->string('reason')->nullable();
            $table->timestamps();
            $table->index(['model', 'model_id']);
        });

        // Existing receivings stay active
        Schema::table('receivings', function (Blueprint $table) {
            $table->string('status')->default('active');
            $table->string('void_reason')->nullable();
            $table->timestamp('voided_at')->nullable();
            $table->unsignedBigInteger('voided_by')->nullable();
        });
    }

    public function down()
    {
        // Not reversed on purpose, to protect the activity history
    }
}
