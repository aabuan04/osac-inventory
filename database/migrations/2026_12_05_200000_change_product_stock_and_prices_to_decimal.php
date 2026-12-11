<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class ChangeProductStockAndPricesToDecimal extends Migration
{
    private $columns = [
        'stock'            => 'DECIMAL(10,2)',
        'unit_price'       => 'DECIMAL(12,2)',
        'sales_unit_price' => 'DECIMAL(12,2)',
    ];

    public function up()
    {
        // Stop before touching anything if a value is not a plain number
        foreach (DB::table('products')->get() as $p) {
            foreach (array_keys($this->columns) as $column) {
                if (!is_numeric(trim((string) $p->$column))) {
                    throw new RuntimeException(
                        "Product #{$p->id} \"{$p->name}\" has an invalid {$column}: \"{$p->$column}\". Fix it in Edit Product, then migrate again."
                    );
                }
            }
        }

        if (DB::getDriverName() === 'mysql') {
            foreach ($this->columns as $column => $type) {
                DB::statement("ALTER TABLE products MODIFY {$column} {$type} NOT NULL DEFAULT 0");
            }
            return;
        }

        DB::transaction(function () {
            foreach ($this->columns as $column => $type) {
                DB::statement("ALTER TABLE products ADD COLUMN {$column}_new {$type} NOT NULL DEFAULT 0");
                DB::statement("UPDATE products SET {$column}_new = ROUND(CAST(TRIM({$column}) AS REAL), 2)");
                DB::statement("ALTER TABLE products DROP COLUMN {$column}");
                DB::statement("ALTER TABLE products RENAME COLUMN {$column}_new TO {$column}");
            }
        });
    }

    public function down()
    {
        // Not reversed on purpose: going back to integer would lose decimals
    }
}