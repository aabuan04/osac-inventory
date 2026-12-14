<?php

namespace App\Services;

use App\Models\Product;

// DRY RUN ONLY. Reads an Excel file and describes what an import would do.
// It never writes to the database (it only reads the existing products to compare names).
class ImportDryRun
{
    private $synonyms = [
        'date'     => ['date', 'petsa', 'date received'],
        'buyer'    => ['buyer', 'customer', 'name of buyer', 'name'],
        'office'   => ['office', 'division', 'office/division'],
        'item'     => ['item', 'product', 'particulars', 'description', 'product name / description'],
        'qty'      => ['qty', 'quantity', 'quantity / volume'],
        'price'    => ['unit price', 'price', 'selling price', 'unit price (php)'],
        'cost'     => ['cost price', 'cost', 'unit cost'],
        'total'    => ['total', 'amount', 'total amount (php)'],
        'mode'     => ['mode', 'mode of payment', 'payment'],
        'unit'     => ['unit', 'uom', 'unit of measure', 'unit of measurement'],
        'stock'    => ['stock', 'opening', 'beginning', 'stock (opening)', 'inventory'],
        'supplier' => ['supplier', 'supplier name'],
        'terms'    => ['terms', 'transaction type'],
        'balance'  => ['balance', 'utang', 'credit balance'],
        'sales_qty' => ['sales (unit)'],
        'sales_amount' => ['sales (peso)'],
        'stock_left' => ['quantity left (unit)'],
    ];

    public function run($path)
    {
        $book = XlsxReader::read($path);
        $r = [
            'file' => basename($path), 'sheets' => [], 'products' => [], 'similar' => [], 'sales' => [], 'receiving' => [],
            'credit' => [], 'cash' => [], 'problems' => [], 'buyers_co' => [], 'unknown_items' => [],
        ];

        $productNames = [];

        foreach ($book as $name => $rows) {
            $type = $this->detectType($name, $rows);
            [$hdr, $map] = $this->findHeader($rows, $type);
            $r['sheets'][] = ['name' => $name, 'type' => $type ?: 'not recognised', 'header_row' => $hdr, 'map' => $map, 'rows' => count($rows)];
            if (! $type || ! $hdr) {
                if ($type === 'cash') {
                    $this->cash($name, $rows, $r);
                } elseif (! $type) {
                    $r['problems'][] = ["Sheet \"$name\"", 'I could not tell what this sheet is for, so I skipped it.'];
                }
                continue;
            }
            $method = $type;
            $this->$method($name, $rows, $hdr, $map, $r, $productNames);
        }

        $this->similarProducts($productNames, $r);
        $this->unknownItems($productNames, $r);

        return $r;
    }

    private function detectType($name, $rows)
    {
        $n = strtolower($name);
        foreach (['products' => ['product', 'inventory', 'stock'], 'sales' => ['sale'], 'receiving' => ['receiv'], 'credit' => ['credit', 'utang', 'ledger'], 'cash' => ['cash']] as $type => $words) {
            foreach ($words as $w) {
                if (strpos($n, $w) !== false) {
                    return $type;
                }
            }
        }
        foreach (array_slice($rows, 0, 6, true) as $row) {
            $h = array_map(function ($v) { return strtolower(trim((string) $v)); }, $row);
            $map = $this->headerMap($row);
            if (isset($map['supplier'], $map['date'], $map['item'])) return 'receiving';
            if (in_array('supplier', $h)) return 'receiving';
            if (array_intersect($h, ['buyer', 'customer']) && array_intersect($h, ['date'])) return 'sales';
            if (array_intersect($h, ['buyer', 'customer']) && array_intersect($h, ['balance'])) return 'credit';
            if (array_intersect($h, ['product']) && count(array_intersect($h, ['unit', 'stock', 'stock (opening)'])) ) return 'products';
        }

        return null;
    }

    private function findHeader($rows, $type)
    {
        if (! $type || $type === 'cash') {
            return [null, []];
        }
        foreach (array_slice($rows, 0, 10, true) as $rn => $row) {
            $map = $this->headerMap($row);
            $need = ['products' => ['item'], 'sales' => ['date', 'item'], 'receiving' => ['date', 'item'], 'credit' => ['buyer', 'balance']][$type];
            if (count(array_intersect($need, array_keys($map))) === count($need)) {
                if ($type === 'products' && isset($map['stock']) === false) {
                    continue;
                }

                return [$rn, $map];
            }
        }

        return [null, []];
    }

