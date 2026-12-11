<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CheckData extends Command
{
    protected $signature = 'osac:check-data';

    protected $description = 'Report duplicate product names and orphan product_id values (read only)';

    public function handle()
    {
        $products = DB::table('products')->orderBy('id')->get();

        $this->info('Products: ' . $products->count());

        $duplicates = $products->groupBy(function ($p) {
            return mb_strtolower(trim($p->name));
        })->filter(function ($group) {
            return $group->count() > 1;
        });

        $this->line('');
        $this->info('Duplicate product names: ' . $duplicates->count());
        foreach ($duplicates as $group) {
            foreach ($group as $p) {
                $this->line("  #{$p->id} \"{$p->name}\" | unit: {$p->unit} | stock: {$p->stock}");
            }
        }

        foreach (['receiving_items', 'sale_items'] as $table) {
            $orphans = DB::table($table)
                ->leftJoin('products', 'products.id', '=', $table . '.product_id')
                ->whereNull('products.id')
                ->select($table . '.*')
                ->get();

            $this->line('');
            $this->info("Orphan rows in {$table}: " . $orphans->count());
            foreach ($orphans as $row) {
                $this->line("  row #{$row->id} | product_id: {$row->product_id} | qty: {$row->quantity}");
            }
        }

        return 0;
    }
}