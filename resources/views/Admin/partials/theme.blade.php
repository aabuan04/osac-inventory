<style>
    /* Same look on every page: white card, plain title row, DA green and harvest gold accents */
    .amad-main > table.pgt > tbody > tr > td > .card { border-radius: 16px; overflow: hidden; border: 0; box-shadow: 0 1px 3px rgba(20,60,30,.06); }
    .amad-main > table.pgt > tbody > tr > td > .card > .card-header {
        background: #f5f7f3; color: var(--text); border: 0; border-bottom: 1px solid var(--line); border-radius: 0 !important;
        padding: 18px 24px; font-weight: 700; font-size: 1.25rem; letter-spacing: .1px;
    }
    .amad-main > table.pgt > tbody > tr > td > .card > .card-header i,
    .amad-main > table.pgt > tbody > tr > td > .card > .card-header .fas { color: var(--green); }
    .amad-main > table.pgt > tbody > tr > td > .card > .card-header .btn-success { background: var(--green); border-color: var(--green); color: #fff; }
    .amad-main > table.pgt > tbody > tr > td > .card > .card-header .btn-success:hover { background: var(--green-h); border-color: var(--green-h); }
    .amad-main > table.pgt > tbody > tr > td > .card > .card-body { padding: 22px 24px; }

    /* Tables */
    .amad-main .table thead th { text-transform: uppercase; letter-spacing: .4px; font-size: .72rem; color: #48584d; background: #e9eee7; border-bottom: 1px solid var(--line); vertical-align: middle; }
    .amad-main .table td { vertical-align: middle; }
    .amad-main .table-bordered td, .amad-main .table-bordered th { border-color: var(--line); }
    .amad-main .table tbody tr:hover { background: #eef4ec; }

    /* Calmer action buttons in tables: soft colours, solid only for the main action */
    .amad-main .btn-sm.btn-warning { background: #fbf1d6; border-color: #fbf1d6; color: #8a6500; }
    .amad-main .btn-sm.btn-warning:hover { background: #f6e3a8; border-color: #f6e3a8; }
    .amad-main .btn-sm.btn-secondary { background: #eef1ee; border-color: #eef1ee; color: #4b574b; }
    .amad-main .btn-sm.btn-secondary:hover { background: #dfe5df; border-color: #dfe5df; }
    .amad-main .btn-sm.btn-danger { background: #fde8e6; border-color: #fde8e6; color: #b3261e; }
    .amad-main .btn-sm.btn-danger:hover { background: #f9cfca; border-color: #f9cfca; }
    .amad-main .btn-sm.btn-info { background: var(--soft); border-color: var(--soft); color: var(--green-h); }
    .amad-main .btn.btn-view { background: #fff; border: 1px solid var(--green); border-radius: 6px; color: var(--green-h); white-space: nowrap; transition: background-color .15s ease, border-color .15s ease, color .15s ease; }
    .amad-main .btn.btn-view:hover { background: var(--soft); border-color: var(--green-h); color: var(--green-h); }
    .amad-main .btn.btn-view:focus-visible { box-shadow: 0 0 0 .2rem rgba(49, 95, 66, .22); }
    .amad-main td .btn-sm + .btn-sm, .amad-main td form.d-inline { margin-left: 2px; }

    .unit-picker { min-width: 0; }
    .unit-picker [data-unit-select] { min-width: 0; }
    .unit-picker [data-unit-custom] { font-size: .82rem; }
    [data-supplier-name].is-invalid { border-color: #b3261e; }

    /* Forms */
    .amad-main label { font-weight: 600; color: #3d4b3d; font-size: .82rem; }
    .amad-main .form-inline label { font-weight: 500; }
    .amad-main .alert { border-radius: 10px; border: 0; }

    @media print {
        .amad-main > table.pgt > tbody > tr > td > .card > .card-header { background: none !important; color: #000 !important; padding: 0 0 6px !important; font-size: 1.1rem; }
        .amad-main > table.pgt > tbody > tr > td > .card > .card-header i { color: #000 !important; }
        .amad-main > table.pgt > tbody > tr > td > .card { box-shadow: none !important; border: 0 !important; }
        .amad-main .table thead th { background: #eee !important; color: #000 !important; }
    }
</style>
