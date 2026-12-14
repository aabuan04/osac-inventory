@php
    $logo = file_exists(public_path('images/da-logo.png'));

    $menu = [
        'Main' => [
            ['dashboard', 'Dashboard', 'fa-th-large'],
        ],

        'Products' => [
            ['all.product', 'Product List', 'fa-boxes'],
            ['stock.adjust', 'Adjust Stock', 'fa-sliders-h'],
            ['pullout.create', 'Pull Out', 'fa-dolly'],
            ['opening.create', 'Opening Stock', 'fa-box-open'],
        ],

        'Receiving' => [
            ['receiving.create', 'New Receiving', 'fa-truck-loading'],
            ['receiving.index', 'Receiving Records', 'fa-clipboard-list'],
        ],

        'Suppliers' => [
            ['supplier.directory', 'Suppliers', 'fa-address-card'],
        ],

        'Sales' => [
            ['sale.create', 'New Sale', 'fa-cash-register'],
            ['sale.index', 'Sales Records', 'fa-receipt'],
            ['credit.unpaid', 'Unpaid Credit', 'fa-file-invoice-dollar'],
            ['ledger.index', 'Customer Ledger', 'fa-address-book'],
        ],

        'Cash' => [
            ['expense.index', 'Expenses', 'fa-receipt'],
            ['advance.index', 'Cash Advances', 'fa-hand-holding-usd'],
        ],

        'Reports' => [
            [
                'report.sales',
                'Sales & Cash Report',
                'fa-chart-line'
            ],
            [
                'report.osac',
                'Monthly Sales Report',
                'fa-file-alt'
            ],
            [
                'report.inventory',
                'Inventory Report',
                'fa-boxes'
            ],
            [
                'report.control',
                'Inventory Control Sheet',
                'fa-clipboard-list'
            ],
            [
                'report.supplier.statement',
                'Supplier Statement',
                'fa-address-card'
            ],
        ],
    ];

    if (auth()->user()->is_admin) {
        $menu['Admin'] = [
            ['staff.index', 'Staff Accounts', 'fa-users-cog'],
            ['settings.index', 'System Settings', 'fa-cog'],
            ['audit.index', 'Activity Log', 'fa-history'],
            ['backup.index', 'Backup', 'fa-database'],
        ];
    }

    $icons = [
        'Products' => 'fa-boxes',
        'Receiving' => 'fa-truck-loading',
        'Sales' => 'fa-cash-register',
        'Cash' => 'fa-wallet',
        'Reports' => 'fa-chart-line',
        'Admin' => 'fa-user-shield',
    ];

    $reportGroups = [
        'report.sales' => [
            'report.sales',
            'report.daily',
            'report.monthly',
            'report.overview.excel',
            'report.sales.print',
            'report.sales.excel',
        ],

        'report.osac' => [
            'report.osac',
            'report.osac.print',
            'report.osac.excel',
        ],

        'report.inventory' => [
            'report.inventory',
            'report.weekly',
            'report.weekly.print',
            'report.weekly.excel',
        ],

        'report.control' => [
            'report.control',
            'report.control.print',
            'report.control.excel',
        ],

        'report.supplier.statement' => [
            'report.supplier.statement',
            'report.supplier.statement.print',
            'report.supplier.statement.excel',
        ],
    ];
@endphp

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="utf-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>AMAD | OSAC Inventory System</title>

    @if ($logo)
        <link rel="icon"
              href="{{ asset('images/da-logo.png') }}">
    @endif

    <link href="{{ asset('backend/css/styles.css') }}"
          rel="stylesheet">

    <link href="{{ asset('vendor/dataTables.bootstrap4.min.css') }}"
          rel="stylesheet">

    <link href="{{ asset('vendor/buttons.dataTables.min.css') }}"
          rel="stylesheet">

    <link href="{{ asset('css/amad.css') }}?v=5"
          rel="stylesheet">

    <script src="{{ asset('vendor/all.min.js') }}"></script>

    @include('Admin.partials.theme')
    @include('Admin.partials.print_css')

    <style>
        @media print {
            .sb-topnav,
            #layoutSidenav_nav,
            footer,
            .amad-foot,
            .no-print {
                display: none !important;
            }

            #layoutSidenav_content {
                margin: 0 !important;
                padding: 0 !important;
                width: 100% !important;
            }

            .amad-main {
                padding: 0 12mm !important;
            }

            .card {
                border: none !important;
                box-shadow: none !important;
            }
        }
    </style>

</head>

<body>

