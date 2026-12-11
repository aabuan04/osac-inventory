<?php

namespace App\Services;

use App\Models\ReceivingItem;
use App\Models\SaleItem;
use App\Models\StockMovement;

// Monthly Sales Report in the OSAC logbook format:
// Date | Enterprise Name | Product | Unit of Measurements | Volume | Price | Sales | Remarks
// One row per sale date + enterprise (supplier) + product + unit + price. Volume and Sales are summed.
class OsacSalesReportService
{
    const COLUMNS = ['Date', 'Enterprise Name', 'Product', 'Unit of Measurements', 'Volume', 'Price', 'Sales', 'Remarks'];

    public function build($month)
    {
        $start = $month . '-01';
        $end = date('Y-m-t', strtotime($start));

        // Enterprise = supplier of the latest active receiving of the product
        $latest = ReceivingItem::with('receiving.supplier')
            ->whereHas('receiving', function ($q) { $q->where('status', 'active'); })
            ->get()
            ->sortBy(function ($i) {
                return substr($i->receiving->received_date, 0, 10) . '-' . str_pad($i->receiving_id, 10, '0', STR_PAD_LEFT);
            })->keyBy('product_id');

        $items = SaleItem::with(['product', 'sale'])
            ->whereHas('sale', function ($q) use ($start, $end) {
                $q->where('status', '!=', 'void')->whereDate('sale_date', '>=', $start)->whereDate('sale_date', '<=', $end);
            })->get();

        $groups = [];

        foreach ($items as $i) {
            $date = substr($i->sale->sale_date, 0, 10);
            $last = $latest->get($i->product_id);
            $enterprise = $last && $last->receiving && $last->receiving->supplier ? $last->receiving->supplier->name : '(none)';
            $name = $i->product ? $i->product->name : '(deleted product)';
            $price = round((float) $i->unit_price, 2);
            $key = $date . '|' . strtolower($enterprise) . '|' . strtolower($name) . '|' . strtolower((string) $i->unit) . '|' . $price;

            if (!isset($groups[$key])) {
                $groups[$key] = ['date' => $date, 'enterprise' => $enterprise, 'product' => $name, 'unit' => $i->unit,
                    'volume' => 0, 'price' => $price, 'sales' => 0, 'remarks' => ''];
            }

            $groups[$key]['volume'] += (float) $i->quantity;
            $groups[$key]['sales'] += (float) $i->total;
        }

        // Pull outs of the month: shown with the reason in Remarks, no sales amount
        $pulls = StockMovement::with('product')->where('type', 'pullout')
            ->whereDate('movement_date', '>=', $start)->whereDate('movement_date', '<=', $end)->get();

        foreach ($pulls as $m) {
            $last = $latest->get($m->product_id);
            $groups['pullout|' . $m->id] = [
                'date' => substr($m->movement_date, 0, 10),
                'enterprise' => $last && $last->receiving && $last->receiving->supplier ? $last->receiving->supplier->name : '(none)',
                'product' => $m->product ? $m->product->name : '(deleted product)',
                'unit' => $m->product ? $m->product->unit : '',
                'volume' => abs((float) $m->quantity), 'price' => null, 'sales' => 0,
                'remarks' => 'Pull out' . ($m->reason ? ' - ' . $m->reason : ''),
            ];
        }

        $rows = array_values($groups);

        usort($rows, function ($a, $b) {
            return [$a['date'], strtolower($a['enterprise']), strtolower($a['product'])] <=> [$b['date'], strtolower($b['enterprise']), strtolower($b['product'])];
        });

        foreach ($rows as &$r) {
            $r['volume'] = round($r['volume'], 2);
            $r['sales'] = round($r['sales'], 2);
        }
        unset($r);

        return [
            'start' => $start, 'end' => $end, 'rows' => $rows,
            'total_sales' => round(array_sum(array_column($rows, 'sales')), 2),
        ];
    }
}
