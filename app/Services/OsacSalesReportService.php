<?php

namespace App\Services;

use App\Models\SaleItem;
use App\Models\StockMovement;

class OsacSalesReportService
{
    const COLUMNS = [
        'Date',
        'Enterprise Name',
        'Product',
        'Unit of Measurements',
        'Volume',
        'Price',
        'Sales',
        'Remarks',
    ];

    /**
     * Get the enterprise or association name
     * from the product's verified supplier.
     */
    private function enterpriseName($product)
    {
        if (!$product || !$product->supplier) {
            return 'Not identified';
        }

        $association = trim(
            (string) $product->supplier->association
        );

        return $association !== ''
            ? $association
            : 'Not identified';
    }

    public function build($month)
    {
        $start = $month . '-01';

        $end = date('Y-m-t', strtotime($start));

        // Get active monthly sales.

        $items = SaleItem::with([
            'product.supplier',
            'sale',
        ])
            ->whereHas('sale', function ($q) use ($start, $end) {

                $q->where('status', '!=', 'void')
                    ->whereDate('sale_date', '>=', $start)
                    ->whereDate('sale_date', '<=', $end);

            })
            ->get();

        $groups = [];

        foreach ($items as $i) {

            $date = substr(
                $i->sale->sale_date,
                0,
                10
            );

            $enterprise = $this->enterpriseName(
                $i->product
            );

            $name = $i->product
                ? $i->product->name
                : '(deleted product)';

            $price = round(
                (float) $i->unit_price,
                2
            );

            $key = $date
                . '|' . strtolower($enterprise)
                . '|' . $i->product_id
                . '|' . strtolower((string) $i->unit)
                . '|' . $price;

            if (!isset($groups[$key])) {

                $groups[$key] = [
                    'date' => $date,
                    'enterprise' => $enterprise,
                    'product' => $name,
                    'unit' => $i->unit,
                    'volume' => 0,
                    'price' => $price,
                    'sales' => 0,
                    'remarks' => '',
                ];

            }

            $groups[$key]['volume'] +=
                (float) $i->quantity;

            $groups[$key]['sales'] +=
                (float) $i->total;

        }

        // Include pull outs without counting them as sales.

        $pulls = StockMovement::with([
            'product.supplier',
        ])
            ->where('type', 'pullout')
            ->whereDate('movement_date', '>=', $start)
            ->whereDate('movement_date', '<=', $end)
            ->get();

        foreach ($pulls as $m) {

            $groups['pullout|' . $m->id] = [

                'date' => substr(
                    $m->movement_date,
                    0,
                    10
                ),

                'enterprise' => $this->enterpriseName(
                    $m->product
                ),

                'product' => $m->product
                    ? $m->product->name
                    : '(deleted product)',

                'unit' => $m->product
                    ? $m->product->unit
                    : '',

                'volume' => abs(
                    (float) $m->quantity
                ),

                'price' => null,

                'sales' => 0,

                'remarks' => 'Pull out'
                    . ($m->reason
                        ? ' - ' . $m->reason
                        : ''),

            ];

        }

        // Sort report rows.

        $rows = array_values($groups);

        usort($rows, function ($a, $b) {

            return [

                $a['date'],
                strtolower($a['enterprise']),
                strtolower($a['product']),

            ] <=> [

                $b['date'],
                strtolower($b['enterprise']),
                strtolower($b['product']),

            ];

        });

        // Final report totals.

        foreach ($rows as &$r) {

            $r['volume'] = round(
                $r['volume'],
                2
            );

            $r['sales'] = round(
                $r['sales'],
                2
            );

        }

        unset($r);

        return [

            'start' => $start,

            'end' => $end,

            'rows' => $rows,

            'total_sales' => round(
                array_sum(
                    array_column($rows, 'sales')
                ),
                2
            ),

        ];
    }
}