<div class="amad-wrap">

    <aside id="layoutSidenav_nav">

        <div class="amad-brand">

            @if ($logo)

                <img src="{{ asset('images/da-logo.png') }}"
                     alt="AMAD logo"
                     class="amad-logo mr-3">

            @else

                <div class="amad-logo amad-logo-text mr-3">
                    AMAD
                </div>

            @endif

            <div>

                <b>AMAD</b>

                <small>OSAC Inventory System</small>

            </div>

        </div>

        <nav class="amad-menu">

            @foreach ($menu as $heading => $links)

                @if (count($links) == 1)

                    <a href="{{ route($links[0][0]) }}"
                       class="amad-link {{ (request()->routeIs($links[0][0]) || ($heading === 'Suppliers' && request()->routeIs('supplier.*', 'past.*'))) ? 'active' : '' }}">

                        <span class="ic">
                            <i class="fas {{ $links[0][2] }}"></i>
                        </span>

                        {{ $links[0][1] }}

                    </a>

                @else

                    @php
                        $expanded = $heading === 'Reports'
                            ? request()->routeIs('report.*')
                            : request()->routeIs(...array_column($links, 0));
                    @endphp

                    <details {{ $expanded ? 'open' : '' }}>

                        <summary class="amad-link">

                            <span class="ic">
                                <i class="fas {{ $icons[$heading] }}"></i>
                            </span>

                            {{ $heading }}

                            <span class="arrow">&#9662;</span>

                        </summary>

                        @foreach ($links as $link)

                            @php
                                $active = request()->routeIs(
                                    ...($reportGroups[$link[0]] ?? [$link[0]])
                                );
                            @endphp

                            <a href="{{ route($link[0]) }}"
                               class="amad-link amad-sublink {{ $active ? 'active' : '' }}">

                                {{ $link[1] }}

                            </a>

                        @endforeach

                    </details>

                @endif

            @endforeach

        </nav>

    </aside>

    <div id="layoutSidenav_content">

        <header class="sb-topnav">

            <button type="button"
                    class="amad-toggle"
                    onclick="document.body.classList.toggle('amad-toggled')">

                <i class="fas fa-bars"></i>

            </button>

            <div class="dropdown">

                <div class="amad-user"
                     data-toggle="dropdown">

                    <div class="amad-avatar">

                        {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}

                    </div>

                    <div>

                        {{ auth()->user()->name }}

                        <small>

                            {{ auth()->user()->is_admin ? 'Admin' : 'Staff' }}

                        </small>

                    </div>

                    <i class="fas fa-angle-down ml-2"></i>

                </div>

                <div class="dropdown-menu dropdown-menu-right">

                    <form method="POST"
                          action="{{ route('logout') }}">

                        @csrf

                        <button type="submit"
                                class="dropdown-item">

                            Logout

                        </button>

                    </form>

                </div>

            </div>

        </header>

        <main class="amad-main">

            <table class="pgt">

                <thead class="pgh">
                    <tr class="pgr">
                        <td class="pgc">
                            <div class="sp"></div>
                        </td>
                    </tr>
                </thead>

                <tbody class="pgb">

                    <tr class="pgr">

                        <td class="pgc">

                            @hasSection('own_letterhead')
                            @else
                                @include('Admin.partials.letterhead')
                            @endif

                            @yield('content')

                        </td>

                    </tr>

                </tbody>

                <tfoot class="pgf">
                    <tr class="pgr">
                        <td class="pgc">
                            <div class="sp"></div>
                        </td>
                    </tr>
                </tfoot>

            </table>

        </main>

        <footer class="amad-foot">

            Department of Agriculture Regional Field Office I
            &middot;
            Agribusiness and Marketing Assistance Division

        </footer>

    </div>

</div>

<script src="{{ asset('vendor/jquery-3.5.1.js') }}"></script>

<script src="{{ asset('vendor/bootstrap.bundle.min.js') }}"></script>

<script src="{{ asset('vendor/Chart.min.js') }}"></script>

<script src="{{ asset('vendor/jquery.dataTables.min.js') }}"></script>

<script src="{{ asset('vendor/dataTables.bootstrap4.min.js') }}"></script>

<script src="{{ asset('vendor/dataTables.buttons.min.js') }}"></script>

<script src="{{ asset('vendor/jszip.min.js') }}"></script>

<script src="{{ asset('vendor/pdfmake.min.js') }}"></script>

<script src="{{ asset('vendor/vfs_fonts.js') }}"></script>

<script src="{{ asset('vendor/buttons.html5.min.js') }}"></script>

<script src="{{ asset('vendor/buttons.colVis.min.js') }}"></script>

@yield('script')

</body>
</html>