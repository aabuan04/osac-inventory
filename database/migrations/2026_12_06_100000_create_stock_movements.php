<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreateStockMovements extends Migration
{
    public function up()
    {
        $work = function () {
            Schema::create('stock_movements', function (Blueprint $table) {
                $table->id();
                $table->foreignId('product_id')->constrained('products');
                $table->string('type'); // opening | receiving | sale | void | adjustment
                $table->decimal('quantity', 10, 2); // + adds stock, - deducts
                $table->date('movement_date');
                $table->string('reason')->nullable();
                $table->string('reference_type')->nullable();
                $table->unsignedBigInteger('reference_id')->nullable();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->timestamps();
                $table->index(['product_id', 'movement_date']);
            });

            Schema::table('products', function (Blueprint $table) {
                $table->decimal('reorder_level', 10, 2)->default(5);
            });

            $this->backfill();
        };

        // MySQL commits automatically on DDL, so a transaction only helps on SQLite
        if (DB::getDriverName() === 'sqlite') {
            DB::transaction($work);
        } else {
            $work();
        }
    }

    // Copy existing receivings and sales into the ledger, then add an opening
    // movement so that the total of each product equals its current stock.
    private function backfill()
    {
        foreach (DB::table('products')->get() as $product) {
            $rows = [];

            $received = DB::table('receiving_items')
                ->join('receivings', 'receivings.id', '=', 'receiving_items.receiving_id')
                ->where('product_id', $product->id)
                ->select('receivings.id as ref', 'received_date as date', 'quantity', 'receivings.created_by as user_id')
                ->get();

            foreach ($received as $r) {
                $rows[] = $this->row($product->id, 'receiving', $r->quantity, $r->date, 'receiving', $r->ref, $r->user_id);
            }

            $sold = DB::table('sale_items')
                ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
                ->where('product_id', $product->id)
                ->where('sales.status', '!=', 'void')
                ->select('sales.id as ref', 'sale_date as date', 'quantity', 'sales.created_by as user_id')
                ->get();

            foreach ($sold as $s) {
                $rows[] = $this->row($product->id, 'sale', -$s->quantity, $s->date, 'sale', $s->ref, $s->user_id);
            }

            $opening = round((float) $product->stock - array_sum(array_column($rows, 'quantity')), 2);

            if ($opening != 0) {
                $dates = array_column($rows, 'movement_date');
                $date = $dates ? min($dates) : date('Y-m-d');
                array_unshift($rows, $this->row($product->id, 'opening', $opening, $date, null, null, null));
            }

            foreach ($rows as $row) {
                DB::table('stock_movements')->insert($row);
            }
        }
    }

    private function row($productId, $type, $quantity, $date, $refType, $refId, $userId)
    {
        return [
            'product_id'     => $productId,
            'type'           => $type,
            'quantity'       => round((float) $quantity, 2),
            'movement_date'  => substr($date, 0, 10),
            'reason'         => $type === 'opening' ? 'Opening balance' : null,
            'reference_type' => $refType,
            'reference_id'   => $refId,
            'user_id'        => $userId,
            'created_at'     => now(),
            'updated_at'     => now(),
        ];
    }

    public function down()
    {
        // Not reversed on purpose, to protect the stock history
    }
}
