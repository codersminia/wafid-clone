@extends('layouts.admin')

@section('title', 'Personal Vault')

@section('content')
    <style>
        .vault-shell {
            max-width: 1120px;
            margin: 0 auto;
            padding-top: 12px;
        }
        @media (max-width: 991px) {
            .vault-page-pad > .d-flex.flex-column-fluid {
                padding-top: 16px !important;
            }
        }
        /* Smooth app-screen switching */
        .vault-screen {
            display: none;
        }
        .vault-screen.active {
            display: block;
            animation: vaultSlideIn 0.2s cubic-bezier(0.22, 1, 0.36, 1);
        }
        @keyframes vaultSlideIn {
            from { opacity: 0; transform: translateY(8px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .vault-feed-wrap {
            transition: opacity 0.16s ease;
        }
        .vault-feed-wrap.is-loading {
            opacity: 0.52;
            pointer-events: none;
        }

        /* Hero wallet card */
        .vault-hero {
            background: linear-gradient(135deg, #1b1e34 0%, #272d4d 60%, #1e3a5f 100%);
            border-radius: 18px;
            padding: 20px;
            color: #ffffff;
            box-shadow: 0 10px 28px rgba(24, 28, 50, 0.22);
            margin-bottom: 16px;
        }
        .vault-hero-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 14px;
        }
        .vault-hero-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: rgba(27, 197, 189, 0.2);
            color: #5ef2ea;
            border: 1px solid rgba(27, 197, 189, 0.35);
            border-radius: 20px;
            padding: 4px 10px;
            font-size: 11.5px;
            font-weight: 700;
        }
        .vault-hero-actions {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .vault-icon-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            height: 34px;
            padding: 0 12px;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.12);
            color: #ffffff !important;
            border: 1px solid rgba(255, 255, 255, 0.14);
            font-size: 12px;
            font-weight: 600;
            text-decoration: none !important;
            cursor: pointer;
        }
        .vault-icon-pill:hover {
            background: rgba(255, 255, 255, 0.2);
        }
        .vault-icon-pill-danger {
            background: rgba(246, 78, 96, 0.22);
            border-color: rgba(246, 78, 96, 0.4);
            color: #ffd0d5 !important;
        }
        .vault-balance-label {
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.7px;
            color: rgba(255, 255, 255, 0.68);
            font-weight: 600;
        }
        .vault-balance-amount {
            font-size: 2.15rem;
            font-weight: 800;
            line-height: 1.15;
            margin: 4px 0 14px;
        }
        .vault-kpi-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 10px;
        }
        .vault-kpi-box {
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            padding: 10px 12px;
        }
        .vault-kpi-box .kpi-lbl {
            font-size: 11px;
            color: rgba(255, 255, 255, 0.65);
            font-weight: 600;
            margin-bottom: 3px;
        }
        .vault-kpi-box .kpi-val {
            font-size: 1.05rem;
            font-weight: 700;
            color: #ffffff;
        }
        @media (max-width: 767px) {
            .vault-kpi-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
            .vault-balance-amount {
                font-size: 1.85rem;
            }
        }

        /* Swipeable tabs */
        .vault-tabs-scroll {
            display: flex;
            align-items: center;
            gap: 8px;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            padding-bottom: 4px;
            margin-bottom: 12px;
            scrollbar-width: none;
        }
        .vault-tabs-scroll::-webkit-scrollbar {
            display: none;
        }
        .vault-tab-pill {
            flex: 0 0 auto;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 14px;
            border-radius: 22px;
            font-size: 13px;
            font-weight: 600;
            background: #ffffff;
            color: #3f4254;
            border: 1px solid #e4e6ef;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .vault-tab-pill .tab-cnt {
            background: #f3f6f9;
            color: #5e6278;
            font-size: 11px;
            font-weight: 700;
            padding: 1px 7px;
            border-radius: 12px;
        }
        .vault-tab-pill.active {
            background: #3699ff;
            border-color: #3699ff;
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(54, 153, 255, 0.25);
        }
        .vault-tab-pill.active .tab-cnt {
            background: rgba(255, 255, 255, 0.24);
            color: #ffffff;
        }

        /* Search & period bar */
        .vault-toolbar-card {
            background: #ffffff;
            border: 1px solid #ebedf3;
            border-radius: 14px;
            padding: 12px 14px;
            margin-bottom: 14px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.03);
        }
        .vault-search-row {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }
        .vault-search-input-wrap {
            position: relative;
            flex: 1 1 220px;
        }
        .vault-search-input-wrap i {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #7e8299;
            font-size: 16px;
        }
        .vault-search-input {
            padding-left: 36px !important;
            border-radius: 10px !important;
            height: 40px !important;
            font-size: 15px !important;
            background: #f8f9fb !important;
            border: 1px solid #e4e6ef !important;
        }
        .vault-period-pills {
            display: flex;
            align-items: center;
            gap: 6px;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }
        .vault-period-btn {
            flex: 0 0 auto;
            height: 36px;
            padding: 0 12px;
            border-radius: 10px;
            font-size: 12.5px;
            font-weight: 600;
            border: 1px solid #e4e6ef;
            background: #ffffff;
            color: #3f4254;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            transition: all 0.15s ease;
        }
        .vault-period-btn.active {
            background: #181c32;
            border-color: #181c32;
            color: #ffffff;
        }

        /* Mobile App Feed Cards */
        .vault-mobile-card {
            background: #ffffff;
            border: 1px solid #ebedf3;
            border-radius: 14px;
            padding: 14px;
            margin-bottom: 10px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.03);
        }
        .vault-tx-icon {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            font-size: 20px;
        }
        .vault-tx-icon.expense { background: #ffe2e5; color: #f64e60; }
        .vault-tx-icon.income { background: #c9f7f5; color: #1bc5bd; }
        .vault-tx-icon.receivable { background: #e1f0ff; color: #3699ff; }
        .vault-tx-icon.payable { background: #fff4de; color: #ffa800; }

        .vault-mobile-actions {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin-top: 10px;
            padding-top: 10px;
            border-top: 1px dashed #ebedf3;
        }
        .vault-tap-btn {
            min-height: 34px;
            padding: 4px 11px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            text-decoration: none !important;
            cursor: pointer;
        }

        /* Amount Column & Status Badges */
        .vault-amount-cell {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 4px;
        }
        .vault-amount-cell.is-right {
            align-items: flex-end;
        }
        .vault-amount-val {
            font-size: 1.08rem;
            font-weight: 800;
            line-height: 1.25;
            font-variant-numeric: tabular-nums;
            letter-spacing: -0.01em;
        }
        .vault-amount-meta {
            display: inline-flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 5px;
        }
        .vault-amount-cell.is-right .vault-amount-meta {
            justify-content: flex-end;
        }
        .vault-status-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 2px 9px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
            line-height: 1.45;
            letter-spacing: 0.01em;
        }
        .vault-status-pill .status-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            flex-shrink: 0;
        }
        .vault-status-pill.is-settled {
            background: #e8fff3;
            color: #0bb783;
            border: 1px solid rgba(11, 183, 131, 0.25);
        }
        .vault-status-pill.is-settled .status-dot {
            background: #0bb783;
        }
        .vault-status-pill.is-partial {
            background: #fff8dd;
            color: #d97706;
            border: 1px solid rgba(255, 168, 0, 0.32);
        }
        .vault-status-pill.is-partial .status-dot {
            background: #f59e0b;
        }
        .vault-status-pill.is-open {
            background: #ffe2e5;
            color: #e63757;
            border: 1px solid rgba(246, 78, 96, 0.25);
        }
        .vault-status-pill.is-open .status-dot {
            background: #f64e60;
        }
        .vault-rem-pill {
            display: inline-flex;
            align-items: center;
            gap: 3px;
            padding: 2px 8px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 600;
            line-height: 1.45;
            background: #f3f6f9;
            color: #5e6278;
            border: 1px solid #e4e6ef;
            font-variant-numeric: tabular-nums;
        }

        /* Sticky Mobile Bottom Bar */
        .vault-mobile-bottom-bar {
            position: fixed;
            left: 0;
            right: 0;
            bottom: 0;
            z-index: 98;
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(10px);
            border-top: 1px solid #e4e6ef;
            padding: 10px 12px calc(10px + env(safe-area-inset-bottom, 0px));
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 8px;
            box-shadow: 0 -6px 20px rgba(0, 0, 0, 0.08);
        }
        .vault-bottom-btn {
            height: 42px;
            border-radius: 11px;
            font-size: 13px;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            cursor: pointer;
        }
        .vault-bottom-btn i,
        .vault-hero .btn i,
        .vault-icon-pill i,
        .vault-submit-btn i,
        #settleSubmitBtn i {
            color: #ffffff !important;
            opacity: 1 !important;
        }
        .vault-bottom-btn i {
            font-size: 16px !important;
        }

        /* Form, Settle & PIN Sub-screens */
        .vault-form-shell { max-width: 680px; margin: 0 auto; }
        .vault-settle-shell { max-width: 720px; margin: 0 auto; }
        .vault-topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 14px;
        }
        .vault-back-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 14px;
            border-radius: 10px;
            background: #ffffff;
            border: 1px solid #e4e6ef;
            color: #181c32;
            font-weight: 700;
            font-size: 13px;
            cursor: pointer;
        }
        .vault-type-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 8px;
            margin-bottom: 18px;
        }
        @media (max-width: 575px) {
            .vault-type-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        .vault-type-pill {
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 12px 8px;
            border-radius: 12px;
            border: 2px solid #ebedf3;
            background: #ffffff;
            cursor: pointer;
            text-align: center;
            transition: all 0.15s ease;
            margin: 0;
        }
        .vault-type-pill input {
            position: absolute;
            opacity: 0;
            pointer-events: none;
        }
        .vault-type-pill i { font-size: 20px; margin-bottom: 4px; }
        .vault-type-pill span { font-size: 12.5px; font-weight: 700; }
        .vault-type-pill.active[data-type="expense"] { border-color: #f64e60; background: #fff5f6; color: #f64e60; }
        .vault-type-pill.active[data-type="income"] { border-color: #1bc5bd; background: #edfcfb; color: #0e8a84; }
        .vault-type-pill.active[data-type="receivable"] { border-color: #3699ff; background: #eef6ff; color: #187de4; }
        .vault-type-pill.active[data-type="payable"] { border-color: #ffa800; background: #fff9eb; color: #cc8400; }

        .vault-amount-box {
            background: #f8f9fb;
            border: 1.5px solid #e4e6ef;
            border-radius: 14px;
            padding: 14px 16px;
            margin-bottom: 16px;
        }
        .vault-amount-input {
            border: 0 !important;
            background: transparent !important;
            box-shadow: none !important;
            font-size: 2rem !important;
            font-weight: 800 !important;
            padding: 0 !important;
            height: auto !important;
            color: #181c32 !important;
        }
        .vault-input-lg {
            height: 46px !important;
            border-radius: 10px !important;
            font-size: 16px !important;
        }
        .vault-cat-chip {
            display: inline-block;
            padding: 6px 12px;
            margin: 3px 5px 3px 0;
            border-radius: 18px;
            font-size: 12.5px;
            font-weight: 600;
            background: #f3f6f9;
            color: #3f4254;
            border: 1px solid #e4e6ef;
            cursor: pointer;
        }
        .vault-cat-chip.active {
            background: #e1f0ff;
            border-color: #3699ff;
            color: #187de4;
        }
        .vault-submit-btn {
            height: 48px;
            border-radius: 12px;
            font-size: 15px;
            font-weight: 700;
        }
        .settle-summary-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 8px;
            margin-bottom: 16px;
        }
        .settle-stat-box {
            background: #f8f9fb;
            border: 1px solid #ebedf3;
            border-radius: 12px;
            padding: 12px 10px;
            text-align: center;
        }
        .settle-stat-box .lbl {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            color: #7e8299;
        }
        .settle-stat-box .val {
            font-size: 1.25rem;
            font-weight: 800;
            margin-top: 2px;
        }
        .settlement-item-card {
            background: #ffffff;
            border: 1px solid #ebedf3;
            border-radius: 12px;
            padding: 12px 14px;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }
        @media (max-width: 767px) {
            .vault-page-pad { padding-bottom: 84px !important; }
        }
    </style>

    <div class="content d-flex flex-column flex-column-fluid vault-page-pad" id="kt_content">
        <div class="d-flex flex-column-fluid">
            <div class="container-fluid vault-shell px-3 px-md-6">

                @include('admin.personal_vault._screen_ledger')
                @include('admin.personal_vault._screen_form')
                @include('admin.personal_vault._screen_settle')
                @include('admin.personal_vault._screen_change_pin')

            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(document).ready(function () {
            var csrfToken = $('meta[name="csrf-token"]').attr('content');
            var routes = {
                index: @json(route('admin.personal_vault.index')),
                create: @json(route('admin.personal_vault.create')),
                store: @json(route('admin.personal_vault.store')),
                changePinForm: @json(route('admin.personal_vault.change_pin.form')),
                changePin: @json(route('admin.personal_vault.change_pin')),
                unlock: @json(route('admin.personal_vault.unlock'))
            };

            var defaultCategories = @json($defaultCategories);
            var initialPayload = @json($initialPayload);
            var initialScreen = @json($initialScreen);
            var initialEntryType = @json($initialEntryType);
            var initialEntry = @json($initialEntry);
            var todayIso = @json(now()->format('Y-m-d'));

            var state = {
                tab: initialPayload.activeTab || 'all',
                period: initialPayload.period || 'all',
                q: initialPayload.search || '',
                category: initialPayload.category || '',
                page: (initialPayload.pagination && initialPayload.pagination.current_page) || 1,
                savedCategories: initialPayload.savedCategories || [],
                currentSettleEntry: null
            };

            var searchTimer = null;
            var activeFetchController = null;

            function esc(str) {
                if (str === null || str === undefined) return '';
                return String(str)
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
            }

            function fmtNum(val) {
                return Number(val || 0).toLocaleString('en-US', { maximumFractionDigits: 0 });
            }

            function showToast(msg, icon) {
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: icon || 'success',
                    title: msg,
                    showConfirmButton: false,
                    timer: 1800,
                    timerProgressBar: true
                });
            }

            function handleAuthOrLock(status, body) {
                if (status === 423) {
                    window.location.href = (body && body.redirect) ? body.redirect : routes.unlock;
                    return true;
                }
                return false;
            }

            function extractErrors(body, fallback) {
                if (body && body.errors) {
                    var msgs = [];
                    $.each(body.errors, function (_, arr) {
                        if (arr && arr.length) msgs.push(arr[0]);
                    });
                    if (msgs.length) return msgs.join('<br>');
                }
                return (body && body.message) ? esc(body.message) : (fallback || 'Something went wrong.');
            }

            function scrollPageToTop() {
                try {
                    window.scrollTo(0, 0);
                } catch (e) {}
                document.documentElement.scrollTop = 0;
                document.body.scrollTop = 0;
                ['kt_wrapper', 'kt_content'].forEach(function (id) {
                    var el = document.getElementById(id);
                    if (el) el.scrollTop = 0;
                });
                $('.flex-root, .page').scrollTop(0);
            }

            function switchScreen(screenName, urlToPush, skipPush) {
                $('.vault-screen').removeClass('active');
                if (screenName === 'ledger') {
                    $('#vaultScreenLedger').addClass('active');
                } else if (screenName === 'create' || screenName === 'edit') {
                    $('#vaultScreenForm').addClass('active');
                } else if (screenName === 'settle') {
                    $('#vaultScreenSettle').addClass('active');
                } else if (screenName === 'change_pin') {
                    $('#vaultScreenPin').addClass('active');
                }

                if (!skipPush && urlToPush && window.history && window.history.pushState) {
                    window.history.pushState({ screen: screenName }, '', urlToPush);
                }

                scrollPageToTop();
                if (window.requestAnimationFrame) {
                    window.requestAnimationFrame(scrollPageToTop);
                }
                setTimeout(scrollPageToTop, 60);
            }

            function renderLedger(payload) {
                if (!payload) return;

                var summary = payload.summary || {};
                var wallet = Number(summary.net_wallet || 0);
                var walletSign = wallet > 0 ? '+' : (wallet < 0 ? '-' : '');
                $('#heroNetWallet')
                    .attr('class', 'vault-balance-amount ' + (wallet < 0 ? 'text-danger' : 'text-white'))
                    .text(walletSign + fmtNum(Math.abs(wallet)));

                $('#heroFilteredLabel').toggle(!!summary.is_date_filtered);
                $('#heroIncome').text('+' + fmtNum(summary.total_income));
                $('#heroExpense').text('-' + fmtNum(summary.total_expense));
                $('#heroReceivable').text(fmtNum(summary.pending_receivable));
                $('#heroPayable').text(fmtNum(summary.pending_payable));
                $('#heroMonthExpense').text(fmtNum(summary.month_expense));
                $('#heroOpenDues').text((summary.open_receivable_count || 0) + (summary.open_payable_count || 0));

                var counts = summary.counts || {};
                ['all', 'expense', 'income', 'receivable', 'payable', 'settled_dues'].forEach(function (k) {
                    $('#tabCnt_' + k).text(counts[k] || 0);
                });

                // Sync active tab & period pills
                $('#vaultTabsBar .vault-tab-pill').removeClass('active');
                $('#vaultTabsBar .vault-tab-pill[data-tab="' + state.tab + '"]').addClass('active');

                $('#vaultPeriodPills .vault-period-btn').removeClass('active');
                $('#vaultPeriodPills .vault-period-btn[data-period="' + state.period + '"]').addClass('active');

                // Sync categories dropdown
                state.savedCategories = payload.savedCategories || state.savedCategories;
                var $catSel = $('#vaultCategorySelect');
                if (state.savedCategories.length > 0) {
                    var currentCat = state.category;
                    $catSel.empty().append('<option value="">All Categories</option>');
                    state.savedCategories.forEach(function (c) {
                        var opt = $('<option>').val(c).text(c);
                        if (c === currentCat) opt.prop('selected', true);
                        $catSel.append(opt);
                    });
                    $catSel.show();
                } else {
                    $catSel.hide();
                }

                var hasFilters = !!(state.q || state.category || state.period !== 'all');
                $('#vaultResetFiltersBtn').css('display', hasFilters ? 'inline-flex' : 'none');

                // Render entries
                var entries = payload.entries || [];
                var $tbody = $('#vaultDesktopTbody').empty();
                var $mobile = $('#vaultMobileList').empty();

                if (entries.length === 0) {
                    $('#vaultEmptyState').show();
                    $('#vaultDesktopTableCard').removeClass('d-md-block').hide();
                    $('#vaultMobileList').hide();
                    $('#vaultPaginationWrap').hide();
                    return;
                }

                $('#vaultEmptyState').hide();
                $('#vaultDesktopTableCard').addClass('d-md-block').css('display', '');
                $('#vaultMobileList').show();

                var typeBadgeMap = {
                    expense: 'label-light-danger',
                    income: 'label-light-success',
                    receivable: 'label-light-primary',
                    payable: 'label-light-warning'
                };
                var typeShortMap = {
                    expense: 'Expense',
                    income: 'Income',
                    receivable: 'Receivable (+)',
                    payable: 'Payable (-)'
                };
                var iconMap = {
                    expense: 'la-arrow-down',
                    income: 'la-arrow-up',
                    receivable: 'la-hand-holding-usd',
                    payable: 'la-clock'
                };

                entries.forEach(function (e) {
                    // Desktop Row
                    var dueDateHtml = '';
                    if (e.is_due && e.due_date_fmt) {
                        dueDateHtml = '<div class="font-size-xs ' + (e.is_overdue ? 'text-danger font-weight-bold' : 'text-muted') + '">' +
                            'Due: ' + esc(e.due_date_fmt) + (e.is_overdue ? ' (Overdue)' : '') + '</div>';
                    }

                    var metaParts = [];
                    if (e.category) metaParts.push('<span class="text-primary font-weight-bold">' + esc(e.category) + '</span>');
                    if (e.payment_method) metaParts.push('<span>' + esc(e.payment_method) + '</span>');
                    var metaHtml = metaParts.length ? '<div class="font-size-xs text-muted">' + metaParts.join(' · ') + '</div>' : '';
                    var notesHtml = e.notes ? '<div class="font-size-xs text-muted font-italic">' + esc(e.notes.length > 60 ? e.notes.substring(0, 60) + '…' : e.notes) + '</div>' : '';

                    var personHtml = '<span class="text-muted">—</span>';
                    if (e.person_name || e.person_phone) {
                        personHtml = (e.person_name ? '<div class="font-weight-bold text-dark">' + esc(e.person_name) + '</div>' : '') +
                            (e.person_phone ? '<a href="https://wa.me/' + esc(e.whatsapp_phone) + '" target="_blank" class="font-size-xs text-success font-weight-bold"><i class="fab fa-whatsapp mr-1"></i>' + esc(e.person_phone) + '</a>' : '');
                    }

                    var dueBadgeHtml = '';
                    if (e.is_due) {
                        var statusCls = e.due_status === 'settled' ? 'is-settled' : (e.due_status === 'partial' ? 'is-partial' : 'is-open');
                        var statusLabel = e.due_status === 'settled' ? 'Settled' : (e.due_status === 'partial' ? 'Partial' : 'Open');
                        dueBadgeHtml = '<div class="vault-amount-meta">' +
                            '<span class="vault-status-pill ' + statusCls + '"><span class="status-dot"></span>' + statusLabel + '</span>' +
                            (e.due_status !== 'settled'
                                ? '<span class="vault-rem-pill">Rem <strong class="text-danger">' + esc(e.pending_formatted) + '</strong></span>'
                                : '') +
                            '</div>';
                    }

                    var amountHtml = '';
                    if (!e.is_due) {
                        var cls = e.entry_type === 'income' ? 'text-success' : 'text-danger';
                        var sign = e.entry_type === 'income' ? '+' : '-';
                        amountHtml = '<div class="vault-amount-cell"><span class="vault-amount-val ' + cls + '">' + sign + esc(e.amount_formatted) + '</span></div>';
                    } else {
                        var dueCls = e.entry_type === 'receivable' ? 'text-primary' : 'text-dark';
                        amountHtml = '<div class="vault-amount-cell">' +
                            '<span class="vault-amount-val ' + dueCls + '">' + esc(e.amount_formatted) + '</span>' +
                            dueBadgeHtml +
                            '</div>';
                    }

                    var desktopActions = '';
                    if (e.has_receipt) {
                        desktopActions += '<a href="' + esc(e.receipt_url) + '" target="_blank" class="btn btn-icon btn-sm btn-light-info mr-1" title="View Receipt"><i class="la la-file-image-o"></i></a>';
                    }
                    if (e.is_due) {
                        var settleCls = e.due_status === 'settled' ? 'btn-light-info' : 'btn-light-success';
                        desktopActions += '<button type="button" class="btn btn-icon btn-sm ' + settleCls + ' mr-1 js-open-settle" data-id="' + e.id + '" title="Settle Due"><i class="la la-money"></i></button>';
                    }
                    desktopActions += '<button type="button" class="btn btn-icon btn-sm btn-light-primary mr-1 js-open-edit" data-id="' + e.id + '" title="Edit"><i class="la la-edit"></i></button>';
                    desktopActions += '<button type="button" class="btn btn-icon btn-sm btn-light-danger js-delete-entry" data-id="' + e.id + '" title="Delete"><i class="la la-trash"></i></button>';

                    $tbody.append(
                        '<tr>' +
                        '<td class="pl-6 align-middle" style="white-space: nowrap;"><div class="font-weight-bold text-dark">' + esc(e.entry_date_fmt) + '</div>' + dueDateHtml + '</td>' +
                        '<td class="align-middle"><span class="label label-inline font-weight-bold ' + (typeBadgeMap[e.entry_type] || 'label-light') + '">' + esc(typeShortMap[e.entry_type] || e.entry_type_label) + '</span></td>' +
                        '<td class="align-middle"><div class="font-weight-bolder text-dark">' + esc(e.title) + '</div>' + metaHtml + notesHtml + '</td>' +
                        '<td class="align-middle">' + personHtml + '</td>' +
                        '<td class="align-middle" style="white-space: nowrap;">' + amountHtml + '</td>' +
                        '<td class="align-middle text-right pr-6" style="white-space: nowrap;">' + desktopActions + '</td>' +
                        '</tr>'
                    );

                    // Mobile Card
                    var mobileMeta = [esc(e.entry_date_fmt)];
                    if (e.category) mobileMeta.push('<span class="text-primary font-weight-bold">' + esc(e.category) + '</span>');
                    if (e.person_name) mobileMeta.push('<strong>' + esc(e.person_name) + '</strong>');

                    var mobileDueLine = (e.is_due && e.due_date_fmt)
                        ? '<div class="font-size-xs mt-1 ' + (e.is_overdue ? 'text-danger font-weight-bold' : 'text-muted') + '">Due ' + esc(e.due_date_fmt) + (e.is_overdue ? ' · Overdue' : '') + '</div>'
                        : '';
                    var mobileNotesLine = e.notes
                        ? '<div class="font-size-xs text-muted font-italic mt-1">' + esc(e.notes.length > 70 ? e.notes.substring(0, 70) + '…' : e.notes) + '</div>'
                        : '';

                    var mobileRight = '';
                    if (!e.is_due) {
                        var mCls = e.entry_type === 'income' ? 'text-success' : 'text-danger';
                        var mSign = e.entry_type === 'income' ? '+' : '-';
                        mobileRight = '<div class="vault-amount-cell is-right">' +
                            '<div class="vault-amount-val ' + mCls + '">' + mSign + esc(e.amount_formatted) + '</div>' +
                            '<div class="font-size-xs text-muted">' + esc(e.payment_method || typeShortMap[e.entry_type]) + '</div>' +
                            '</div>';
                    } else {
                        var mDueCls = e.entry_type === 'receivable' ? 'text-primary' : 'text-dark';
                        mobileRight = '<div class="vault-amount-cell is-right">' +
                            '<div class="vault-amount-val ' + mDueCls + '">' + esc(e.amount_formatted) + '</div>' +
                            dueBadgeHtml +
                            '</div>';
                    }

                    var mLeftBtns = '';
                    if (e.is_due) {
                        mLeftBtns += '<button type="button" class="vault-tap-btn border-0 ' + (e.due_status === 'settled' ? 'bg-light-info text-info' : 'bg-light-success text-success') + ' js-open-settle" data-id="' + e.id + '">' +
                            '<i class="la la-money"></i> ' + (e.due_status === 'settled' ? 'History' : 'Settle') + '</button>';
                    }
                    if (e.has_receipt) {
                        mLeftBtns += '<a href="' + esc(e.receipt_url) + '" target="_blank" class="vault-tap-btn bg-light-info text-info"><i class="la la-file-image-o"></i> Receipt</a>';
                    }
                    if (e.person_phone) {
                        mLeftBtns += '<a href="https://wa.me/' + esc(e.whatsapp_phone) + '" target="_blank" class="vault-tap-btn bg-light-success text-success"><i class="fab fa-whatsapp"></i> Chat</a>';
                    }

                    $mobile.append(
                        '<div class="vault-mobile-card">' +
                            '<div class="d-flex align-items-start justify-content-between" style="gap: 10px;">' +
                                '<div class="d-flex align-items-start" style="gap: 11px; min-width: 0; flex: 1;">' +
                                    '<div class="vault-tx-icon ' + esc(e.entry_type) + '"><i class="la ' + (iconMap[e.entry_type] || 'la-wallet') + '"></i></div>' +
                                    '<div style="min-width: 0; flex: 1;">' +
                                        '<div class="font-weight-bolder text-dark font-size-md text-truncate">' + esc(e.title) + '</div>' +
                                        '<div class="font-size-xs text-muted mt-1">' + mobileMeta.join(' · ') + '</div>' +
                                        mobileDueLine + mobileNotesLine +
                                    '</div>' +
                                '</div>' +
                                '<div class="text-right" style="flex-shrink: 0;">' + mobileRight + '</div>' +
                            '</div>' +
                            '<div class="vault-mobile-actions">' +
                                '<div class="d-flex align-items-center flex-wrap" style="gap: 6px;">' + mLeftBtns + '</div>' +
                                '<div class="d-flex align-items-center" style="gap: 6px;">' +
                                    '<button type="button" class="vault-tap-btn border-0 bg-light-primary text-primary js-open-edit" data-id="' + e.id + '"><i class="la la-edit"></i> Edit</button>' +
                                    '<button type="button" class="vault-tap-btn border-0 bg-light-danger text-danger js-delete-entry" data-id="' + e.id + '"><i class="la la-trash"></i></button>' +
                                '</div>' +
                            '</div>' +
                        '</div>'
                    );
                });

                // Render pagination
                var pg = payload.pagination || {};
                var $pgWrap = $('#vaultPaginationWrap').empty();
                if (pg.last_page > 1) {
                    var info = '<span class="text-muted font-size-sm">Showing ' + pg.from + '–' + pg.to + ' of ' + pg.total + '</span>';
                    var nav = '<div class="d-flex align-items-center" style="gap: 6px;">' +
                        '<button type="button" class="btn btn-sm btn-light font-weight-bold js-page-btn" data-page="' + (pg.current_page - 1) + '" ' + (pg.current_page <= 1 ? 'disabled' : '') + '>Prev</button>' +
                        '<span class="font-size-sm font-weight-bold px-2">Page ' + pg.current_page + ' / ' + pg.last_page + '</span>' +
                        '<button type="button" class="btn btn-sm btn-light font-weight-bold js-page-btn" data-page="' + (pg.current_page + 1) + '" ' + (pg.current_page >= pg.last_page ? 'disabled' : '') + '>Next</button>' +
                        '</div>';
                    $pgWrap.html(info + nav).show();
                } else {
                    $pgWrap.hide();
                }
            }

            function buildLedgerUrl() {
                var params = new URLSearchParams();
                if (state.tab && state.tab !== 'all') params.set('tab', state.tab);
                if (state.period && state.period !== 'all') params.set('period', state.period);
                if (state.q) params.set('q', state.q);
                if (state.category) params.set('category', state.category);
                if (state.page > 1) params.set('page', state.page);
                var qs = params.toString();
                return routes.index + (qs ? '?' + qs : '');
            }

            function fetchLedger(pushUrl) {
                if (activeFetchController) {
                    activeFetchController.abort();
                }
                activeFetchController = new AbortController();
                var url = buildLedgerUrl();
                if (pushUrl && window.history && window.history.replaceState) {
                    window.history.replaceState({ screen: 'ledger' }, '', url);
                }

                $('#vaultFeedWrap').addClass('is-loading');

                fetch(url, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                    signal: activeFetchController.signal
                })
                .then(function (r) {
                    if (r.status === 423) return r.json().then(function (b) { handleAuthOrLock(423, b); throw new Error('locked'); });
                    return r.json();
                })
                .then(function (data) {
                    renderLedger(data);
                })
                .catch(function (err) {
                    if (err.name !== 'AbortError' && err.message !== 'locked') {
                        console.error(err);
                    }
                })
                .finally(function () {
                    $('#vaultFeedWrap').removeClass('is-loading');
                });
            }

            // Form screen helpers
            function syncFormTypeUI() {
                var selected = $('input[name="entry_type"]:checked').val() || 'expense';
                $('.vault-type-pill').removeClass('active');
                $('.vault-type-pill[data-type="' + selected + '"]').addClass('active');

                var isDue = (selected === 'receivable' || selected === 'payable');
                if (isDue) {
                    $('#formDuePersonSection').show();
                    $('#formOptionalPersonWrap').hide();
                    $('#formDuePersonName').prop('disabled', false);
                    $('#formOptionalPersonName').prop('disabled', true).removeAttr('name');
                } else {
                    $('#formDuePersonSection').hide();
                    $('#formOptionalPersonWrap').show();
                    $('#formDuePersonName').prop('disabled', true);
                    $('#formOptionalPersonName').prop('disabled', false).attr('name', 'person_name');
                    $('#formDueDateInput').val('');
                }

                var list = (defaultCategories[selected] || []).slice();
                state.savedCategories.forEach(function (c) {
                    if (c && list.indexOf(c) === -1) list.push(c);
                });

                var $dl = $('#vaultCategoryList').empty();
                list.forEach(function (c) { $dl.append($('<option>').val(c)); });

                var currentCat = $('#formCategoryInput').val();
                var $chips = $('#formCategoryChips').empty();
                (defaultCategories[selected] || []).slice(0, 6).forEach(function (c) {
                    var $chip = $('<span class="vault-cat-chip">').text(c).attr('data-cat', c);
                    if (currentCat === c) $chip.addClass('active');
                    $chips.append($chip);
                });
            }

            function openCreateScreen(type, skipPush) {
                var t = type || 'expense';
                $('#vaultEntryForm')[0].reset();
                $('#formEntryId').val('');
                $('#formScreenErrors').addClass('d-none').empty();
                $('#formScreenHeading').text('New Vault Entry');
                $('#formSubmitBtn').html('<i class="la la-check-circle mr-1"></i> Save Entry');
                $('#formTopSettleBtn').hide();
                $('#formTopSpacer').show();
                $('input[name="entry_type"][value="' + t + '"]').prop('checked', true);
                $('#formDateInput').val(todayIso);
                $('#formExistingReceiptWrap').hide();
                $('#formRemoveReceiptChk').prop('checked', false);
                $('#vaultMoreDetails').removeClass('show');
                syncFormTypeUI();
                switchScreen('create', routes.create + '?type=' + encodeURIComponent(t), skipPush);
                setTimeout(function () {
                    var amtEl = document.getElementById('formAmountInput');
                    if (amtEl) {
                        try { amtEl.focus({ preventScroll: true }); } catch (err) { amtEl.focus(); }
                    }
                    scrollPageToTop();
                }, 120);
            }

            function populateEditScreen(e, skipPush) {
                $('#vaultEntryForm')[0].reset();
                $('#formScreenErrors').addClass('d-none').empty();
                $('#formEntryId').val(e.id);
                $('#formScreenHeading').text('Edit Entry');
                $('#formSubmitBtn').html('<i class="la la-save mr-1"></i> Update Entry');

                if (e.is_due) {
                    $('#formTopSettleBtn').data('id', e.id).show();
                    $('#formTopSpacer').hide();
                } else {
                    $('#formTopSettleBtn').hide();
                    $('#formTopSpacer').show();
                }

                $('input[name="entry_type"][value="' + e.entry_type + '"]').prop('checked', true);
                $('#formAmountInput').val(e.amount);
                $('#formTitleInput').val(e.title);
                $('#formDateInput').val(e.entry_date || todayIso);
                $('#formDuePersonName').val(e.person_name || '');
                $('#formOptionalPersonName').val(e.person_name || '');
                $('#formDueDateInput').val(e.due_date || '');
                $('#formCategoryInput').val(e.category || '');
                $('#formMethodSelect').val(e.payment_method || '');
                $('#formPhoneInput').val(e.person_phone || '');
                $('#formNotesInput').val(e.notes || '');
                $('#formRemoveReceiptChk').prop('checked', false);

                if (e.has_receipt && e.receipt_url) {
                    $('#formExistingReceiptLink').attr('href', e.receipt_url);
                    $('#formExistingReceiptWrap').css('display', 'flex');
                } else {
                    $('#formExistingReceiptWrap').hide();
                }

                if (e.payment_method || e.person_phone || e.notes || e.has_receipt) {
                    $('#vaultMoreDetails').addClass('show');
                } else {
                    $('#vaultMoreDetails').removeClass('show');
                }

                syncFormTypeUI();
                switchScreen('edit', e.edit_url, skipPush);
            }

            function populateSettleScreen(e, skipPush) {
                state.currentSettleEntry = e;
                $('#settleEntryId').val(e.id);
                $('#settleEditEntryBtn').data('id', e.id);
                $('#settleTypeBadge')
                    .attr('class', 'label label-inline font-weight-bold mb-2 ' + (e.entry_type === 'receivable' ? 'label-light-primary' : 'label-light-warning'))
                    .text(e.entry_type_label);
                $('#settleEntryTitle').text(e.title);
                $('#settlePersonMeta').html(e.person_name
                    ? 'Person: <strong class="text-dark">' + esc(e.person_name) + '</strong>' + (e.person_phone ? ' · ' + esc(e.person_phone) : '')
                    : '');

                $('#settleTotalAmount').text(e.amount_formatted);
                $('#settlePaidAmount').text(e.settled_formatted);
                $('#settlePendingAmount')
                    .attr('class', 'val ' + (e.pending_amount > 0 ? 'text-danger' : 'text-success'))
                    .text(e.pending_formatted);

                $('#settleErrorsBox').addClass('d-none').empty();

                if (e.pending_amount > 0) {
                    $('#settleFormWrap').show();
                    $('#settleFullyPaidNotice').addClass('d-none');
                    $('#vaultSettleForm')[0].reset();
                    $('#settleAmountInput').attr('max', e.pending_amount).val(e.pending_amount);
                    $('#settleFillFullBtn').text('(Fill Full: ' + e.pending_formatted + ')');
                    $('#settleDateInput').val(todayIso);
                } else {
                    $('#settleFormWrap').hide();
                    $('#settleFullyPaidNotice').removeClass('d-none');
                }

                var list = e.settlements || [];
                $('#settleHistoryCount').text(list.length);
                var $hist = $('#settleHistoryList').empty();
                if (!list.length) {
                    $hist.html('<div class="bg-white border rounded p-5 text-center text-muted font-size-sm" style="border-radius: 12px;">No payments recorded yet.</div>');
                } else {
                    list.forEach(function (s) {
                        var meta = [esc(s.settlement_date)];
                        if (s.payment_method) meta.push(esc(s.payment_method));
                        if (s.notes) meta.push(esc(s.notes));

                        var receiptBtn = s.has_receipt
                            ? '<a href="' + esc(s.receipt_url) + '" target="_blank" class="btn btn-sm btn-light-info font-weight-bold"><i class="la la-eye"></i> Receipt</a>'
                            : '';

                        $hist.append(
                            '<div class="settlement-item-card">' +
                                '<div>' +
                                    '<div class="font-weight-bolder text-success font-size-h6">' + esc(s.amount_formatted) + '</div>' +
                                    '<div class="font-size-xs text-muted">' + meta.join(' · ') + '</div>' +
                                '</div>' +
                                '<div class="d-flex align-items-center" style="gap: 6px;">' +
                                    receiptBtn +
                                    '<button type="button" class="btn btn-sm btn-icon btn-light-danger js-delete-settlement" data-url="' + esc(s.delete_url) + '" title="Remove Payment"><i class="la la-trash"></i></button>' +
                                '</div>' +
                            '</div>'
                        );
                    });
                }

                switchScreen('settle', e.settle_url, skipPush);
            }

            // Events: Filter Tabs, Period, Category, Live Search, Pagination
            $('#vaultTabsBar').on('click', '.vault-tab-pill', function () {
                state.tab = $(this).data('tab');
                state.page = 1;
                fetchLedger(true);
            });

            $('#vaultPeriodPills').on('click', '.vault-period-btn', function () {
                state.period = $(this).data('period');
                state.page = 1;
                fetchLedger(true);
            });

            $('#vaultCategorySelect').on('change', function () {
                state.category = $(this).val();
                state.page = 1;
                fetchLedger(true);
            });

            $('#vaultLiveSearch').val(state.q).on('input', function () {
                var val = $.trim($(this).val());
                clearTimeout(searchTimer);
                searchTimer = setTimeout(function () {
                    if (state.q !== val) {
                        state.q = val;
                        state.page = 1;
                        fetchLedger(true);
                    }
                }, 220);
            });

            $('#vaultResetFiltersBtn').on('click', function () {
                state.q = '';
                state.category = '';
                state.period = 'all';
                state.page = 1;
                $('#vaultLiveSearch').val('');
                $('#vaultCategorySelect').val('');
                fetchLedger(true);
            });

            $(document).on('click', '.js-page-btn', function () {
                var p = parseInt($(this).data('page'), 10);
                if (p > 0) {
                    state.page = p;
                    fetchLedger(true);
                    scrollPageToTop();
                }
            });

            // Events: Screen Navigation
            $(document).on('click', '.js-open-create', function () {
                openCreateScreen($(this).data('type'));
            });

            $(document).on('click', '.js-back-ledger', function () {
                switchScreen('ledger', buildLedgerUrl());
            });

            $(document).on('click', '.js-open-pin-screen', function () {
                $('#vaultChangePinForm')[0].reset();
                $('#pinErrorsBox').addClass('d-none').empty();
                switchScreen('change_pin', routes.changePinForm);
            });

            $(document).on('click', '.js-open-edit', function () {
                var id = $(this).data('id');
                fetch('/admin/personal-vault/' + id + '/edit', {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                })
                .then(function (r) {
                    if (r.status === 423) return r.json().then(function (b) { handleAuthOrLock(423, b); throw new Error('locked'); });
                    return r.json();
                })
                .then(function (res) {
                    if (res && res.entry) populateEditScreen(res.entry);
                });
            });

            $(document).on('click', '.js-open-settle, #formTopSettleBtn', function () {
                var id = $(this).data('id');
                fetch('/admin/personal-vault/' + id + '/settle', {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                })
                .then(function (r) {
                    if (r.status === 423) return r.json().then(function (b) { handleAuthOrLock(423, b); throw new Error('locked'); });
                    return r.json();
                })
                .then(function (res) {
                    if (res && res.entry) populateSettleScreen(res.entry);
                });
            });

            $('#settleEditEntryBtn').on('click', function () {
                if (state.currentSettleEntry) {
                    populateEditScreen(state.currentSettleEntry);
                }
            });

            // Form interactions
            $('input[name="entry_type"]').on('change', syncFormTypeUI);
            $('#formOptionalPersonName').on('input', function () { $('#formDuePersonName').val($(this).val()); });
            $('#formDuePersonName').on('input', function () { $('#formOptionalPersonName').val($(this).val()); });

            $(document).on('click', '.vault-cat-chip', function () {
                var cat = $(this).data('cat');
                $('#formCategoryInput').val(cat);
                $('.vault-cat-chip').removeClass('active');
                $(this).addClass('active');
                if (!$('#formTitleInput').val()) {
                    $('#formTitleInput').val(cat);
                }
            });

            // Submit Create / Update via Fetch (Zero Page Refresh)
            $('#vaultEntryForm').on('submit', function (e) {
                e.preventDefault();
                var id = $('#formEntryId').val();
                var url = id ? ('/admin/personal-vault/' + id + '/update') : routes.store;
                var fd = new FormData(this);
                var $btn = $('#formSubmitBtn').prop('disabled', true);
                var origHtml = $btn.html();
                $btn.html('<span class="spinner-border spinner-border-sm mr-2"></span> Saving...');
                $('#formScreenErrors').addClass('d-none').empty();

                fetch(url, {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                    body: fd
                })
                .then(function (r) {
                    return r.json().then(function (body) { return { ok: r.ok, status: r.status, body: body }; });
                })
                .then(function (res) {
                    if (handleAuthOrLock(res.status, res.body)) return;
                    if (!res.ok) {
                        $('#formScreenErrors').html(extractErrors(res.body, 'Could not save entry.')).removeClass('d-none');
                        return;
                    }
                    if (res.body.categories) state.savedCategories = res.body.categories;
                    switchScreen('ledger', buildLedgerUrl());
                    fetchLedger(false);
                    showToast(res.body.message || 'Saved!');
                })
                .finally(function () {
                    $btn.prop('disabled', false).html(origHtml);
                });
            });

            // Delete Entry via Fetch (Zero Page Refresh)
            $(document).on('click', '.js-delete-entry', function () {
                var id = $(this).data('id');
                Swal.fire({
                    title: 'Delete this entry?',
                    text: 'This record will be removed from your Personal Vault.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, delete'
                }).then(function (result) {
                    if (!result.isConfirmed) return;
                    fetch('/admin/personal-vault/' + id, {
                        method: 'DELETE',
                        headers: {
                            'X-CSRF-TOKEN': csrfToken,
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json'
                        }
                    })
                    .then(function (r) { return r.json().then(function (b) { return { status: r.status, body: b }; }); })
                    .then(function (res) {
                        if (handleAuthOrLock(res.status, res.body)) return;
                        fetchLedger(false);
                        showToast(res.body.message || 'Deleted');
                    });
                });
            });

            // Settle Due Submit via Fetch (Zero Page Refresh)
            $('#settleFillFullBtn').on('click', function () {
                if (state.currentSettleEntry) {
                    $('#settleAmountInput').val(state.currentSettleEntry.pending_amount);
                }
            });

            $('#vaultSettleForm').on('submit', function (e) {
                e.preventDefault();
                var entryId = $('#settleEntryId').val();
                var fd = new FormData(this);
                var $btn = $('#settleSubmitBtn').prop('disabled', true);
                var origHtml = $btn.html();
                $btn.html('<span class="spinner-border spinner-border-sm mr-2"></span> Recording...');
                $('#settleErrorsBox').addClass('d-none').empty();

                fetch('/admin/personal-vault/' + entryId + '/settle', {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                    body: fd
                })
                .then(function (r) { return r.json().then(function (b) { return { ok: r.ok, status: r.status, body: b }; }); })
                .then(function (res) {
                    if (handleAuthOrLock(res.status, res.body)) return;
                    if (!res.ok) {
                        $('#settleErrorsBox').html(extractErrors(res.body, 'Could not record payment.')).removeClass('d-none');
                        return;
                    }
                    if (res.body.entry) populateSettleScreen(res.body.entry, true);
                    fetchLedger(false);
                    showToast(res.body.message || 'Payment recorded!');
                })
                .finally(function () {
                    $btn.prop('disabled', false).html(origHtml);
                });
            });

            // Remove Settlement via Fetch
            $(document).on('click', '.js-delete-settlement', function () {
                var url = $(this).data('url');
                Swal.fire({
                    title: 'Remove this payment?',
                    text: 'Pending balance will be recalculated.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, remove'
                }).then(function (result) {
                    if (!result.isConfirmed) return;
                    fetch(url, {
                        method: 'DELETE',
                        headers: {
                            'X-CSRF-TOKEN': csrfToken,
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json'
                        }
                    })
                    .then(function (r) { return r.json().then(function (b) { return { status: r.status, body: b }; }); })
                    .then(function (res) {
                        if (handleAuthOrLock(res.status, res.body)) return;
                        if (res.body.entry) populateSettleScreen(res.body.entry, true);
                        fetchLedger(false);
                        showToast(res.body.message || 'Payment removed');
                    });
                });
            });

            // Change PIN Submit via Fetch
            $('#vaultChangePinForm').on('submit', function (e) {
                e.preventDefault();
                var fd = new FormData(this);
                var $btn = $('#pinSubmitBtn').prop('disabled', true);
                $('#pinErrorsBox').addClass('d-none').empty();

                fetch(routes.changePin, {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                    body: fd
                })
                .then(function (r) { return r.json().then(function (b) { return { ok: r.ok, status: r.status, body: b }; }); })
                .then(function (res) {
                    if (handleAuthOrLock(res.status, res.body)) return;
                    if (!res.ok) {
                        $('#pinErrorsBox').html(extractErrors(res.body, 'Could not update PIN.')).removeClass('d-none');
                        return;
                    }
                    switchScreen('ledger', buildLedgerUrl());
                    showToast(res.body.message || 'PIN updated!');
                })
                .finally(function () {
                    $btn.prop('disabled', false);
                });
            });

            // Browser Back/Forward support
            window.addEventListener('popstate', function (ev) {
                var scr = (ev.state && ev.state.screen) ? ev.state.screen : 'ledger';
                switchScreen(scr, null, true);
            });

            // Initial render
            renderLedger(initialPayload);
            if (initialScreen === 'create') {
                openCreateScreen(initialEntryType, true);
            } else if (initialScreen === 'edit' && initialEntry) {
                populateEditScreen(initialEntry, true);
            } else if (initialScreen === 'settle' && initialEntry) {
                populateSettleScreen(initialEntry, true);
            } else if (initialScreen === 'change_pin') {
                switchScreen('change_pin', null, true);
            }
        });
    </script>

    @if(session('success'))
        <script>
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: "{{ session('success') }}",
                showConfirmButton: false,
                timer: 1800
            });
        </script>
    @endif
@endpush
