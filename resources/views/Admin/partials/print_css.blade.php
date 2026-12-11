<style>
    /* @page must be outside @media, or the browser ignores it */
    @@page { margin: 0; }
    /* Page margin 0 makes the browser leave out its own date, time, page number and web address.
       The top and bottom spacing comes from the .sp blocks, which repeat on every printed page. */
    .lh { display: none; align-items: center; justify-content: center; margin-bottom: 10px; color: #000; }
    .lh img { width: 80px; height: 80px; object-fit: contain; margin-right: 14px; }
    .lh-text { font-size: 11pt; line-height: 1.3; text-align: center; }
    .pgt, .pgh, .pgb, .pgf, .pgr, .pgc { display: block; border: 0; padding: 0; width: 100%; }
    .pgh .sp, .pgf .sp { display: none; }
    @media print {
        body, .amad-wrap { background: #fff !important; }
        .lh { display: flex; }
        table.pgt { display: table; width: 100%; border-collapse: collapse; }
        thead.pgh { display: table-header-group; }
        tbody.pgb { display: table-row-group; }
        tfoot.pgf { display: table-footer-group; }
        tr.pgr { display: table-row; }
        td.pgc { display: table-cell; }
        .pgh .sp, .pgf .sp { display: block; height: 12mm; }
    }
</style>
