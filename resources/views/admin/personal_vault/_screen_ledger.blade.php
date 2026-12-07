<div id="vaultScreenLedger" class="vault-screen {{ $initialScreen === 'ledger' ? 'active' : '' }}">
    <!-- Hero Wallet Summary -->
    <div class="vault-hero">
        <div class="vault-hero-top">
            <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                <span class="font-weight-bolder font-size-h5 text-white">Personal Vault</span>
                <span class="vault-hero-badge">
                    <i class="la la-unlock-alt" style="font-size: 14px;"></i> Unlocked
                </span>
            </div>
            <div class="vault-hero-actions">
                <button type="button" class="vault-icon-pill js-open-pin-screen" title="Change PIN">
                    <i class="la la-key"></i> <span class="d-none d-sm-inline">PIN</span>
                </button>
                <form method="POST" action="{{ route('admin.personal_vault.lock') }}" class="m-0">
                    @csrf
                    <button type="submit" class="vault-icon-pill vault-icon-pill-danger" title="Lock Vault">
                        <i class="la la-lock"></i> <span>Lock</span>
                    </button>
                </form>
            </div>
        </div>

        <div class="vault-balance-label">
            Net Wallet Balance <span id="heroFilteredLabel" style="display: none;">(Selected Period)</span>
        </div>
        <div class="vault-balance-amount text-white" id="heroNetWallet">0</div>

        <div class="vault-kpi-grid">
            <div class="vault-kpi-box">
                <div class="kpi-lbl">Income (+)</div>
                <div class="kpi-val text-success" id="heroIncome">+0</div>
            </div>
            <div class="vault-kpi-box">
                <div class="kpi-lbl">Expenses (-)</div>
                <div class="kpi-val text-danger" id="heroExpense">-0</div>
            </div>
            <div class="vault-kpi-box">
                <div class="kpi-lbl">Receivable (+)</div>
                <div class="kpi-val text-primary" id="heroReceivable">0</div>
            </div>
            <div class="vault-kpi-box">
                <div class="kpi-lbl">Payable (-)</div>
                <div class="kpi-val text-warning" id="heroPayable">0</div>
            </div>
        </div>

        <!-- Desktop Quick-Add Bar -->
        <div class="d-none d-md-flex align-items-center justify-content-between mt-5 pt-4"
            style="border-top: 1px solid rgba(255,255,255,0.12);">
            <span class="font-size-xs" style="color: rgba(255,255,255,0.65);">
                This month spent: <strong class="text-white" id="heroMonthExpense">0</strong>
                · Open dues: <strong class="text-white" id="heroOpenDues">0</strong>
            </span>
            <div class="d-flex align-items-center" style="gap: 8px;">
                <button type="button" class="btn btn-danger btn-sm font-weight-bolder px-4 js-open-create" data-type="expense">
                    <i class="la la-minus-circle"></i> Add Expense
                </button>
                <button type="button" class="btn btn-success btn-sm font-weight-bolder px-4 js-open-create" data-type="income">
                    <i class="la la-plus-circle"></i> Add Income
                </button>
                <button type="button" class="btn btn-primary btn-sm font-weight-bolder px-4 js-open-create" data-type="receivable">
                    <i class="la la-exchange"></i> Add Due
                </button>
            </div>
        </div>
    </div>

    <!-- Swipeable Tabs -->
    <div class="vault-tabs-scroll" id="vaultTabsBar">
        <button type="button" class="vault-tab-pill active" data-tab="all">
            <span>All</span> <span class="tab-cnt" id="tabCnt_all">0</span>
        </button>
        <button type="button" class="vault-tab-pill" data-tab="expense">
            <span>Expenses</span> <span class="tab-cnt" id="tabCnt_expense">0</span>
        </button>
        <button type="button" class="vault-tab-pill" data-tab="income">
            <span>Income</span> <span class="tab-cnt" id="tabCnt_income">0</span>
        </button>
        <button type="button" class="vault-tab-pill" data-tab="receivable">
            <span>Receivable (+)</span> <span class="tab-cnt" id="tabCnt_receivable">0</span>
        </button>
        <button type="button" class="vault-tab-pill" data-tab="payable">
            <span>Payable (-)</span> <span class="tab-cnt" id="tabCnt_payable">0</span>
        </button>
        <button type="button" class="vault-tab-pill" data-tab="settled_dues">
            <span>Settled</span> <span class="tab-cnt" id="tabCnt_settled_dues">0</span>
        </button>
    </div>

    <!-- Live Search & Period Filter Bar -->
    <div class="vault-toolbar-card">
        <div class="vault-search-row">
            <div class="vault-search-input-wrap">
                <i class="la la-search"></i>
                <input type="search" id="vaultLiveSearch" class="form-control vault-search-input"
                    placeholder="Search title, person, amount...">
            </div>

            <select id="vaultCategorySelect" class="form-control"
                style="width: auto; min-width: 140px; height: 40px; border-radius: 10px; display: none;">
                <option value="">All Categories</option>
            </select>

            <div class="vault-period-pills" id="vaultPeriodPills">
                <button type="button" class="vault-period-btn active" data-period="all">All Time</button>
                <button type="button" class="vault-period-btn" data-period="today">Today</button>
                <button type="button" class="vault-period-btn" data-period="week">Week</button>
                <button type="button" class="vault-period-btn" data-period="month">Month</button>
            </div>

            <button type="button" id="vaultResetFiltersBtn" class="btn btn-sm btn-light-danger font-weight-bold"
                style="height: 36px; border-radius: 10px; display: none; align-items: center;">
                <i class="la la-times"></i> Reset
            </button>
        </div>
    </div>

    <!-- Ledger Feed Container (smoothly fades during AJAX fetch) -->
    <div id="vaultFeedWrap" class="vault-feed-wrap">
        <div id="vaultEmptyState" class="card card-custom border-0 shadow-sm" style="border-radius: 16px; display: none;">
            <div class="card-body text-center py-12">
                <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-4"
                    style="width: 64px; height: 64px; background: #f3f6f9;">
                    <i class="la la-wallet text-muted" style="font-size: 32px;"></i>
                </div>
                <h5 class="font-weight-bolder text-dark mb-1">No entries found</h5>
                <p class="text-muted font-size-sm mb-5">
                    Tap below to log a personal expense, cash in, or due in seconds.
                </p>
                <div class="d-flex justify-content-center flex-wrap" style="gap: 8px;">
                    <button type="button" class="btn btn-danger font-weight-bold btn-sm px-5 js-open-create" data-type="expense">
                        <i class="la la-minus-circle"></i> Add Expense
                    </button>
                    <button type="button" class="btn btn-primary font-weight-bold btn-sm px-5 js-open-create" data-type="receivable">
                        <i class="la la-exchange"></i> Add Due
                    </button>
                </div>
            </div>
        </div>

        <!-- Desktop Table -->
        <div id="vaultDesktopTableCard" class="card card-custom border-0 shadow-sm d-none d-md-block" style="border-radius: 14px;">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th class="pl-6">Date</th>
                                <th>Type</th>
                                <th>Title &amp; Category</th>
                                <th>Person</th>
                                <th>Amount</th>
                                <th class="text-right pr-6">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="vaultDesktopTbody"></tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Mobile App Cards -->
        <div id="vaultMobileList" class="d-block d-md-none"></div>

        <!-- Smooth Pagination -->
        <div id="vaultPaginationWrap" class="mt-4 d-flex justify-content-between align-items-center flex-wrap" style="gap: 8px; display: none;"></div>
    </div>

    <!-- Mobile Sticky Bottom Bar -->
    <div class="vault-mobile-bottom-bar d-md-none">
        <button type="button" class="vault-bottom-btn btn-danger text-white border-0 js-open-create" data-type="expense">
            <i class="la la-minus-circle"></i> Expense
        </button>
        <button type="button" class="vault-bottom-btn btn-success text-white border-0 js-open-create" data-type="income">
            <i class="la la-plus-circle"></i> Income
        </button>
        <button type="button" class="vault-bottom-btn btn-primary text-white border-0 js-open-create" data-type="receivable">
            <i class="la la-exchange"></i> Due
        </button>
    </div>
</div>
