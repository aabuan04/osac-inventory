<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use App\Models\AuditLog;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\Receiving;
use App\Models\ReceivingItem;
use App\Services\PastDeliveryService;
use App\Services\StockService;
use App\Services\SystemStart;

class ReceivingController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->q);
        $from = $this->validDate($request->from);
        $to = $this->validDate($request->to);
        $terms = in_array($request->terms, ['cod', 'consignment']) ? $request->terms : '';
        $status = in_array($request->status, ['active', 'void']) ? $request->status : '';

        $receivings = Receiving::with('supplier', 'creator')->withSum('items as items_total', 'total')->withCount('items')
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('paper_ref', 'like', "%{$q}%")
                        ->orWhereHas('supplier', function ($s) use ($q) {
                            $s->where('name', 'like', "%{$q}%");
                        });
                });
            })
            ->when($from, function ($query) use ($from) { $query->whereDate('received_date', '>=', $from); })
            ->when($to, function ($query) use ($to) { $query->whereDate('received_date', '<=', $to); })
            ->when($terms, function ($query) use ($terms) { $query->where('terms', $terms); })
            ->when($status, function ($query) use ($status) { $query->where('status', $status); })
            ->orderByDesc('received_date')
            ->orderByDesc('id')
            ->paginate(50)
            ->withQueryString();

        return view('Admin.receiving_index', compact('receivings', 'q', 'from', 'to', 'terms', 'status'));
    }

    protected function validDate($d)
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $d) && strtotime($d) !== false ? $d : '';
    }

    public function create()
    {
        $products = Product::orderBy('name')->get();
        $suppliers = Supplier::orderBy('name')->get();

        $refs = Receiving::where('status', 'active')->whereNotNull('paper_ref')->pluck('paper_ref');

        return view('Admin.receiving_create', compact('products', 'suppliers', 'refs'));
    }

    public function store(Request $request, StockService $stock)
    {
        $this->validateReceiving($request);

        // Before the system start date: keep it as history only (Supplier Records). Stock, cash and payables do not change.
        if (SystemStart::isBefore($request->received_date)) {
            return $this->saveAsRecords($request);
        }

        $receiving = DB::transaction(function () use ($request, $stock) {
            $receiving = Receiving::create([
                'supplier_id'   => $this->supplier($request)->id,
                'received_date' => $request->received_date,
                'paper_ref'     => $this->paperRef($request),
                'terms'         => $request->terms,
                'received_by'   => $request->received_by ?: auth()->user()->name,
                'notes'         => trim((string) $request->notes) !== '' ? trim($request->notes) : null,
                'created_by'    => auth()->id(),
            ]);

            foreach ($this->buildLines($request->items) as $line) {
                $this->saveLine($receiving, $line);

                // Add to stock through the ledger, then update the unit and prices
                $stock->move($line['product']->id, $line['qty'], 'receiving', $request->received_date, null, 'receiving', $receiving->id);

                // A late-encoded older paper must not replace a newer cost
                if ($this->isLatest($line['product']->id, $request->received_date, $receiving->id)) {
                    $this->updateProductPrice($line);
                }
            }

            return $receiving;
        });

        // Keep the date for the next paper form
        session(['last_receiving_date' => $request->received_date]);

        return redirect()->route('receiving.show', $receiving->id)
            ->with('success', 'Receiving saved.')
            ->with('warnings', $this->warnings($receiving));
    }

    // A receiving dated before the system start date becomes one Supplier Record per line (history only).
    // The paper has no sales columns, so Sold is 0 and Left equals Delivered until the record is edited.
    private function saveAsRecords(Request $request)
    {
        $service = app(PastDeliveryService::class);
        $terms = $request->terms === 'cod' ? 'Cash-on-Delivery' : 'Consignment';
        $parts = array_filter([
            trim((string) $request->paper_ref) !== '' ? 'Paper ref ' . trim($request->paper_ref) : null,
            $terms,
            trim((string) $request->notes) !== '' ? trim($request->notes) : null,
        ]);
        $notes = Str::limit(implode('. ', $parts), 200, '');

        DB::transaction(function () use ($request, $service, $notes) {
            $supplier = $service->supplier($request->supplier_name, [
                'address' => $request->address, 'contact_no' => $request->contact_no, 'association' => $request->association,
            ]);

            foreach ($request->items as $item) {
                $n = $service->numbers(['delivered' => $item['quantity'], 'sold_qty' => 0, 'unit_price' => $item['unit_price']]);
                $service->create($supplier, $request->received_date, $item['name'], $item['unit'], $n, $notes);
            }
        });

        session(['last_receiving_date' => $request->received_date]);

        $start = \Carbon\Carbon::parse(SystemStart::date())->format('M d, Y');

        return redirect()->route('past.index')->with('success',
            'Saved as Supplier Records (history only), because the date is before the system start date (' . $start . '). '
            . 'Stock, cash and payables were not changed. Sold is 0 and Left equals Delivered. Edit each record to enter the sales.');
    }

    public function show($id)
    {
        $receiving = Receiving::with('supplier', 'items.product', 'creator', 'voider')->findOrFail($id);

        return view('Admin.receiving_show', compact('receiving'));
    }

    public function edit($id)
    {
        $receiving = Receiving::with('supplier', 'items.product')->findOrFail($id);

        if ($receiving->status === 'void') {
            return redirect()->route('receiving.show', $id)->withErrors(['receiving' => 'A voided receiving cannot be edited.']);
        }

        $products = Product::orderBy('name')->get();
        $suppliers = Supplier::orderBy('name')->get();

        $refs = Receiving::where('status', 'active')->where('id', '!=', $receiving->id)->whereNotNull('paper_ref')->pluck('paper_ref');

        return view('Admin.receiving_edit', compact('receiving', 'products', 'suppliers', 'refs'));
    }

    public function update(Request $request, $id, StockService $stock)
    {
        $this->validateReceiving($request, ['reason' => 'nullable|string|max:200']);

        $message = DB::transaction(function () use ($request, $id, $stock) {
            $receiving = Receiving::lockForUpdate()->findOrFail($id);

            if ($receiving->status === 'void') {
                throw ValidationException::withMessages(['receiving' => 'A voided receiving cannot be edited.']);
            }

            $old = $receiving->snapshot();
            $oldItems = $receiving->items;
            $oldDate = substr($receiving->received_date, 0, 10);
            $newDate = \Carbon\Carbon::parse($request->received_date)->toDateString();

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

            if ($itemsChanged || $newDate !== $oldDate) {
                $change = [];
                foreach ($lines as $line) {
                    $id = $line['product']->id;
                    $change[$id] = ($change[$id] ?? 0) + $line['qty'];
                }
                foreach ($oldItems as $item) {
                    $change[$item->product_id] = ($change[$item->product_id] ?? 0) - $item->quantity;
                }
                $this->ensureEnoughStock($change);

                $note = 'Receiving edited' . ($reason !== '' ? ': ' . $reason : '');

                // Add the new quantities first, then take out the old ones
                foreach ($lines as $line) {
                    $stock->move($line['product']->id, $line['qty'], 'receiving', $newDate, $note, 'receiving', $receiving->id, true);
                }
                foreach ($oldItems as $item) {
                    $stock->move($item->product_id, -$item->quantity, 'receiving', $oldDate, $note, 'receiving', $receiving->id, true);
                }

                $receiving->items()->delete();

                foreach ($lines as $line) {
                    $this->saveLine($receiving, $line);

                    // Update the product cost only if this is its latest receiving
                    if ($this->isLatest($line['product']->id, $newDate, $receiving->id)) {
                        $this->updateProductPrice($line);
                    }
                }
            }

            $receiving->update([
                'supplier_id'   => $this->supplier($request)->id,
                'received_date' => $newDate,
                'paper_ref'     => $this->paperRef($request),
                'terms'         => $request->terms,
                'received_by'   => $request->received_by ?: $receiving->received_by,
                'notes'         => trim((string) $request->notes) !== '' ? trim($request->notes) : null,
            ]);

            $new = $receiving->fresh()->snapshot();

            if ($new == $old) {
                return 'Nothing was changed.';
            }

            AuditLog::record('edit', $receiving, $old, $new, $reason);

            return 'The receiving has been updated.';
        });

        return redirect()->route('receiving.show', $id)
            ->with('success', $message)
            ->with('warnings', $this->warnings(Receiving::findOrFail($id)));
    }

    // Void: take the received quantities out of stock
    public function void(Request $request, $id, StockService $stock)
    {
        $request->validate(['void_reason' => 'required|string|max:200']);

        DB::transaction(function () use ($request, $id, $stock) {
            $receiving = Receiving::lockForUpdate()->findOrFail($id);

            if ($receiving->status === 'void') {
                return;
            }

            $old = $receiving->snapshot();
            $reason = trim($request->void_reason);

            $change = [];
            foreach ($receiving->items as $item) {
                $change[$item->product_id] = ($change[$item->product_id] ?? 0) - $item->quantity;
            }
            $this->ensureEnoughStock($change);

            foreach ($receiving->items as $item) {
                $stock->move($item->product_id, -$item->quantity, 'receiving', substr($receiving->received_date, 0, 10), 'Receiving voided: ' . $reason, 'receiving', $receiving->id);
            }

            $receiving->update([
                'status'      => 'void',
                'void_reason' => $reason,
                'voided_at'   => now(),
                'voided_by'   => auth()->id(),
            ]);

            AuditLog::record('void', $receiving, $old, ['status' => 'void'], $reason);
        });

        return redirect()->route('receiving.show', $id)->with('success', 'The receiving has been voided and the stock deducted.');
    }

    private function validateReceiving(Request $request, array $extra = [])
    {
        // Remove blank rows (a row with a quantity but no product is reported as an error)
        $items = collect($request->items)->filter(function ($i) {
            return trim($i['name'] ?? '') !== '' || trim($i['quantity'] ?? '') !== '';
        })->values()->all();
        $request->merge(['items' => $items]);

        $request->validate($extra + [
            'supplier_name'      => 'required|string',
            'received_date'      => 'required|date',
            'terms'              => 'required|in:consignment,cod',
            'items'              => 'required|array|min:1',
            'items.*.name'       => 'required|string',
            'items.*.quantity'   => 'required|numeric|min:0.01',
            'items.*.unit'       => 'required|string',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.sale_price' => 'nullable|numeric|min:0',
            'paper_ref'          => 'nullable|string|max:100',
            'notes'              => 'nullable|string|max:500',
        ]);
    }

    private function paperRef(Request $request)
    {
        $ref = trim((string) $request->paper_ref);

        return $ref !== '' ? $ref : null;
    }

    private function warnings(Receiving $receiving)
    {
        if (!$receiving->paper_ref || $receiving->status === 'void') {
            return [];
        }

        $others = Receiving::where('id', '!=', $receiving->id)
            ->where('status', 'active')
            ->whereRaw('LOWER(paper_ref) = ?', [strtolower($receiving->paper_ref)])
            ->pluck('id');

        return $others->count()
            ? ["Duplicate Paper Ref \"{$receiving->paper_ref}\": also used by Receiving #" . $others->implode(', #') . '. Check that this paper was not encoded twice.']
            : [];
    }

    // Is there no active receiving of this product with a later transaction date?
    private function isLatest($productId, $date, $receivingId)
    {
        $date = substr($date, 0, 10);

        return !ReceivingItem::where('product_id', $productId)
            ->whereHas('receiving', function ($q) use ($date, $receivingId) {
                $q->where('status', 'active')->where('id', '!=', $receivingId)
                    ->where(function ($w) use ($date, $receivingId) {
                        $w->whereDate('received_date', '>', $date)
                            ->orWhere(function ($same) use ($date, $receivingId) {
                                $same->whereDate('received_date', $date)->where('id', '>', $receivingId);
                            });
                    });
            })->exists();
    }

    private function supplier(Request $request)
    {
        return Supplier::updateOrCreate(
            ['name' => trim($request->supplier_name)],
            [
                'address'     => $request->address,
                'contact_no'  => $request->contact_no,
                'association' => $request->association,
            ]
        );
    }

    // Find each product; create it if it does not exist
    private function buildLines(array $items, $oldItems = null)
    {
        $lines = [];

        foreach ($items as $item) {
            $name = trim($item['name']);
            $product = Product::whereRaw('LOWER(name) = ?', [strtolower($name)])->lockForUpdate()->first();

            if (!$product && $oldItems) {
                // A product deleted after the receiving can stay on it
                $product = optional($oldItems->first(function ($i) use ($name) {
                    return strtolower($i->product->name) === strtolower($name);
                }))->product;
            }

            if (!$product) {
                $product = Product::create([
                    'product_code'     => 'P-' . strtoupper(Str::random(6)),
                    'name'             => $name,
                    'category'         => 'General',
                    'stock'            => 0,
                    'unit'             => $item['unit'],
                    'unit_price'       => $item['unit_price'],
                    'sales_unit_price' => $item['sale_price'] ?? $item['unit_price'],
                ]);
            }

            $lines[] = [
                'product'    => $product,
                'qty'        => round((float) $item['quantity'], 2),
                'unit'       => $item['unit'],
                'price'      => round((float) $item['unit_price'], 2),
                'sale_price' => $item['sale_price'] ?? null,
            ];
        }

        return $lines;
    }

    private function saveLine(Receiving $receiving, array $line)
    {
        ReceivingItem::create([
            'receiving_id' => $receiving->id,
            'product_id'   => $line['product']->id,
            'quantity'     => $line['qty'],
            'unit'         => $line['unit'],
            'unit_price'   => $line['price'],
            'total'        => round($line['qty'] * $line['price'], 2),
        ]);
    }

    private function updateProductPrice(array $line)
    {
        $data = ['unit' => $line['unit'], 'unit_price' => $line['price']];

        if ($line['sale_price'] !== null && $line['sale_price'] !== '') {
            $data['sales_unit_price'] = $line['sale_price'];
        }

        Product::where('id', $line['product']->id)->update($data);
    }

    // Stop if taking stock back would make it negative (already sold or removed)
    private function ensureEnoughStock(array $change)
    {
        foreach ($change as $productId => $quantity) {
            $product = Product::withTrashed()->lockForUpdate()->findOrFail($productId);

            if (round($quantity, 2) < 0 && round((float) $product->stock + $quantity, 2) < 0) {
                throw ValidationException::withMessages([
                    'items' => "Not allowed: the stock of \"{$product->name}\" would become negative because some of it has already been sold or removed (current stock: " . round((float) $product->stock, 2) . ").",
                ]);
            }
        }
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
}
