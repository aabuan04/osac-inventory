<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Models\Product;
use App\Models\Buyer;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\AuditLog;
use App\Services\StockService;
use App\Services\SystemStart;

class SaleController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->q);
        $from = $this->validDate($request->from);
        $to = $this->validDate($request->to);
        $mode = in_array($request->mode, ['cash', 'credit', 'gcash', 'bank_transfer']) ? $request->mode : '';
        $status = in_array($request->status, ['paid', 'partial', 'unpaid', 'void']) ? $request->status : '';

        $sales = Sale::with('buyer', 'creator', 'activePayments')
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('paper_ref', 'like', "%{$q}%")
                        ->orWhereHas('buyer', function ($b) use ($q) {
                            $b->where('name', 'like', "%{$q}%");
                        });
                });
            })
            ->when($from, function ($query) use ($from) { $query->whereDate('sale_date', '>=', $from); })
            ->when($to, function ($query) use ($to) { $query->whereDate('sale_date', '<=', $to); })
            ->when($mode, function ($query) use ($mode) { $query->where('payment_mode', $mode); })
            ->when($status, function ($query) use ($status) { $query->where('status', $status); })
            ->orderByDesc('sale_date')
            ->orderByDesc('id')
            ->paginate(50)
            ->withQueryString();

        return view('Admin.sale_index', compact('sales', 'q', 'from', 'to', 'mode', 'status'));
    }

    protected function validDate($d)
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $d) && strtotime($d) !== false ? $d : '';
    }

    public function create()
    {
        $products = Product::orderBy('name')->get();
        $buyers = Buyer::orderBy('name')->get();

        $refs = Sale::where('status', '!=', 'void')->whereNotNull('paper_ref')->pluck('paper_ref');

        return view('Admin.sale_create', compact('products', 'buyers', 'refs'));
    }

    public function store(Request $request, StockService $stock)
    {
        $this->validateSale($request);
        SystemStart::guard('sale_date', $request->sale_date);

        $isCredit = $request->payment_mode === 'credit';

        $sale = DB::transaction(function () use ($request, $isCredit, $stock) {
            $sale = Sale::create([
                'sale_date'    => $request->sale_date,
                'paper_ref'    => $this->paperRef($request),
                'payment_mode' => $request->payment_mode,
                'buyer_id'     => $this->buyerId($request),
                'total'        => 0,
                'status'       => $isCredit ? 'unpaid' : 'paid',
                'paid_date'    => $isCredit ? null : $request->sale_date,
                'paid_via'     => $isCredit ? null : $request->payment_mode,
                'created_by'   => auth()->id(),
            ]);

            $lines = $this->buildLines($request->items);
            $this->saveLines($sale, $lines, $stock);

            // Selling at a price other than the list price is allowed but logged
            $changed = [];
            foreach ($lines as $line) {
                $list = round((float) $line['product']->sales_unit_price, 2);
                if ($line['price'] != $list) {
                    $changed[] = $line['product']->name . ': ' . number_format($line['price'], 2) . ' (list price ' . number_format($list, 2) . ')';
                }
            }

            if ($changed) {
                AuditLog::record('price_override', $sale, null, ['items' => implode('; ', $changed)]);
            }

            return $sale;
        });

        // Keep the date for the next paper form
        session(['last_sale_date' => $request->sale_date]);

        return redirect()->route('sale.show', $sale->id)
            ->with('success', 'Sale saved.')
            ->with('warnings', $this->warnings($sale));
    }

    // ---- Multi-Buyer Entry: one paper that lists many buyers. Each buyer becomes a separate sale. ----

    public function createMulti()
    {
        $products = Product::orderBy('name')->get();
        $buyers = Buyer::orderBy('name')->get();

        return view('Admin.sale_multi', compact('products', 'buyers'));
    }

    public function storeMulti(Request $request, StockService $stock)
    {
        $request->validate([
            'sale_date' => 'required|date',
            'paper_ref' => 'nullable|string|max:100',
        ]);
        SystemStart::guard('sale_date', $request->sale_date);

        $modes = ['cash', 'credit', 'gcash', 'bank_transfer'];
        $rows = [];
        $problems = [];
        $last = null; // the buyer written above, used when a buyer box is left blank

        foreach ((array) $request->rows as $n => $row) {
            $buyer = trim((string) ($row['buyer_name'] ?? ''));
            $office = trim((string) ($row['office_division'] ?? ''));
            $item = trim((string) ($row['name'] ?? ''));
            $qty = trim((string) ($row['quantity'] ?? ''));

            if ($buyer === '' && $office === '' && $item === '' && $qty === '') {
                continue; // blank row
            }

            $label = 'Row ' . ($n + 1) . ': ';
            $mode = $row['payment_mode'] ?? 'cash';

            if ($buyer === '' && $office === '' && $last) {
                // Same buyer as the row above (like a merged cell on paper)
                $buyer = $last['buyer'];
                $office = $last['office'];
                $mode = $last['mode'];
            } else {
                $last = ['buyer' => $buyer, 'office' => $office, 'mode' => $mode];
            }

            if (! in_array($mode, $modes)) {
                $problems[] = $label . 'choose Cash, Credit, GCash or Bank Transfer.';
                continue;
            }
            if ($item === '') {
                $problems[] = $label . 'the item is missing.';
            }
            if ($qty === '' || ! is_numeric($qty) || (float) $qty <= 0) {
                $problems[] = $label . 'the quantity must be a number greater than 0.';
            }
            $price = trim((string) ($row['unit_price'] ?? ''));
            if ($price !== '' && (! is_numeric($price) || (float) $price < 0)) {
                $problems[] = $label . 'the unit price must be a number.';
            }
            if ($mode === 'credit' && $buyer === '') {
                $problems[] = $label . 'a buyer name is required for Credit.';
            }

            $rows[] = ['buyer' => $buyer, 'office' => $office, 'mode' => $mode, 'item' => [
                'name' => $item, 'quantity' => $qty, 'unit' => $row['unit'] ?? '', 'unit_price' => $price,
            ]];
        }

        if (! $rows && ! $problems) {
            $problems[] = 'Please enter at least one row.';
        }
        if ($problems) {
            throw ValidationException::withMessages(['rows' => $problems]);
        }

        // One sale per buyer + office + payment mode, in the order they appear on the paper
        $groups = [];
        foreach ($rows as $r) {
            $key = strtolower($r['buyer']) . '|' . strtolower($r['office']) . '|' . $r['mode'];
            $groups[$key]['buyer'] = $r['buyer'];
            $groups[$key]['office'] = $r['office'];
            $groups[$key]['mode'] = $r['mode'];
            $groups[$key]['items'][] = $r['item'];
        }

        $ref = $this->paperRef($request);
        $refUsed = $ref ? Sale::where('status', '!=', 'void')->whereRaw('LOWER(paper_ref) = ?', [strtolower($ref)])->pluck('id') : collect();

        // All or nothing: if one row is wrong, no sale is saved
        $sales = DB::transaction(function () use ($groups, $request, $ref, $stock) {
            $made = [];

            foreach ($groups as $g) {
                $isCredit = $g['mode'] === 'credit';
                $buyerId = null;
                if ($g['buyer'] !== '') {
                    $buyerId = Buyer::firstOrCreate([
                        'name'            => $g['buyer'],
                        'office_division' => $g['office'] !== '' ? $g['office'] : null,
                    ])->id;
                }

                $sale = Sale::create([
                    'sale_date'    => $request->sale_date,
                    'paper_ref'    => $ref,
                    'payment_mode' => $g['mode'],
                    'buyer_id'     => $buyerId,
                    'total'        => 0,
                    'status'       => $isCredit ? 'unpaid' : 'paid',
                    'paid_date'    => $isCredit ? null : $request->sale_date,
                    'paid_via'     => $isCredit ? null : $g['mode'],
                    'created_by'   => auth()->id(),
                ]);

                $lines = $this->buildLines($g['items']);
                $this->saveLines($sale, $lines, $stock);

                $changed = [];
                foreach ($lines as $line) {
                    $list = round((float) $line['product']->sales_unit_price, 2);
                    if ($line['price'] != $list) {
                        $changed[] = $line['product']->name . ': ' . number_format($line['price'], 2) . ' (list price ' . number_format($list, 2) . ')';
                    }
                }
                if ($changed) {
                    AuditLog::record('price_override', $sale, null, ['items' => implode('; ', $changed)]);
                }

                $made[] = $sale;
            }

            return $made;
        });

        session(['last_sale_date' => $request->sale_date]);

        $warnings = [];
        if ($refUsed->count()) {
            $warnings[] = "Paper Ref \"{$ref}\" was already used by Sale #" . $refUsed->implode(', #') . '. Check that this paper was not encoded twice.';
        }
        $seen = [];
        foreach ($sales as $sale) {
            foreach ($this->warnings($sale) as $w) {
                if (strpos($w, 'Duplicate Paper Ref') === 0 || isset($seen[$w])) {
                    continue; // the sales of this paper share one Paper Ref on purpose
                }
                $seen[$w] = true;
                $warnings[] = $w;
            }
        }

        $ids = collect($sales)->pluck('id');

        return redirect()->route('sale.index', $ref ? ['q' => $ref] : [])
            ->with('success', count($sales) . ' ' . (count($sales) == 1 ? 'sale' : 'sales') . ' saved: #' . $ids->implode(', #') . '.')
            ->with('warnings', $warnings);
    }


    public function edit($id)
    {
        $sale = Sale::with('buyer', 'items.product')->findOrFail($id);

        if ($sale->status === 'void') {
            return redirect()->route('sale.show', $id)->withErrors(['sale' => 'A voided sale cannot be edited.']);
        }

        $products = Product::orderBy('name')->get();
        $buyers = Buyer::orderBy('name')->get();

        $refs = Sale::where('status', '!=', 'void')->where('id', '!=', $sale->id)->whereNotNull('paper_ref')->pluck('paper_ref');

        return view('Admin.sale_edit', compact('sale', 'products', 'buyers', 'refs'));
    }

    // Edit a sale: the old quantities are returned to stock, then the new ones are deducted
    public function update(Request $request, $id, StockService $stock)
    {
        $this->validateSale($request, ['reason' => 'nullable|string|max:200']);

        $message = DB::transaction(function () use ($request, $id, $stock) {
            $sale = Sale::lockForUpdate()->findOrFail($id);

            if ($sale->status === 'void') {
                throw ValidationException::withMessages(['sale' => 'A voided sale cannot be edited.']);
            }

            $old = $sale->snapshot();
            $oldItems = $sale->items;
            $oldDate = substr($sale->sale_date, 0, 10);
            $newDate = \Carbon\Carbon::parse($request->sale_date)->toDateString();

            $lines = $this->buildLines($request->items, $oldItems);

            $oldRows = $oldItems->map(function ($i) {
                return [$i->product_id, $i->quantity, $i->unit_price, $i->unit];
            })->all();
            $newRows = array_map(function ($l) {
                return [$l['product']->id, $l['qty'], $l['price'], $l['unit']];
            }, $lines);

            $itemsChanged = $this->signature($oldRows) !== $this->signature($newRows);
            $reason = trim((string) $request->reason);

            // Changing only the unit label does not need a reason
            if ($this->signature($oldRows, 3) !== $this->signature($newRows, 3) && $reason === '') {
                throw ValidationException::withMessages(['reason' => 'A reason is required when changing items, quantities, or prices.']);
            }

            $mode = $request->payment_mode;
            $total = round(array_sum(array_column($lines, 'total')), 2);
            $data = [
                'sale_date'    => $newDate,
                'paper_ref'    => $this->paperRef($request),
                'payment_mode' => $mode,
                'buyer_id'     => $this->buyerId($request),
            ];

            $payments = $sale->activePayments;

            if ($payments->count()) {
                // Money was already collected for this sale
                if ($mode !== 'credit') {
                    throw ValidationException::withMessages(['sale' => 'This sale already has payments, so the payment mode cannot be changed. Void the payments first.']);
                }
                if ($total < $sale->paidAmount()) {
                    throw ValidationException::withMessages(['sale' => 'The new total cannot be less than the amount already paid (Php ' . number_format($sale->paidAmount(), 2) . ').']);
                }
                if ($newDate > substr($payments->min('paid_date'), 0, 10)) {
                    throw ValidationException::withMessages(['sale_date' => 'The sale date cannot be later than the payment date.']);
                }
            } elseif ($mode === 'credit') {
                $data += ['status' => 'unpaid', 'paid_date' => null, 'paid_via' => null];
            } else {
                $data += ['status' => 'paid', 'paid_date' => $newDate, 'paid_via' => $mode];
            }

            if ($itemsChanged || $newDate !== $oldDate) {
                $note = 'Sale edited' . ($reason !== '' ? ': ' . $reason : '');

                foreach ($oldItems as $item) {
                    $stock->move($item->product_id, $item->quantity, 'sale', $oldDate, $note, 'sale', $sale->id, true);
                }

                $sale->items()->delete();
                $this->saveLines($sale, $lines, $stock, $newDate, $note);
            }

            $sale->update($data);
            $sale->refreshPaymentStatus();

            $new = $sale->fresh()->snapshot();

            if ($new == $old) {
                return 'Nothing was changed.';
            }

            AuditLog::record('edit', $sale, $old, $new, $reason);

            return 'The sale has been updated.';
        });

        return redirect()->route('sale.show', $id)
            ->with('success', $message)
            ->with('warnings', $this->warnings(Sale::findOrFail($id)));
    }

    private function validateSale(Request $request, array $extra = [])
    {
        // Remove blank rows (a row with a quantity but no item is reported as an error)
        $items = collect($request->items)->filter(function ($i) {
            return trim($i['name'] ?? '') !== '' || trim($i['quantity'] ?? '') !== '';
        })->values()->all();
        $request->merge(['items' => $items]);

        $request->validate($extra + [
            'sale_date'            => 'required|date',
            'payment_mode'         => 'required|in:cash,credit,gcash,bank_transfer',
            'buyer_name'           => 'required_if:payment_mode,credit|nullable|string',
            'office_division'      => 'nullable|string',
            'items'                => 'required|array|min:1',
            'items.*.name'         => 'required|string',
            'items.*.quantity'     => 'required|numeric|min:0.01',
            'items.*.unit'         => 'nullable|string|max:50',
            'items.*.unit_price'   => 'nullable|numeric|min:0',
            'paper_ref'            => 'nullable|string|max:100',
        ]);
    }

    private function paperRef(Request $request)
    {
        $ref = trim((string) $request->paper_ref);

        return $ref !== '' ? $ref : null;
    }

    // Shown after saving; they never block the sale
    private function warnings(Sale $sale)
    {
        $warnings = [];

        if ($sale->paper_ref && $sale->status !== 'void') {
            $others = Sale::where('id', '!=', $sale->id)
                ->where('status', '!=', 'void')
                ->whereRaw('LOWER(paper_ref) = ?', [strtolower($sale->paper_ref)])
                ->pluck('id');

            if ($others->count()) {
                $warnings[] = "Duplicate Paper Ref \"{$sale->paper_ref}\": also used by Sale #" . $others->implode(', #') . '. Check that this paper was not encoded twice.';
            }
        }

        foreach ($sale->items()->with('product')->get()->unique('product_id') as $item) {
            if ($item->product->stock < 0) {
                $warnings[] = "Negative stock: \"{$item->product->name}\" is now " . round((float) $item->product->stock, 2) . '. Encode the missing receiving or adjust the stock.';
            }
        }

        return $warnings;
    }

    private function buyerId(Request $request)
    {
        if (trim((string) $request->buyer_name) === '') {
            return null;
        }

        $office = trim((string) $request->office_division);

        return Buyer::firstOrCreate([
            'name'            => trim($request->buyer_name),
            'office_division' => $office !== '' ? $office : null,
        ])->id;
    }

    // Turn the form rows into sale lines. $oldItems is given when editing.
    private function buildLines(array $items, $oldItems = null)
    {
        $lines = [];

        foreach ($items as $item) {
            $name = trim($item['name']);
            $product = Product::whereRaw('LOWER(name) = ?', [strtolower($name)])->lockForUpdate()->first();
            $old = null;

            if ($oldItems) {
                $old = $oldItems->first(function ($i) use ($product, $name) {
                    return $product ? $i->product_id == $product->id : strtolower($i->product->name) === strtolower($name);
                });
                // A product deleted after the sale can stay on that sale
                $product = $product ?: optional($old)->product;
            }

            if (!$product) {
                throw ValidationException::withMessages([
                    'items' => "The product \"{$name}\" is not on the list. Add it first through New Receiving.",
                ]);
            }

            $qty = round((float) $item['quantity'], 2);

            if (isset($item['unit_price']) && $item['unit_price'] !== '') {
                $price = (float) $item['unit_price'];
            } else {
                $price = (float) ($old ? $old->unit_price : $product->sales_unit_price);
            }

            $price = round($price, 2);

            $lines[] = [
                'product' => $product,
                'qty'     => $qty,
                'unit'    => trim($item['unit'] ?? '') !== '' ? trim($item['unit']) : ($old ? $old->unit : $product->unit),
                'price'   => $price,
                'total'   => round($qty * $price, 2),
            ];
        }

        return $this->applyBundles($lines);
    }

    // Bundle price (for example 3 for 100). Lines sold at the list price are counted together per bundle group:
    // every full bundle costs the bundle price and the leftover pieces cost the normal price. The saving is
    // shared between the lines by quantity, so the line totals always add up to the bundle total.
    private function applyBundles(array $lines)
    {
        $pools = [];

        foreach ($lines as $idx => $line) {
            $p = $line['product'];
            if ($p->hasBundle() && $line['price'] == round((float) $p->sales_unit_price, 2) && $line['qty'] > 0) {
                $pools[$p->bundleKey()][] = $idx;
            }
        }

        foreach ($pools as $indexes) {
            $p = $lines[$indexes[0]]['product'];
            $price = round((float) $p->sales_unit_price, 2);
            $bq = (int) $p->bundle_qty;
            $qty = array_sum(array_map(function ($i) use ($lines) { return $lines[$i]['qty']; }, $indexes));
            $groups = (int) floor($qty / $bq + 1e-9);
            $saving = round($groups * ($bq * $price - (float) $p->bundle_price), 2);

            if ($groups < 1 || $saving == 0.0) {
                continue;
            }

            $left = $saving;
            $last = end($indexes);
            foreach ($indexes as $i) {
                $share = $i === $last ? $left : round($saving * $lines[$i]['qty'] / $qty, 2);
                $left = round($left - $share, 2);
                $lines[$i]['total'] = round($lines[$i]['total'] - $share, 2);
            }
        }

        return $lines;
    }

    // Save the lines and deduct them from stock. Stock may go negative, because the
    // paper receiving is sometimes encoded after the sale.
    private function saveLines(Sale $sale, array $lines, StockService $stock, $date = null, $note = null)
    {
        $date = $date ?: $sale->sale_date;

        foreach ($lines as $line) {
            SaleItem::create([
                'sale_id'    => $sale->id,
                'product_id' => $line['product']->id,
                'quantity'   => $line['qty'],
                'unit'       => $line['unit'],
                'unit_price' => $line['price'],
                'total'      => $line['total'],
            ]);

            $stock->move($line['product']->id, -$line['qty'], 'sale', $date, $note, 'sale', $sale->id, true);
        }

        $sale->update(['total' => round(array_sum(array_column($lines, 'total')), 2)]);
    }

    // Used to tell whether the products, quantities, prices (or units) changed
    private function signature(array $rows, $columns = 4)
    {
        $keys = array_map(function ($r) use ($columns) {
            $key = $r[0] . '|' . number_format((float) $r[1], 2, '.', '') . '|' . number_format((float) $r[2], 2, '.', '');

            return $columns > 3 ? $key . '|' . $r[3] : $key;
        }, $rows);

        sort($keys);

        return implode(',', $keys);
    }

    public function show($id)
    {
        $sale = Sale::with('buyer', 'items.product', 'creator', 'voider', 'payments.user', 'activePayments')->findOrFail($id);

        return view('Admin.sale_show', compact('sale'));
    }

    // List of credit sales that still have a balance
    public function unpaid()
    {
        $sales = Sale::with('buyer', 'items.product', 'activePayments')
            ->where('payment_mode', 'credit')
            ->whereIn('status', ['unpaid', 'partial'])
            ->orderBy('sale_date')
            ->orderBy('id')
            ->get();

        $total = round($sales->sum(function ($s) {
            return $s->balance();
        }), 2);

        // Balance per buyer
        $byBuyer = $sales->groupBy(function ($s) {
            return $s->buyer_id ?: 0;
        })->map(function ($group) {
            $first = $group->first();
            return [
                'id'     => $first->buyer_id,
                'name'   => optional($first->buyer)->name ?: '(no name)',
                'office' => optional($first->buyer)->office_division,
                'count'  => $group->count(),
                'total'  => round($group->sum(function ($s) {
                    return $s->balance();
                }), 2),
            ];
        })->sortByDesc('total')->values();

        return view('Admin.credit_unpaid', compact('sales', 'total', 'byBuyer'));
    }

    // Void Sale: return the stock and exclude from reports
    public function voidSale(Request $request, $id, StockService $stock)
    {
        $request->validate([
            'void_reason' => 'required|string|max:255',
        ]);

        DB::transaction(function () use ($request, $id, $stock) {
            $sale = Sale::with('items')->lockForUpdate()->findOrFail($id);

            // Do not void a sale twice
            if ($sale->status === 'void') {
                return;
            }

            if ($sale->activePayments()->exists()) {
                throw ValidationException::withMessages(['void_reason' => 'This sale has payments. Void the payments first, then void the sale.']);
            }

            $old = $sale->snapshot();

            foreach ($sale->items as $item) {
                // Dated on the sale date so that reports for that period cancel out
                $stock->move($item->product_id, $item->quantity, 'void', substr($sale->sale_date, 0, 10), trim($request->void_reason), 'sale', $sale->id);
            }

            $sale->update([
                'status'      => 'void',
                'void_reason' => trim($request->void_reason),
                'voided_at'   => now(),
                'voided_by'   => auth()->id(),
            ]);

            AuditLog::record('void', $sale, $old, ['status' => 'void'], $request->void_reason);
        });

        return redirect()->route('sale.show', $id)->with('success', 'The sale has been voided and the stock returned.');
    }
}
