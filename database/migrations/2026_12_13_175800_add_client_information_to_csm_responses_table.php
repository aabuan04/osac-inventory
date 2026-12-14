<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddClientInformationToCsmResponsesTable extends Migration
{
    public function up()
    {
        Schema::table('csm_responses', function (Blueprint $table) {
            $table->string('client_type')->nullable();
            $table->string('beneficiary_type')->nullable();
            $table->json('beneficiary_categories')->nullable();
            $table->string('beneficiary_other')->nullable();
            $table->string('registration_id')->nullable();
            $table->string('contact_number')->nullable();
            $table->string('registered_group_name')->nullable();
            $table->string('women_members_percentage')->nullable();
            $table->string('client_first_name')->nullable();
            $table->string('client_middle_name')->nullable();
            $table->string('client_last_name')->nullable();
            $table->string('name_extension')->nullable();
            $table->string('address_region')->nullable();
            $table->string('address_province')->nullable();
            $table->string('address_city_municipality')->nullable();
            $table->string('address_barangay')->nullable();
            $table->string('address_street_purok')->nullable();
            $table->string('sex', 1)->nullable();
            $table->date('birthdate')->nullable();
            $table->json('client_flags')->nullable();
        });
    }

    public function down()
    {
        Schema::table('csm_responses', function (Blueprint $table) {
            $table->dropColumn([
                'client_type',
                'beneficiary_type',
                'beneficiary_categories',
                'beneficiary_other',
                'registration_id',
                'contact_number',
                'registered_group_name',
                'women_members_percentage',
                'client_first_name',
                'client_middle_name',
                'client_last_name',
                'name_extension',
                'address_region',
                'address_province',
                'address_city_municipality',
                'address_barangay',
                'address_street_purok',
                'sex',
                'birthdate',
                'client_flags',
            ]);
        });
    }
}
