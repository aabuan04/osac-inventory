<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ReceivingItem;
use App\Models\StockMovement;

// Inventory per week for one month: Beginning and Ending stock of each product, plus month totals.
// Weeks are fixed blocks: 1-7, 8-14, 15-21, 22-28 and 29-end of month.
class WeeklyInventoryService
{
    public function build($month)
    {
        $start = $month . '-01';
        $lastDay = (int) date('t', strtotime($start));
        $end = date('Y-m-t', strtotime($start));

        $weeks = [];
        for ($d = 1; $d <= $lastDay; $d += 7) {
            $to = min($d + 6, $lastDay);
            $weeks[] = [
                'from' => $month . '-' . str_pad($d, 2, '0', STR_PAD_LEFT),
                'to' => $month . '-' . str_pad($to, 2, '0', STR_PAD_LEFT),
                'label' => 'Week ' . (count($weeks) + 1),
                'range' => date('M j', strtotime($month . '-' . $d)) . '-' . $to,
            ];
        }

        $latest = ReceivingItem::with('receiving.supplier')
            ->whereHas('receiving', function ($q) { $q->where('status', 'active'); })
            ->get()
            ->sortBy(function ($i) {
                return substr($i->receiving->received_date, 0, 10) . '-' . str_pad($i->receiving_id, 10, '0', STR_PAD_LEFT);
            })->keyBy('product_id');

        $ledger = StockMovement::whereDate('movement_date', '<=', $end)->get()->groupBy('product_id');

        $rows = [];

        foreach (Product::withTrashed()->orderBy('name')->get() as $p) {
            $moves = $ledger->get($p->id, collect());

            // Stock on hand at the end of a given date
            $at = function ($date) use ($moves) {
                $sum = 0;
                foreach ($moves as $m) {
                    if (substr($m->movement_date, 0, 10) <= $date) {
                        $sum += (float) $m->quantity;
                    }
                }
                return round($sum, 2);
            };

            $received = $sold = $pulled = 0;
            foreach ($moves as $m) {
                $d = substr($m->movement_date, 0, 10);
                if ($d < $start) {
                    continue;
                }
                $q = (float) $m->quantity;
                if ($m->type === 'receiving') {
                    $received += $q;
                } elseif ($m->type === 'sale' || $m->type === 'void') {
                    $sold -= $q;
                } elseif ($m->type === 'pullout') {
                    $pulled -= $q;
                }
            }

            $cells = [];
            foreach ($weeks as $w) {
                $cells[] = ['beginning' => $at(date('Y-m-d', strtotime($w['from'] . ' -1 day'))), 'ending' => $at($w['to'])];
            }

            $any = $received || $sold || $pulled;
            foreach ($cells as $c) {
                $any = $any || $c['beginning'] || $c['ending'];
            }

            if (!$any) {
                continue;
            }

            $last = $latest->get($p->id);
            $rows[] = [
                'enterprise' => $last && $last->receiving && $last->receiving->supplier ? $last->receiving->supplier->name : '(none)',
                'product' => $p->name, 'unit' => $p->unit, 'price' => (float) $p->sales_unit_price,
                'weeks' => $cells,
                'received' => round($received, 2), 'sold' => round($sold, 2), 'pulled' => round($pulled, 2),
            ];
        }

        usort($rows, function ($a, $b) {
            return [strtolower($a['enterprise']), strtolower($a['product'])] <=> [strtolower($b['enterprise']), strtolower($b['product'])];
        });

        return ['start' => $start, 'end' => $end, 'weeks' => $weeks, 'rows' => $rows];
    }
}
