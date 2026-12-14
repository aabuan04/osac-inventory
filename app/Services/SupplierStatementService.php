<?php

namespace App\Services;

// Supplier Statement: one row per product of one supplier, cumulative up to today.
// Product | Unit | Quantity (beginning inventory + received) | Unit price | Sales (PHP) | Sales (unit) | Ending quantity
// It adds up the rows of the Inventory Control Sheet, so both reports always agree.
class SupplierStatementService
{
    public function build($supplierId, ControlSheetService $sheet, PayableService $payables)
    {
        $base = $sheet->build($supplierId, $payables);

        $groups = [];
        foreach ($base['rows'] as $x) {
            $key = strtolower($x['commodity']) . '|' . strtolower($x['unit']);

            if (!isset($groups[$key])) {
                $groups[$key] = ['product' => $x['commodity'], 'unit' => $x['unit'], 'quantity' => 0, 'price' => 0, 'sales' => 0, 'sold' => 0, 'ending' => 0, 'date' => ''];
            }

            $g = &$groups[$key];
            $g['quantity'] += $x['delivered'];
            $g['sales'] += $x['sales'];
            $g['sold'] += $x['sold'];
            $g['ending'] += $x['left'];

            // The price of the latest delivery is shown
            if ($x['date'] >= $g['date']) {
                $g['date'] = $x['date'];
                $g['price'] = $x['price'];
            }
            unset($g);
        }

        $rows = array_values($groups);
        foreach ($rows as &$r) {
            foreach (['quantity', 'sales', 'sold', 'ending'] as $k) {
                $r[$k] = round($r[$k], 2);
            }
        }
        unset($r);

        usort($rows, function ($a, $b) { return strcmp(strtolower($a['product']), strtolower($b['product'])); });

        return [
            'supplier' => $base['supplier'], 'rows' => $rows, 'date' => date('Y-m-d'),
            'total_sales' => round(array_sum(array_column($rows, 'sales')), 2),
        ];
    }
}