    private function headerMap($row)
    {
        $map = [];
        foreach ($row as $ci => $v) {
            $h = strtolower(trim((string) $v));
            foreach ($this->synonyms as $field => $list) {
                if (in_array($h, $list, true) && ! isset($map[$field])) {
                    $map[$field] = $ci;
                    break;
                }
            }
        }

        return $map;
    }

    private function cell($row, $map, $f)
    {
        return isset($map[$f], $row[$map[$f]]) ? $row[$map[$f]] : null;
    }

    private function num($v)
    {
        if (is_int($v) || is_float($v)) {
            return (float) $v;
        }
        $s = str_replace([',', 'Php', 'PHP', '₱', ' '], '', (string) $v);

        return is_numeric($s) ? (float) $s : null;
    }

    private function date($v)
    {
        if ($v === null) {
            return null;
        }
        if (is_numeric($v)) {
            return ($v > 30000 && $v < 80000) ? date('Y-m-d', (int) (($v - 25569) * 86400)) : null;
        }
        $s = trim((string) $v);
        if (preg_match('#^(\d{1,2})/(\d{1,2})/(\d{4})$#', $s, $m)) {
            return checkdate((int) $m[1], (int) $m[2], (int) $m[3]) ? sprintf('%04d-%02d-%02d', $m[3], $m[1], $m[2]) : null;
        }
        $t = strtotime($s);

        return $t ? date('Y-m-d', $t) : null;
    }

    // "Juan c/o Planning" => ['Juan', 'Planning']
    private function buyer($v)
    {
        $s = trim((string) $v);
        if (preg_match('#^(.*?)\s+c/o\s+(.+)$#i', $s, $m)) {
            return [trim($m[1]), trim($m[2]), true];
        }

        return [$s, null, false];
    }

    public static function norm($s)
    {
        $s = mb_strtolower((string) $s);
        $s = preg_replace('/\(([^)]*)\)/', ' $1 ', $s);
        $s = str_replace(['liters', 'liter', 'litre', 'lit.', 'lit'], 'l', $s);
        $s = preg_replace('/(\d)\s*(ml|l|kg|g)\b/', '$1$2', $s);
        $s = preg_replace('/[^a-z0-9 ]+/', ' ', $s);

        return trim(preg_replace('/\s+/', ' ', $s));
    }

    private function products($name, $rows, $hdr, $map, &$r, &$productNames)
    {
        $existing = Product::pluck('name')->map(function ($n) { return self::norm($n); })->all();
        foreach ($rows as $rn => $row) {
            if ($rn <= $hdr) continue;
            $label = trim((string) $this->cell($row, $map, 'item'));
            if ($label === '') {
                $r['problems'][] = ["$name row $rn", 'Row has values but no product name.'];
                continue;
            }
            $stockRaw = $this->cell($row, $map, 'stock');
            $stock = $stockRaw === null ? 0.0 : $this->num($stockRaw);
            if ($stock === null) {
                $r['problems'][] = ["$name row $rn", "Opening stock \"$stockRaw\" is not a number (product: $label). Will need a decision."];
                $stock = 0.0;
            }
            if ($stock < 0) {
                $r['problems'][] = ["$name row $rn", "Opening stock is negative ($stock) for $label."];
            }
            $price = $this->num($this->cell($row, $map, 'price'));
            $cost = $this->num($this->cell($row, $map, 'cost'));
            if ($cost === null && $price !== null) {
                $r['problems'][] = ["$name row $rn", "No cost price for $label (the system's Unit Price is the cost)."];
            }
            $productNames[$label] = true;
            $r['products'][] = ['label' => $label, 'unit' => $this->cell($row, $map, 'unit'), 'cost' => $cost, 'price' => $price, 'stock' => $stock,
                'exists' => in_array(self::norm($label), $existing)];
        }
    }

