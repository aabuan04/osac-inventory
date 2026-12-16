<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddDataProtection extends Migration
{
    public function up()
    {
        $this->checkData();

        $work = function () {
            foreach (['products', 'suppliers', 'buyers'] as $name) {
                Schema::table($name, function (Blueprint $table) {
                    $table->softDeletes();
                });
            }

            Schema::table('sales', function (Blueprint $table) {
                $table->index('sale_date');
                $table->index('paid_date');
                $table->index('status');
            });

            // Unique product name among products that are not deleted
            // Only SQLite supports a partial/functional index like this. On MySQL the
            // duplicate-name check stays in the application (ProductController).
            if (DB::getDriverName() === 'sqlite') {
                DB::statement('CREATE UNIQUE INDEX products_name_active_unique ON products (lower(trim(name))) WHERE deleted_at IS NULL');
            }

            // SQLite cannot add a foreign key to an existing table, so each table is rebuilt
            $this->rebuild('receiving_items', 'receiving_id', 'receivings', false);
            $this->rebuild('sale_items', 'sale_id', 'sales', true);
        };

        // MySQL commits automatically on DDL, so a transaction only makes sense on SQLite
        if (DB::getDriverName() === 'sqlite') {
            DB::transaction($work);
        } else {
            $work();
        }
    }

    private function checkData()
    {
        $duplicate = DB::table('products')
            ->selectRaw('lower(trim(name)) as n')
            ->groupBy(DB::raw('lower(trim(name))'))
            ->havingRaw('count(*) > 1')
            ->first();

        if ($duplicate) {
            throw new RuntimeException('Duplicate product names found. Run: php artisan osac:check-data');
        }

        foreach (['receiving_items', 'sale_items'] as $items) {
            $orphan = DB::table($items)
                ->whereNotIn('product_id', DB::table('products')->select('id'))
                ->exists();

            if ($orphan) {
                throw new RuntimeException("Orphan rows found in {$items}. Run: php artisan osac:check-data");
            }
        }
    }

    private function rebuild($name, $parentColumn, $parentTable, $unitIsNullable)
    {
        $before = DB::table($name)->count();

        Schema::create($name . '_new', function (Blueprint $table) use ($parentColumn, $parentTable, $unitIsNullable) {
            $table->id();
            $table->foreignId($parentColumn)->constrained($parentTable)->onDelete('cascade');
            $table->foreignId('product_id')->constrained('products');
            $table->decimal('quantity', 10, 2);
            $table->string('unit')->nullable($unitIsNullable);
            $table->decimal('unit_price', 10, 2);
            $table->decimal('total', 12, 2);
            $table->timestamps();
        });

        $columns = "id, {$parentColumn}, product_id, quantity, unit, unit_price, total, created_at, updated_at";
        DB::statement("INSERT INTO {$name}_new ({$columns}) SELECT {$columns} FROM {$name}");

        if (DB::table($name . '_new')->count() !== $before) {
            throw new RuntimeException("Row count mismatch while rebuilding {$name}");
        }

        Schema::drop($name);
        Schema::rename($name . '_new', $name);
    }

    public function down()
    {
        // Not reversed on purpose, to protect existing data
    }
}
