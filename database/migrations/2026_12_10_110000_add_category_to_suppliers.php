<?php

use Illuminate\Database\Migrations\Migration;

// The supplier category was dropped before it was used. This migration is kept empty on purpose,
// so computers that already ran the first version and computers that did not end up the same.
class AddCategoryToSuppliers extends Migration
{
    public function up()
    {
    }

    public function down()
    {
    }
}