    private function sales($name, $rows, $hdr, $map, &$r, &$productNames)
    {
        foreach ($rows as $rn => $row) {
            if ($rn <= $hdr) continue;
            $date = $this->date($this->cell($row, $map, 'date'));
            $item = trim((string) $this->cell($row, $map, 'item'));
            $qtyRaw = $this->cell($row, $map, 'qty');
            $qty = $this->num($qtyRaw);
            $bad = [];
            if (! $date) $bad[] = 'date "' . $this->cell($row, $map, 'date') . '" cannot be read';
            if ($item === '') $bad[] = 'no item';
            if ($qty === null || $qty <= 0) $bad[] = 'quantity "' . $qtyRaw . '" is not a number';
            [$buyer, $office, $co] = $this->buyer($this->cell($row, $map, 'buyer'));
            if ($buyer === '') {
                $bad[] = 'no buyer name';
            }
            if ($co) {
                $r['buyers_co'][$buyer . ' (' . $office . ')'] = true;
            }
            $mode = strtolower(trim((string) $this->cell($row, $map, 'mode')));
            $modes = ['cash' => 'cash', 'credit' => 'credit', 'gcash' => 'gcash', 'bank transfer' => 'bank_transfer', 'bank' => 'bank_transfer'];
            if (! isset($modes[$mode])) {
                $bad[] = 'payment mode "' . $mode . '" is not one the system has (Cash, Credit, GCash, Bank Transfer)';
            }
            if ($bad) {
                $r['problems'][] = ["$name row $rn", implode('; ', $bad)];
                $r['sales']['bad'] = ($r['sales']['bad'] ?? 0) + 1;
                continue;
            }
            $office = $office ?: $this->cell($row, $map, 'office');
            $total = $this->num($this->cell($row, $map, 'total'));
            $price = $this->num($this->cell($row, $map, 'price'));
            if ($total !== null && $price !== null && abs($qty * $price - $total) > 0.01) {
                $r['problems'][] = ["$name row $rn", "Qty x price (" . round($qty * $price, 2) . ") does not match Total ($total)."];
            }
            $r['sales']['ok'] = ($r['sales']['ok'] ?? 0) + 1;
            $r['sales']['amount'] = ($r['sales']['amount'] ?? 0) + ($total ?? $qty * ($price ?? 0));
            $r['sales']['buyers'][$buyer . ($office ? ' (' . $office . ')' : '')] = true;
            $r['sales']['items'][$item] = true;
            $r['sales']['from'] = min($r['sales']['from'] ?? $date, $date);
            $r['sales']['to'] = max($r['sales']['to'] ?? $date, $date);
        }
    }

    private function receiving($name, $rows, $hdr, $map, &$r, &$productNames)
    {
        $currentDate = null;
        $currentSupplier = null;
        foreach ($rows as $rn => $row) {
            if ($rn <= $hdr) continue;
            $dateRaw = $this->cell($row, $map, 'date');
            $supplierRaw = $this->cell($row, $map, 'supplier');
            if ($dateRaw !== null && trim((string) $dateRaw) !== '') $currentDate = $dateRaw;
            if ($supplierRaw !== null && trim((string) $supplierRaw) !== '') $currentSupplier = $supplierRaw;

            $item = trim((string) $this->cell($row, $map, 'item'));
            $qty = $this->num($this->cell($row, $map, 'qty'));
            $qtyRaw = $this->cell($row, $map, 'qty');
            if ($item === '' && ($qtyRaw === null || trim((string) $qtyRaw) === '')) continue;

            $date = $this->date($dateRaw ?: $currentDate);
            $supplier = trim((string) ($supplierRaw ?: $currentSupplier));
            $bad = [];
            if (! $date) $bad[] = 'date "' . ($dateRaw ?: $currentDate) . '" cannot be read';
            if ($item === '') $bad[] = 'no item';
            if ($qty === null || $qty <= 0) $bad[] = 'quantity is not a number';
            if ($supplier === '') $bad[] = 'no supplier';
            if ($bad) {
                $r['problems'][] = ["$name row $rn", implode('; ', $bad)];
                $r['receiving']['bad'] = ($r['receiving']['bad'] ?? 0) + 1;
                continue;
            }

            $r['receiving']['ok'] = ($r['receiving']['ok'] ?? 0) + 1;
            $r['receiving']['suppliers'][$supplier] = true;
            $r['receiving']['items'][$item] = true;
            if ($this->cell($row, $map, 'sales_qty') !== null || $this->cell($row, $map, 'sales_amount') !== null) {
                $r['receiving']['sales_summary_rows'] = ($r['receiving']['sales_summary_rows'] ?? 0) + 1;
            }
            if ($this->cell($row, $map, 'stock_left') !== null) {
                $r['receiving']['stock_left_rows'] = ($r['receiving']['stock_left_rows'] ?? 0) + 1;
            }

            $price = $this->num($this->cell($row, $map, 'price'));
            $total = $this->num($this->cell($row, $map, 'total'));
            if ($price !== null && $total !== null && abs($qty * $price - $total) > 0.01) {
                $r['problems'][] = ["$name row $rn", 'Quantity x unit price (' . round($qty * $price, 2) . ') does not match Total Amount (' . $total . ').'];
            }
        }
    }

