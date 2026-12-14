(function () {
    'use strict';
    var form = document.getElementById('opening-form');
    if (!form) return;
    var body = document.getElementById('opening-rows');
    var template = document.getElementById('opening-row-template');
    var total = document.getElementById('opening-total');
    var next = body.rows.length;
    function money(n) { return n.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}); }
    function calculate() {
        var cents = 0;
        Array.from(body.rows).forEach(function (row) {
            var q = Number(row.querySelector('[data-qty]').value) || 0;
            var p = Number(row.querySelector('[data-price]').value) || 0;
            var amount = Math.round(Math.round(q * 100) * Math.round(p * 100) / 100);
            row.querySelector('[data-amount]').textContent = money(amount / 100);
            cents += amount;
        });
        total.textContent = money(cents / 100);
    }
    function add() {
        var fragment = template.content.cloneNode(true);
        fragment.querySelectorAll('[data-name]').forEach(function (input) { input.name = 'rows[' + next + '][' + input.dataset.name + ']'; });
        body.appendChild(fragment);
        next++;
        calculate();
        body.rows[body.rows.length - 1].querySelector('input').focus();
    }
    document.getElementById('opening-add').addEventListener('click', add);
    body.addEventListener('input', calculate);
    body.addEventListener('click', function (e) {
        var remove = e.target.closest('[data-remove-row]');
        if (!remove) return;
        if (body.rows.length > 1) remove.closest('tr').remove();
        else remove.closest('tr').querySelectorAll('input').forEach(function (f) { f.value = ''; });
        calculate();
    });
    calculate();
})();
