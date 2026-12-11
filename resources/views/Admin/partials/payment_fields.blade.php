<input type="number" step="0.01" min="0.01" max="{{ $balance }}" name="amount" class="form-control form-control-sm mr-1 mb-1" style="width:120px" value="{{ number_format($balance, 2, '.', '') }}" title="Amount" required>
<select name="method" class="form-control form-control-sm mr-1 mb-1" required>
    <option value="cash">Cash</option>
    <option value="gcash">GCash</option>
    <option value="bank_transfer">Bank Transfer</option>
</select>
<input type="date" name="paid_date" class="form-control form-control-sm mr-1 mb-1" value="{{ session('last_payment_date', date('Y-m-d')) }}" title="Payment date">
<input type="text" name="reference_no" class="form-control form-control-sm mr-1 mb-1" style="width:140px" maxlength="100" placeholder="Reference no.">
<button type="submit" class="btn btn-sm btn-warning mb-1">Save Payment</button>