    private function credit($name, $rows, $hdr, $map, &$r, &$productNames)
    {
        foreach ($rows as $rn => $row) {
            if ($rn <= $hdr) continue;
            [$buyer, $office, $co] = $this->buyer($this->cell($row, $map, 'buyer'));
            $raw = $this->cell($row, $map, 'balance');
            $bal = $this->num($raw);
            if ($co) {
                $r['buyers_co'][$buyer . ' (' . $office . ')'] = true;
            }
            if ($buyer === '' || $bal === null) {
                $r['problems'][] = ["$name row $rn", "Opening credit \"$raw\" for \"$buyer\" is not a number."];
                continue;
            }
            if ($bal < 0) {
                $r['problems'][] = ["$name row $rn", "Negative opening credit ($bal) for $buyer (an overpayment?)."];
                continue;
            }
            $r['credit'][] = ['buyer' => $buyer, 'office' => $office, 'balance' => $bal];
        }
    }

    private function cash($name, $rows, &$r)
    {
        foreach ($rows as $rn => $row) {
            $label = strtolower(trim((string) ($row[0] ?? '')));
            if ($label === '' || $label === 'particulars') continue;
            $amount = $this->num($row[1] ?? null);
            if (strpos($label, 'begin') !== false || strpos($label, 'opening') !== false) {
                if ($amount === null) {
                    $r['problems'][] = ["$name row $rn", 'Opening cash is not a number.'];
                } else {
                    $r['cash']['opening'] = $amount;
                }
            } elseif ($amount === null) {
                $r['problems'][] = ["$name row $rn", "\"" . ($row[0] ?? '') . "\" has no readable amount (\"" . ($row[1] ?? '') . "\"). Skipped."];
            }
        }
    }

    // Labels that look like the same product, e.g. "sukarap" / "sukarap, 1 lit" / "Sukarap (1 L)"
    private function similarProducts($names, &$r)
    {
        $labels = array_keys($names);
        $seen = [];
        foreach ($labels as $i => $a) {
            foreach ($labels as $j => $b) {
                if ($j <= $i) continue;
                $na = self::norm($a); $nb = self::norm($b);
                if ($na === '' || $nb === '') continue;
                $same = $na === $nb || strpos($na, $nb) === 0 || strpos($nb, $na) === 0 || levenshtein($na, $nb) <= 2;
                if ($same) {
                    $key = min($i, $j);
                    $seen[$key][$a] = true;
                    $seen[$key][$b] = true;
                }
            }
        }
        foreach ($seen as $group) {
            $r['similar'][] = array_keys($group);
        }
    }

    private function unknownItems($names, &$r)
    {
        $known = array_map([self::class, 'norm'], array_keys($names));
        foreach (array_merge(array_keys($r['sales']['items'] ?? []), array_keys($r['receiving']['items'] ?? [])) as $item) {
            if (! in_array(self::norm($item), $known)) {
                $r['unknown_items'][$item] = true;
            }
        }
    }

