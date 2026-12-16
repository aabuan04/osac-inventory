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
            ['product-payment.index', 'Product Payment Form', 'fa-file-invoice-dollar'],
            ['expense.index', 'Expenses', 'fa-receipt'],
            ['advance.index', 'Cash Advances', 'fa-hand-holding-usd'],
        ],
        'CSM' => [
            ['csm.summary', 'Summary', 'fa-chart-bar'],
            ['csm.index', 'Response', 'fa-clipboard-list'],
        ],
        'Reports' => [
            ['report.daily', 'Daily Cash Report', 'fa-money-bill-wave'],
            ['report.sales', 'Sales & Cash Report', 'fa-chart-line'],
            ['report.osac', 'Monthly Sales Report', 'fa-file-alt'],
            ['report.inventory', 'Inventory Report', 'fa-boxes'],
            ['report.weekly', 'Weekly Inventory', 'fa-calendar-week'],
            ['report.control', 'Inventory Control Sheet', 'fa-clipboard-list'],
        ],
    ];

    if (auth()->user()->is_admin) {
        $menu['Admin'] = [
            ['staff.index', 'Staff Accounts', 'fa-users-cog'],
            ['settings.index', 'System Settings', 'fa-cog'],
            ['backup.index', 'Backup', 'fa-database'],
        ];
    }

    $icons = [
        'Products' => 'fa-boxes',
        'Receiving' => 'fa-truck-loading',
        'Sales' => 'fa-cash-register',
        'Cash' => 'fa-wallet',
        'CSM' => 'fa-clipboard-list',
        'Reports' => 'fa-chart-line',
        'Admin' => 'fa-user-shield',
    ];

    $reportGroups = [
        'report.daily' => ['report.daily'],
        'report.sales' => [
            'report.sales',
            'report.monthly',
            'report.monthly.print',
            'report.monthly.excel',
            'report.overview.excel',
            'report.sales.print',
            'report.sales.excel',
        ],
        'report.osac' => [
            'report.osac',
            'report.osac.print',
            'report.osac.excel',
        ],
        'report.inventory' => ['report.inventory'],
        'report.weekly' => [
            'report.weekly',
            'report.weekly.print',
            'report.weekly.excel',
        ],
        'report.control' => [
            'report.control',
            'report.control.print',
            'report.control.excel',
        ],
    ];

    $moduleGroups = [
        'all.product' => [
            'all.product',
            'product.edit',
            'product.update',
            'product.opening-supplier',
            'stock.history',
        ],
        'receiving.index' => [
            'receiving.index',
            'receiving.show',
            'receiving.edit',
        ],
        'sale.index' => [
            'sale.index',
            'sale.show',
            'sale.edit',
        ],
        'ledger.index' => [
            'ledger.index',
            'ledger.show',
        ],
        'supplier.directory' => [
            'supplier.*',
            'past.*',
        ],
        'advance.index' => [
            'advance.index',
            'advance.show',
        ],
        'csm.index' => [
            'csm.index',
            'csm.create',
            'csm.store',
            'csm.show',
            'csm.edit',
            'csm.update',
            'csm.print',
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>AMAD | OSAC Inventory System</title>
    @if ($logo)
        <link rel="icon" href="{{ asset('images/da-logo.png') }}">
    @endif
    <link href="{{ asset('backend') }}/css/styles.css" rel="stylesheet">
    <link href="{{ asset('vendor/dataTables.bootstrap4.min.css') }}" rel="stylesheet">
    <link href="{{ asset('vendor/buttons.dataTables.min.css') }}" rel="stylesheet">
    <link href="{{ asset('css/amad.css') }}?v=16" rel="stylesheet">
    <script src="{{ asset('vendor/all.min.js') }}"></script>
    @include('Admin.partials.theme')
    @include('Admin.partials.print_css')
    @yield('print_page_size')
    <style>
        @media print {
            .sb-topnav, #layoutSidenav_nav, footer, .amad-foot, .no-print { display: none !important; }
            #layoutSidenav_content { margin: 0 !important; padding: 0 !important; width: 100% !important; }
            .amad-main { padding: 0 12mm !important; }
            .card { border: none !important; box-shadow: none !important; }
        }
    </style>
</head>
<body>
    <a class="amad-skip-link" href="#main-content">Skip to main content</a>
    <div class="amad-wrap">
        <aside id="layoutSidenav_nav">
            <div class="amad-brand">
                @if ($logo)
                    <img src="{{ asset('images/da-logo.png') }}" alt="AMAD logo" class="amad-logo mr-3">
                @else
                    <div class="amad-logo amad-logo-text mr-3">AMAD</div>
                @endif
                <div>
                    <b>AMAD</b>
                    <small>OSAC Inventory System</small>
                </div>
            </div>
            <nav class="amad-menu" aria-label="Main navigation">
    @foreach ($menu as $heading => $links)
        @if (count($links) === 1)
            @php
                $link = $links[0];
                $activeRoutes = $moduleGroups[$link[0]] ?? [$link[0]];
                $active = request()->routeIs(...$activeRoutes);
            @endphp

            <a href="{{ route($link[0]) }}" class="amad-link {{ $active ? 'active' : '' }}">
                <span class="ic"><i class="fas {{ $link[2] }}"></i></span>
                {{ $link[1] }}
            </a>
        @else
            @php
                $expanded = false;

                foreach ($links as $link) {
                    $activeRoutes = $reportGroups[$link[0]]
                        ?? $moduleGroups[$link[0]]
                        ?? [$link[0]];

                    if (request()->routeIs(...$activeRoutes)) {
                        $expanded = true;
                        break;
                    }
                }
            @endphp

            <details {{ $expanded ? 'open' : '' }}>
                <summary class="amad-link">
                    <span class="ic">
                        <i class="fas {{ $icons[$heading] ?? 'fa-folder' }}"></i>
                    </span>
                    {{ $heading }}
                    <span class="arrow">&#9662;</span>
                </summary>

                @foreach ($links as $link)
                    @php
                        $activeRoutes = $reportGroups[$link[0]]
                            ?? $moduleGroups[$link[0]]
                            ?? [$link[0]];

                        $active = request()->routeIs(...$activeRoutes);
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
                <div class="amad-header-navigation">
                    <button type="button" class="amad-back-button" data-fallback="{{ route('dashboard') }}" aria-label="Go back to the previous system page">
                        <i class="fas fa-arrow-left" aria-hidden="true"></i><span>Back</span>
                    </button>
                    <button type="button" class="amad-toggle" aria-label="Toggle navigation" aria-controls="layoutSidenav_nav" aria-expanded="true" onclick="document.body.classList.toggle('amad-toggled'); this.setAttribute('aria-expanded', document.body.classList.contains('amad-toggled') ? 'false' : 'true')">
                        <i class="fas fa-bars" aria-hidden="true"></i>
                    </button>
                </div>
                <div class="amad-header-actions">
                    <div class="dropdown">
                        <button type="button" class="amad-accessibility-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" aria-label="Accessibility settings">
                            <i class="fas fa-universal-access" aria-hidden="true"></i>
                            <span>Accessibility</span>
                        </button>
                        <div class="dropdown-menu dropdown-menu-right amad-accessibility-menu">
                            <h2 class="amad-accessibility-title">Accessibility settings</h2>
                            <div class="amad-text-size-control">
                                <label for="amad-text-size" class="mb-1">Text size <output id="amad-text-size-value" for="amad-text-size" aria-live="polite">100%</output></label>
                                <div class="amad-text-size-adjust">
                                    <button type="button" class="amad-size-step" data-accessibility-control data-size-step="-5" aria-label="Decrease text size">A-</button>
                                    <input type="range" id="amad-text-size" min="80" max="150" step="5" value="100" aria-label="Text size" aria-valuetext="100 percent" data-accessibility-control>
                                    <button type="button" class="amad-size-step" data-accessibility-control data-size-step="5" aria-label="Increase text size">A+</button>
                                </div>
                                <div class="amad-text-size-hints" aria-hidden="true"><span>Smaller</span><span>Larger</span></div>
                            </div>
                            <div class="form-check mb-2">
                                <input type="checkbox" class="form-check-input" id="amad-high-contrast" data-accessibility-control>
                                <label class="form-check-label" for="amad-high-contrast" data-accessibility-control>High-contrast theme</label>
                            </div>
                            <p id="amad-accessibility-status" class="small text-muted mb-0" role="status" aria-live="polite">Preferences are saved in this browser.</p>
                        </div>
                    </div>
                    <div class="amad-account-bar">
                        <div class="amad-account-info" role="group" aria-label="Signed in as {{ auth()->user()->name }}, {{ auth()->user()->is_admin ? 'Admin' : 'Staff' }}">
                            <div class="amad-avatar" aria-hidden="true">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</div>
                            <div class="amad-account-details" aria-hidden="true">
                                <span class="amad-account-name">{{ auth()->user()->name }}</span>
                                <small>{{ auth()->user()->is_admin ? 'Admin' : 'Staff' }}</small>
                            </div>
                        </div>
                        <form method="POST" action="{{ route('logout') }}" class="amad-logout-form">
                            @csrf
                            <button type="submit" class="amad-logout-button" aria-label="Logout">
                                <i class="fas fa-sign-out-alt" aria-hidden="true"></i><span>Logout</span>
                            </button>
                        </form>
                    </div>
                </div>
            </header>

            <main class="amad-main" id="main-content" tabindex="-1">
                <table class="pgt">
                    <thead class="pgh"><tr class="pgr"><td class="pgc"><div class="sp"></div></td></tr></thead>
                    <tbody class="pgb"><tr class="pgr"><td class="pgc">
                        @hasSection('own_letterhead')
                        @else
                            @include('Admin.partials.letterhead')
                        @endif
                        @yield('content')
                    </td></tr></tbody>
                    <tfoot class="pgf"><tr class="pgr"><td class="pgc"><div class="sp"></div></td></tr></tfoot>
                </table>
            </main>

            <footer class="amad-foot">
                Department of Agriculture Regional Field Office I &middot; Agribusiness and Marketing Assistance Division
            </footer>
        </div>
    </div>

    <div class="modal fade amad-action-modal" id="amad-action-modal" tabindex="-1" role="dialog" aria-labelledby="amad-action-title" aria-describedby="amad-action-message" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header border-0 pb-0">
                    <div class="amad-action-heading">
                        <span class="amad-action-icon"><i class="fas fa-exclamation-triangle" aria-hidden="true"></i></span>
                        <div>
                            <h2 class="modal-title" id="amad-action-title">Confirm action</h2>
                            <p id="amad-action-message" class="text-muted mb-0"></p>
                        </div>
                    </div>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body pt-3" id="amad-action-reason-wrap" hidden>
                    <label for="amad-action-reason" id="amad-action-reason-label">Reason</label>
                    <textarea id="amad-action-reason" class="form-control" rows="3" aria-describedby="amad-action-reason-help amad-action-reason-error"></textarea>
                    <div class="d-flex justify-content-between mt-1">
                        <small id="amad-action-reason-help" class="form-text text-muted">A short reason is required for the activity log.</small>
                        <small id="amad-action-reason-count" class="form-text text-muted"></small>
                    </div>
                    <div id="amad-action-reason-error" class="invalid-feedback">Please enter a reason to continue.</div>
                </div>
                <div class="modal-footer border-0 pt-2">
                    <button type="button" class="btn btn-light" data-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-danger" id="amad-action-confirm">Confirm</button>
                </div>
            </div>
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
    <script src="{{ asset('js/form-validation.js') }}?v=2"></script>
    <script>
        (function () {
            var root = document.documentElement;
            var sizeInput = document.getElementById('amad-text-size');
            var sizeOutput = document.getElementById('amad-text-size-value');
            var contrastToggle = document.getElementById('amad-high-contrast');
            var status = document.getElementById('amad-accessibility-status');
            var settingsMenu = document.querySelector('.amad-accessibility-menu');
            var backButton = document.querySelector('.amad-back-button');
            var sizeMin = Number(sizeInput.min);
            var sizeMax = Number(sizeInput.max);
            var sizeStep = Number(sizeInput.step);

            function announce(message) {
                status.textContent = message;
            }

            function savePreference(key, value) {
                try {
                    window.localStorage.setItem(key, value);
                    return true;
                } catch (error) {
                    console.error('Unable to save accessibility preference.', error);
                    announce('Applied for this page only; browser storage is unavailable.');
                    return false;
                }
            }

            function readPreference(key, fallback) {
                try {
                    return window.localStorage.getItem(key) || fallback;
                } catch (error) {
                    console.error('Unable to load accessibility preference.', error);
                    announce('Browser storage is unavailable; changes will apply to this page only.');
                    return fallback;
                }
            }

            function normalizeTextSize(value) {
                if (value === 'normal') {
                    return 100;
                }
                if (value === 'large') {
                    return 115;
                }
                if (value === 'extra-large') {
                    return 125;
                }
                var size = Number(value);
                if (!isFinite(size)) {
                    return 100;
                }
                size = Math.min(sizeMax, Math.max(sizeMin, size));
                return sizeMin + Math.round((size - sizeMin) / sizeStep) * sizeStep;
            }

            function setTextSize(value, persist) {
                var size = normalizeTextSize(value);
                sizeInput.value = String(size);
                sizeInput.setAttribute('aria-valuetext', size + ' percent');
                sizeOutput.textContent = size + '%';
                root.style.fontSize = size + '%';
                if (persist && savePreference('amad-accessibility-text-size', String(size))) {
                    announce('Text size preference saved.');
                }
            }

            function setHighContrast(enabled, persist) {
                root.setAttribute('data-high-contrast', enabled ? 'true' : 'false');
                contrastToggle.checked = enabled;
                if (persist && savePreference('amad-accessibility-high-contrast', enabled ? 'true' : 'false')) {
                    announce('High-contrast preference saved.');
                }
            }

            setTextSize(readPreference('amad-accessibility-text-size', '100'), false);
            setHighContrast(readPreference('amad-accessibility-high-contrast', 'false') === 'true', false);

            sizeInput.addEventListener('input', function () {
                setTextSize(sizeInput.value, false);
            });
            sizeInput.addEventListener('change', function () {
                setTextSize(sizeInput.value, true);
            });

            document.querySelectorAll('[data-size-step]').forEach(function (button) {
                button.addEventListener('click', function () {
                    setTextSize(Number(sizeInput.value) + Number(button.getAttribute('data-size-step')), true);
                });
            });

            contrastToggle.addEventListener('change', function () {
                setHighContrast(contrastToggle.checked, true);
            });

            settingsMenu.addEventListener('click', function (event) {
                if (event.target.closest('[data-accessibility-control]')) {
                    event.stopPropagation();
                }
            });

            var navigationToggle = document.querySelector('.amad-toggle');
            if (window.matchMedia('(max-width: 991px)').matches) {
                navigationToggle.setAttribute('aria-expanded', 'false');
            }

            backButton.addEventListener('click', function () {
                var referrer = document.referrer;
                var sameOrigin = referrer.indexOf(window.location.origin + '/') === 0;
                var authPage = /\/(login|logout|forgot-password|reset-password)(\/|$|\?)/.test(referrer);
                if (window.history.length > 1 && sameOrigin && !authPage) {
                    window.history.back();
                    return;
                }
                window.location.assign(backButton.getAttribute('data-fallback'));
            });
        }());
    </script>
    <script>
        (function () {
            var modal = $('#amad-action-modal');
            var title = document.getElementById('amad-action-title');
            var message = document.getElementById('amad-action-message');
            var reasonWrap = document.getElementById('amad-action-reason-wrap');
            var reasonLabel = document.getElementById('amad-action-reason-label');
            var reasonInput = document.getElementById('amad-action-reason');
            var reasonCount = document.getElementById('amad-action-reason-count');
            var confirmButton = document.getElementById('amad-action-confirm');
            var pendingForm = null;
            var triggerElement = null;

            function updateReasonCount() {
                reasonCount.textContent = reasonInput.value.length + ' / ' + reasonInput.maxLength;
            }

            document.addEventListener('submit', function (event) {
                var form = event.target;
                var actionType = form.getAttribute('data-action-type');
                if (!actionType || form.dataset.actionConfirmed === 'true') {
                    return;
                }

                event.preventDefault();
                pendingForm = form;
                triggerElement = document.activeElement;
                title.textContent = form.getAttribute('data-action-title') || 'Confirm action';
                message.textContent = form.getAttribute('data-action-message') || '';
                confirmButton.textContent = form.getAttribute('data-action-confirm') || 'Confirm';
                confirmButton.className = 'btn ' + (form.getAttribute('data-action-button') || 'btn-danger');
                reasonWrap.hidden = actionType !== 'reason';
                reasonInput.value = '';
                reasonInput.classList.remove('is-invalid');
                reasonInput.removeAttribute('aria-invalid');

                if (actionType === 'reason') {
                    var maxLength = Number(form.getAttribute('data-action-maxlength')) || 200;
                    reasonLabel.textContent = form.getAttribute('data-action-reason-label') || 'Reason';
                    reasonInput.maxLength = maxLength;
                    updateReasonCount();
                }

                modal.modal('show');
            });

            reasonInput.addEventListener('input', updateReasonCount);

            modal.on('shown.bs.modal', function () {
                if (!reasonWrap.hidden) {
                    reasonInput.focus();
                } else {
                    document.querySelector('#amad-action-modal [data-dismiss="modal"]').focus();
                }
            });

            confirmButton.addEventListener('click', function () {
                if (!pendingForm) {
                    return;
                }

                if (!reasonWrap.hidden) {
                    var fieldName = pendingForm.getAttribute('data-action-field');
                    var reasonField = pendingForm.elements[fieldName];
                    var reason = reasonInput.value.trim();

                    if (!reasonField) {
                        console.error('The action form is missing its configured reason field.');
                        reasonInput.classList.add('is-invalid');
                        reasonInput.setAttribute('aria-invalid', 'true');
                        reasonInput.focus();
                        return;
                    }
                    if (!reason) {
                        reasonInput.classList.add('is-invalid');
                        reasonInput.setAttribute('aria-invalid', 'true');
                        reasonInput.focus();
                        return;
                    }

                    reasonField.value = reason;
                }

                var form = pendingForm;
                form.dataset.actionConfirmed = 'true';
                form.requestSubmit();
                delete form.dataset.actionConfirmed;
                modal.modal('hide');
            });

            reasonInput.addEventListener('input', function () {
                if (reasonInput.value.trim()) {
                    reasonInput.classList.remove('is-invalid');
                    reasonInput.removeAttribute('aria-invalid');
                }
            });

            modal.on('hidden.bs.modal', function () {
                pendingForm = null;
                if (triggerElement && document.contains(triggerElement)) {
                    triggerElement.focus();
                }
                triggerElement = null;
            });
        }());
    </script>
    @yield('script')
    <script src="{{ asset('js/searchable-dropdowns.js') }}?v=1" defer></script>
</body>
</html>