    public function text(array $r)
    {
        $L = [];
        $L[] = 'DRY RUN REPORT  (nothing was saved to the system)';
        $L[] = 'File: ' . $r['file'];
        $L[] = str_repeat('=', 60);
        $L[] = '';
        $L[] = '1. SHEETS AND HOW I READ THEM  (please check)';
        foreach ($r['sheets'] as $s) {
            $cols = $s['map'] ? implode(', ', array_map(function ($f, $c) { return "$f=col " . ($c + 1); }, array_keys($s['map']), $s['map'])) : '-';
            $L[] = "  - {$s['name']}: {$s['type']}, header row " . ($s['header_row'] ?: '-') . ", {$s['rows']} rows. Columns: $cols";
        }
        $L[] = '';
        $L[] = '2. PRODUCTS AND OPENING STOCK';
        $new = count(array_filter($r['products'], function ($p) { return ! $p['exists']; }));
        $L[] = '  ' . count($r['products']) . ' product lines read; ' . $new . ' would be new, ' . (count($r['products']) - $new) . ' already in the system.';
        $L[] = '  Total opening stock quantity: ' . round(array_sum(array_column($r['products'], 'stock')), 2);
        $value = 0;
        foreach ($r['products'] as $p) $value += max(0, $p['stock']) * ($p['cost'] ?? 0);
        $L[] = '  Opening stock value (stock x cost): Php ' . number_format($value, 2);
        $L[] = '';
        $L[] = '3. PRODUCT NAMES THAT LOOK LIKE THE SAME PRODUCT  (you decide which to merge)';
        if (! $r['similar']) $L[] = '  None found.';
        foreach ($r['similar'] as $g) $L[] = '  - ' . implode('  |  ', $g);
        $L[] = '';
        $L[] = '4. SALES';
        $s = $r['sales'];
        $L[] = '  Readable: ' . ($s['ok'] ?? 0) . '   Not readable: ' . ($s['bad'] ?? 0);
        if (! empty($s['ok'])) {
            $L[] = '  Dates: ' . $s['from'] . ' to ' . $s['to'] . '   Total: Php ' . number_format($s['amount'], 2);
            $L[] = '  Different buyers: ' . count($s['buyers']);
        }
        $L[] = '';
        $L[] = '5. BUYERS WRITTEN WITH "c/o"  (I split them into name + office)';
        if (! $r['buyers_co']) $L[] = '  None.';
        foreach (array_keys($r['buyers_co']) as $b) $L[] = '  - ' . $b;
        $L[] = '';
        $L[] = '6. ITEMS IN SALES/RECEIVING THAT ARE NOT IN THE PRODUCT LIST';
        if (! $r['unknown_items']) $L[] = '  None.';
        foreach (array_keys($r['unknown_items']) as $i) $L[] = '  - ' . $i;
        $L[] = '';
        $L[] = '7. RECEIVING';
        $rc = $r['receiving'];
        $L[] = '  Readable: ' . ($rc['ok'] ?? 0) . '   Not readable: ' . ($rc['bad'] ?? 0) . '   Suppliers: ' . count($rc['suppliers'] ?? []);
        if (! empty($rc['sales_summary_rows'])) {
            $L[] = '  Sales summary values appear on ' . $rc['sales_summary_rows'] . ' receiving lines; these are not treated as individual sales.';
        }
        if (! empty($rc['stock_left_rows'])) {
            $L[] = '  Quantity-left values appear on ' . $rc['stock_left_rows'] . ' lines; these are not treated as opening stock.';
        }
        $L[] = '';
        $L[] = '8. OPENING CREDIT PER BUYER';
        $L[] = '  ' . count($r['credit']) . ' buyers, total Php ' . number_format(array_sum(array_column($r['credit'], 'balance')), 2);
        foreach ($r['credit'] as $c) $L[] = '  - ' . $c['buyer'] . ($c['office'] ? ' (' . $c['office'] . ')' : '') . ': ' . number_format($c['balance'], 2);
        $L[] = '';
        $L[] = '9. OPENING CASH';
        $L[] = isset($r['cash']['opening']) ? '  Php ' . number_format($r['cash']['opening'], 2) : '  Not found. The admin will have to type it in.';
        $L[] = '';
        $L[] = '10. ROWS I COULD NOT USE OR NEED A DECISION  (' . count($r['problems']) . ')';
        if (! $r['problems']) $L[] = '  None.';
        foreach ($r['problems'] as [$where, $why]) $L[] = "  - $where: $why";
        $L[] = '';
        $L[] = 'NEXT: tell me which similar names to merge and what to do with the problem rows. Nothing is imported until you approve.';

        return implode("\n", $L) . "\n";
    }
}
