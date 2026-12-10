@extends('layouts.admin')

@section('title', 'Office Cases')

@section('content')
    <style>
        .case-stat-card {
            border-radius: 12px;
            border: 1px solid #ebedf3;
            background: #ffffff;
            padding: 18px 20px;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.04);
            height: 100%;
        }
        .case-stat-label {
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: #7e8299;
            margin-bottom: 6px;
        }
        .case-stat-value {
            font-size: 1.7rem;
            font-weight: 700;
            line-height: 1.2;
        }
        .service-filter-tabs .nav-link {
            border-radius: 8px;
            font-weight: 600;
            padding: 8px 14px;
        }
        #office_cases_datatable {
            width: 100% !important;
        }
        #office_cases_datatable thead th {
            padding: 11px 6px !important;
            vertical-align: middle !important;
            white-space: nowrap;
            font-size: 11.5px !important;
            font-weight: 600 !important;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        #office_cases_datatable thead th.sorting,
        #office_cases_datatable thead th.sorting_asc,
        #office_cases_datatable thead th.sorting_desc {
            padding-right: 14px !important;
        }
        #office_cases_datatable tbody td {
            padding: 6px 6px !important;
            vertical-align: middle !important;
            font-size: 12px;
            line-height: 1.2 !important;
            overflow: hidden;
        }
        @media (min-width: 992px) {
            #office_cases_datatable {
                table-layout: fixed !important;
            }
            .office-cases-table-wrap {
                overflow-x: hidden !important;
            }
        }
        #office_cases_datatable.dtr-inline.collapsed > tbody > tr[role="row"] > td.dtr-control,
        #office_cases_datatable.dtr-inline.collapsed > tbody > tr[role="row"] > th.dtr-control {
            padding-left: 30px !important;
        }
        #office_cases_datatable tbody td.child {
            padding: 10px 12px !important;
            background: #f8f9fb;
            overflow: visible !important;
            white-space: normal !important;
        }
        #office_cases_datatable ul.dtr-details {
            display: block !important;
            width: 100%;
            margin: 0;
            padding: 0;
            list-style: none;
        }
        #office_cases_datatable ul.dtr-details > li {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            padding: 7px 0 !important;
            border-bottom: 1px solid #ebedf3;
        }
        #office_cases_datatable ul.dtr-details > li:last-child {
            border-bottom: none;
        }
        #office_cases_datatable ul.dtr-details .dtr-title {
            font-weight: 700;
            color: #7e8299;
            font-size: 11px;
            text-transform: uppercase;
            white-space: nowrap;
        }
        #office_cases_datatable ul.dtr-details .dtr-data {
            text-align: right;
        }
        @media (max-width: 991px) {
            .office-cases-table-wrap {
                overflow-x: visible !important;
            }
            #office_cases_datatable thead th {
                width: auto !important;
            }
            #office_cases_datatable tbody td {
                overflow: visible !important;
            }
            .d-flex.flex-column-fluid {
                padding-top: 1.2rem !important;
            }
        }
        .case-action-btn {
            width: 32px !important;
            height: 32px !important;
            display: inline-flex !important;
            align-items: center;
            justify-content: center;
            border-radius: 7px !important;
        }
        .case-action-btn i {
            font-size: 16px !important;
        }
        .case-filter-bar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 10px;
            background: #f8f9fb;
            border: 1px solid #ebedf3;
            border-radius: 10px;
            padding: 10px 14px;
            margin-bottom: 18px;
        }
        .case-filter-item {
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .case-filter-item label {
            margin: 0;
            font-size: 11.5px;
            font-weight: 700;
            text-transform: uppercase;
            color: #7e8299;
            white-space: nowrap;
        }
        .case-filter-item select,
        .case-filter-item input[type="date"] {
            height: 34px;
            border-radius: 7px;
            border: 1px solid #e4e6ef;
            font-size: 12.5px;
            background: #ffffff;
        }
        .case-filter-item select {
            min-width: 155px;
        }
        .case-filter-item input[type="date"] {
            width: 142px;
        }
        .case-date-presets {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 6px;
        }
        .case-preset-btn {
            height: 32px;
            padding: 0 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            border: 1px solid #e4e6ef;
            background: #ffffff;
            color: #3f4254;
            cursor: pointer;
            transition: all 0.15s ease;
            white-space: nowrap;
        }
        .case-preset-btn:hover {
            border-color: #3699ff;
            color: #3699ff;
        }
        .case-preset-btn.active {
            background: #3699ff;
            border-color: #3699ff;
            color: #ffffff;
        }
        @media (max-width: 767px) {
            .case-filter-item {
                flex: 1 1 100%;
            }
            .case-filter-item select,
            .case-filter-item input[type="date"] {
                width: 100%;
                flex: 1;
            }
        }
    </style>

    <div class="content d-flex flex-column flex-column-fluid" id="kt_content">
        <div class="d-flex flex-column-fluid">
            <div class="container-fluid">

                <!-- Summary Cards -->
                <div class="row mb-6">
                    <div class="col-xl-3 col-sm-6 mb-4 mb-xl-0">
                        <div class="case-stat-card">
                            <div class="case-stat-label">Total Amount</div>
                            <div class="case-stat-value text-dark">{{ number_format($stats['total_amount'], 0) }}</div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-sm-6 mb-4 mb-xl-0">
                        <div class="case-stat-card">
                            <div class="case-stat-label">Customer Paid</div>
                            <div class="case-stat-value text-success">{{ number_format($stats['total_advance'], 0) }}</div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-sm-6 mb-4 mb-sm-0">
                        <div class="case-stat-card">
                            <div class="case-stat-label">Customer Remaining</div>
                            <div class="case-stat-value text-warning">{{ number_format($stats['total_remaining'], 0) }}</div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-sm-6">
                        <div class="case-stat-card">
                            <div class="case-stat-label">Agents Net Balance</div>
                            @php $net = $stats['agent_net']; @endphp
                            <div class="case-stat-value {{ $net >= 0 ? 'text-success' : 'text-danger' }}">
                                {{ $net > 0 ? '+' : ($net < 0 ? '-' : '') }}{{ number_format(abs($net), 0) }}
                                <span class="font-size-sm font-weight-bold">
                                    {{ $net > 0 ? 'Receivable' : ($net < 0 ? 'Payable' : 'Settled') }}
                                </span>
                            </div>
                            <div class="font-size-xs text-muted mt-1 text-nowrap">
                                Recv: <strong class="text-success">{{ number_format($stats['agent_receivable'], 0) }}</strong>
                                · Pay: <strong class="text-danger">{{ number_format($stats['agent_payable'], 0) }}</strong>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Main Card -->
                <div class="card card-custom">
                    <div class="card-header flex-wrap py-5">
                        <div class="card-title">
                            <h3 class="card-label">
                                Office Cases
                                <span class="d-block text-muted pt-1 font-size-sm">
                                    Manual tracker for Wafid Medical, NAVTTC, Tasheer &amp; Other cases
                                </span>
                            </h3>
                        </div>
                        <div class="card-toolbar">
                            <a href="{{ route('admin.office_cases.create', $activeType !== 'all' ? ['type' => $activeType] : []) }}"
                                class="btn btn-primary font-weight-bolder">
                                <i class="la la-plus"></i> Add Case
                            </a>
                        </div>
                    </div>

                    <div class="card-body">
                        @if(!empty($filterAgent))
                            <div class="alert alert-custom alert-light-primary fade show mb-5 py-3" role="alert">
                                <div class="alert-icon"><i class="flaticon-user"></i></div>
                                <div class="alert-text font-weight-bold">
                                    Showing cases assigned to: <span class="text-primary">{{ $filterAgent->name }}</span>
                                </div>
                                <div class="alert-close">
                                    <a href="{{ route('admin.office_cases.index', ['type' => $activeType]) }}"
                                        class="btn btn-sm btn-light-danger font-weight-bold">
                                        Clear Filter
                                    </a>
                                </div>
                            </div>
                        @endif

                        <!-- Service Filter Tabs -->
                        <ul class="nav nav-pills service-filter-tabs mb-4">
                            <li class="nav-item mr-2 mb-2">
                                <a class="nav-link {{ $activeType === 'all' ? 'active' : 'bg-light text-dark-75' }}"
                                    href="{{ route('admin.office_cases.index', array_filter(['type' => 'all', 'agent_id' => $filterAgent->id ?? null])) }}">
                                    All <span class="badge badge-light ml-1">{{ $totalAllCount }}</span>
                                </a>
                            </li>
                            @foreach(\App\Models\OfficeCase::SERVICE_TYPES as $typeKey => $typeLabel)
                                <li class="nav-item mr-2 mb-2">
                                    <a class="nav-link {{ $activeType === $typeKey ? 'active' : 'bg-light text-dark-75' }}"
                                        href="{{ route('admin.office_cases.index', array_filter(['type' => $typeKey, 'agent_id' => $filterAgent->id ?? null])) }}">
                                        {{ $typeLabel }}
                                        <span class="badge badge-light ml-1">{{ $typeCounts[$typeKey] ?? 0 }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>

                        <!-- Date & Agent Filters -->
                        <div class="case-filter-bar">
                            <div class="case-filter-item">
                                <label for="filterAgentSelect"><i class="la la-user mr-1"></i>Agent</label>
                                <select id="filterAgentSelect" class="form-control form-control-sm">
                                    <option value="">All Agents</option>
                                    <option value="unassigned">Unassigned</option>
                                    @foreach($agents as $agentOption)
                                        <option value="{{ $agentOption->id }}"
                                            {{ (string) ($filterAgent->id ?? '') === (string) $agentOption->id ? 'selected' : '' }}>
                                            {{ $agentOption->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="case-filter-item">
                                <label for="filterDateFrom"><i class="la la-calendar mr-1"></i>From</label>
                                <input type="date" id="filterDateFrom" class="form-control form-control-sm" title="Filter From Date">
                            </div>
                            <div class="case-filter-item">
                                <label for="filterDateTo">To</label>
                                <input type="date" id="filterDateTo" class="form-control form-control-sm" title="Filter To Date">
                            </div>
                            <div class="case-date-presets">
                                <button type="button" class="case-preset-btn" data-preset="today">Today</button>
                                <button type="button" class="case-preset-btn" data-preset="tomorrow">Tomorrow</button>
                                <button type="button" class="case-preset-btn" data-preset="yesterday">Yesterday</button>
                                <button type="button" class="case-preset-btn" data-preset="week">This Week</button>
                                <button type="button" class="case-preset-btn" data-preset="month">This Month</button>
                            </div>
                            <button type="button" id="clearCaseFiltersBtn"
                                class="btn btn-sm btn-light-danger font-weight-bold" style="display: none;">
                                <i class="la la-times"></i> Clear
                            </button>
                        </div>

                        <!-- Datatable -->
                        <div class="table-responsive office-cases-table-wrap">
                            <table class="table table-striped table-head-custom table-checkable mb-0" id="office_cases_datatable">
                                <thead class="thead-dark">
                                    <tr>
                                        <th style="width: 10%;">Service</th>
                                        <th style="width: 24%;">Client</th>
                                        <th style="width: 22%;">Center / Date</th>
                                        <th style="width: 15%;">Adv / Rem</th>
                                        <th style="width: 14%;">Assigned</th>
                                        <th style="width: 15%;">Actions</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <!-- Settle Individual Case Dues Modal -->
    <div class="modal fade" id="settleCaseModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <form id="settleCaseForm" method="POST" action="">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">Settle Case Dues — #<span id="settleCaseId"></span></h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <i aria-hidden="true" class="ki ki-close"></i>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="bg-light rounded p-3 mb-5">
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted font-size-sm">Client:</span>
                                <strong class="text-dark" id="settleCaseClient"></strong>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted font-size-sm">Assigned Agent:</span>
                                <strong class="text-primary" id="settleCaseAgent"></strong>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted font-size-sm">Total Case Dues:</span>
                                <strong class="text-dark" id="settleCaseTotal"></strong>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted font-size-sm">Already Settled:</span>
                                <strong class="text-success" id="settleCaseSettled"></strong>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span class="text-muted font-size-sm">Pending Case Dues:</span>
                                <strong id="settleCaseCurrent"></strong>
                            </div>
                        </div>

                        <div class="form-group mb-0">
                            <label id="settleAmountLabel">Settle Amount <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0.01" name="settle_amount" id="settleAmountInput"
                                class="form-control" required>
                            <small class="text-muted d-block mt-2">
                                Settling this will reduce the case dues and update the agent's balance automatically.
                            </small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary font-weight-bold" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success font-weight-bold">Confirm Settle</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Receive Client Remaining Payment Modal -->
    <div class="modal fade" id="receiveClientModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <form id="receiveClientForm" method="POST" action="">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">Receive Client Payment — #<span id="receiveClientCaseId"></span></h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <i aria-hidden="true" class="ki ki-close"></i>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="bg-light rounded p-3 mb-5">
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted font-size-sm">Client:</span>
                                <strong class="text-dark" id="receiveClientName"></strong>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted font-size-sm">Total Fee:</span>
                                <strong class="text-dark" id="receiveClientTotal"></strong>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted font-size-sm">Paid (Advance):</span>
                                <strong class="text-success" id="receiveClientPaid"></strong>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span class="text-muted font-size-sm">Remaining:</span>
                                <strong class="text-warning" id="receiveClientRemaining"></strong>
                            </div>
                        </div>

                        <div class="form-group mb-0">
                            <label>Amount Received <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0.01" name="paid_amount" id="receiveAmountInput"
                                class="form-control" required>
                            <small class="text-muted d-block mt-2">
                                This adds to Advance and reduces Remaining automatically.
                            </small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary font-weight-bold" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success font-weight-bold">Save Payment</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(document).ready(function () {
            var activeType = @json($activeType);
            var filterAgentId = @json($filterAgent->id ?? null);

            var serviceBadges = {
                wafid: { label: 'Wafid', cls: 'label-light-primary' },
                navtec: { label: 'NAVTTC', cls: 'label-light-info' },
                tasheer: { label: 'Tasheer', cls: 'label-light-success' },
                other: { label: 'Other', cls: 'label-light-warning' }
            };

            function formatWhatsappLink(phone) {
                if (!phone) return '';
                var clean = phone.replace(/\D/g, '');
                if (clean.startsWith('0')) {
                    clean = '92' + clean.substring(1);
                }
                return '<a href="https://wa.me/' + clean + '" target="_blank" class="text-success font-weight-bold">' +
                    '<i class="fab fa-whatsapp mr-1"></i>' + $('<div>').text(phone).html() + '</a>';
            }

            var table = $('#office_cases_datatable').DataTable({
                processing: true,
                serverSide: true,
                responsive: true,
                autoWidth: false,
                pageLength: 50,
                lengthMenu: [[25, 50, 100, 250], [25, 50, 100, 250]],
                searchDelay: 300,
                order: [],
                ajax: {
                    url: "{{ route('admin.office_cases.data') }}",
                    type: "GET",
                    data: function (d) {
                        d.service_type = activeType;
                        d.agent_id = $('#filterAgentSelect').val() || '';
                        d.date_from = $('#filterDateFrom').val() || '';
                        d.date_to = $('#filterDateTo').val() || '';
                    }
                },
                columns: [
                    { data: 'service_type', responsivePriority: 1 },
                    { data: 'client_name', responsivePriority: 1 },
                    { data: 'dates_html', responsivePriority: 4 },
                    { data: 'advance_amount', responsivePriority: 3 },
                    { data: 'assigned_to', responsivePriority: 5 },
                    { data: 'edit_url', orderable: false, searchable: false, responsivePriority: 2 }
                ],
                columnDefs: [
                    {
                        targets: 0,
                        render: function (data, type, row) {
                            var badge = serviceBadges[data] || { label: row.service_label, cls: 'label-light-dark' };
                            return '<span class="label label-sm font-weight-bold ' + badge.cls + ' label-inline text-nowrap">' + badge.label + '</span>';
                        }
                    },
                    {
                        targets: 1,
                        render: function (data, type, row) {
                            var name = $('<div>').text(row.client_name || '').html();
                            var passport = $('<div>').text(row.passport_no || '').html();
                            var wa = formatWhatsappLink(row.phone);
                            var sub = '<span class="text-danger font-weight-bold">' + passport + '</span>' +
                                (wa ? ' <span class="text-muted">·</span> ' + wa : '');
                            return '<div class="font-weight-bolder text-dark text-truncate" title="' + name + '">' + name + '</div>' +
                                '<div class="font-size-xs text-truncate">' + sub + '</div>';
                        }
                    },
                    {
                        targets: 2,
                        render: function (data, type, row) {
                            return '<div class="font-size-xs text-truncate">' + (row.details_html || '—') + '</div>' +
                                '<div class="font-size-xs text-truncate mt-1">' + (data || '—') + '</div>';
                        }
                    },
                    {
                        targets: 3,
                        render: function (data, type, row) {
                            if (row.raw_remaining > 0) {
                                var safeClient = $('<div>').text(row.client_name || '').html();
                                return '<div class="font-size-xs text-truncate">' +
                                    '<strong class="text-success">' + row.advance_amount + '</strong>' +
                                    ' <span class="text-muted">/</span> ' +
                                    '<a href="javascript:;" class="font-weight-bolder text-warning receive-client-btn" ' +
                                    'data-id="' + row.id + '" ' +
                                    'data-client="' + safeClient + '" ' +
                                    'data-advance="' + row.raw_advance + '" ' +
                                    'data-remaining="' + row.raw_remaining + '" ' +
                                    'title="Click to receive client remaining payment" style="text-decoration: underline;">' +
                                    row.remaining_amount + ' <i class="la la-plus-circle text-success"></i></a>' +
                                    '</div>';
                            }

                            if (row.raw_advance > 0) {
                                return '<div class="font-size-xs text-success font-weight-bold text-truncate" title="Fully Paid">' +
                                    '<i class="la la-check-circle text-success"></i> ' + row.advance_amount + ' Paid</div>';
                            }

                            return '<div class="font-size-xs text-muted">0</div>';
                        }
                    },
                    {
                        targets: 4,
                        render: function (data, type, row) {
                            if (!row.assigned_to && row.raw_total_dues <= 0) {
                                return '<span class="text-muted">—</span>';
                            }
                            var who = row.assigned_to ? $('<div>').text(row.assigned_to).html() : '<span class="text-muted">Unassigned</span>';
                            var isPayable = row.dues_type === 'payable';
                            var duesClass = isPayable ? 'text-danger' : 'text-success';
                            var duesPrefix = isPayable ? '-' : '+';
                            var duesWord = isPayable ? 'Pay' : 'Recv';
                            var duesLine = '';

                            if (row.raw_total_dues <= 0) {
                                duesLine = '<div class="font-size-xs text-muted text-truncate">0</div>';
                            } else if (row.raw_dues <= 0) {
                                duesLine = '<div class="font-size-xs text-success text-truncate" title="Original: ' + duesPrefix + row.assigned_to_dues + ' ' + duesWord + ' (Fully Paid)">' +
                                    '<i class="la la-check-circle text-success"></i> <strong>' + row.assigned_to_dues + '</strong> Paid</div>';
                            } else if (row.raw_settled_dues > 0) {
                                duesLine = '<div class="font-size-xs ' + duesClass + ' text-truncate" title="Total: ' + row.assigned_to_dues + ' | Settled: ' + row.settled_dues + ' | Pending: ' + row.pending_dues_formatted + '">' +
                                    '<strong>' + duesPrefix + row.pending_dues_formatted + '</strong> ' + duesWord +
                                    ' <span class="text-muted">(' + row.settled_dues + '/' + row.assigned_to_dues + ')</span></div>';
                            } else {
                                duesLine = '<div class="font-size-xs ' + duesClass + ' text-truncate"><strong>' + duesPrefix + row.assigned_to_dues + '</strong> ' + duesWord + '</div>';
                            }

                            return '<div class="font-weight-bold text-truncate" title="' + who + '">' + who + '</div>' + duesLine;
                        }
                    },
                    {
                        targets: 5,
                        render: function (data, type, row) {
                            var settleBtn = '';
                            if (row.raw_dues > 0 && (row.agent_id || row.assigned_to)) {
                                var safeClient = $('<div>').text(row.client_name || '').html();
                                var safeAgent = $('<div>').text(row.assigned_to || 'Unassigned').html();
                                settleBtn = '<button type="button" class="btn btn-light-success btn-icon case-action-btn settle-case-btn mr-1" ' +
                                    'data-id="' + row.id + '" ' +
                                    'data-client="' + safeClient + '" ' +
                                    'data-agent="' + safeAgent + '" ' +
                                    'data-total="' + row.raw_total_dues + '" ' +
                                    'data-settled="' + row.raw_settled_dues + '" ' +
                                    'data-dues="' + row.raw_dues + '" ' +
                                    'data-type="' + row.dues_type + '" ' +
                                    'title="Settle Case Dues">' +
                                    '<i class="la la-money"></i></button>';
                            }

                            return '<div class="d-inline-flex align-items-center flex-nowrap">' +
                                settleBtn +
                                '<a href="' + row.edit_url + '" class="btn btn-light-primary btn-icon case-action-btn mr-1" title="Edit">' +
                                '<i class="la la-edit"></i></a>' +
                                '<a href="javascript:;" class="btn btn-light-danger btn-icon case-action-btn delete-office-case" data-id="' + row.id + '" title="Delete">' +
                                '<i class="la la-trash"></i></a>' +
                                '</div>';
                        }
                    }
                ]
            });

            function formatLocalDate(d) {
                var y = d.getFullYear();
                var m = String(d.getMonth() + 1).padStart(2, '0');
                var day = String(d.getDate()).padStart(2, '0');
                return y + '-' + m + '-' + day;
            }

            function toggleClearFilterBtn() {
                var hasFilter = $('#filterAgentSelect').val() || $('#filterDateFrom').val() || $('#filterDateTo').val();
                $('#clearCaseFiltersBtn').toggle(!!hasFilter);
            }
            toggleClearFilterBtn();

            $('#filterAgentSelect').on('change', function () {
                toggleClearFilterBtn();
                table.ajax.reload();
            });

            $('#filterDateFrom, #filterDateTo').on('change', function () {
                $('.case-preset-btn').removeClass('active');
                toggleClearFilterBtn();
                table.ajax.reload();
            });

            $('.case-preset-btn').on('click', function () {
                var $btn = $(this);
                var preset = $btn.data('preset');

                if ($btn.hasClass('active')) {
                    $btn.removeClass('active');
                    $('#filterDateFrom, #filterDateTo').val('');
                    toggleClearFilterBtn();
                    table.ajax.reload();
                    return;
                }

                var now = new Date();
                var from = '', to = '';

                if (preset === 'today') {
                    from = to = formatLocalDate(now);
                } else if (preset === 'tomorrow') {
                    var tom = new Date(now);
                    tom.setDate(now.getDate() + 1);
                    from = to = formatLocalDate(tom);
                } else if (preset === 'yesterday') {
                    var yest = new Date(now);
                    yest.setDate(now.getDate() - 1);
                    from = to = formatLocalDate(yest);
                } else if (preset === 'week') {
                    var dayIdx = (now.getDay() + 6) % 7; // Monday = 0
                    var mon = new Date(now);
                    mon.setDate(now.getDate() - dayIdx);
                    var sun = new Date(mon);
                    sun.setDate(mon.getDate() + 6);
                    from = formatLocalDate(mon);
                    to = formatLocalDate(sun);
                } else if (preset === 'month') {
                    var start = new Date(now.getFullYear(), now.getMonth(), 1);
                    var end = new Date(now.getFullYear(), now.getMonth() + 1, 0);
                    from = formatLocalDate(start);
                    to = formatLocalDate(end);
                }

                $('.case-preset-btn').removeClass('active');
                $btn.addClass('active');
                $('#filterDateFrom').val(from);
                $('#filterDateTo').val(to);
                toggleClearFilterBtn();
                table.ajax.reload();
            });

            $('#clearCaseFiltersBtn').on('click', function () {
                if (filterAgentId) {
                    window.location.href = "{{ route('admin.office_cases.index', $activeType !== 'all' ? ['type' => $activeType] : []) }}";
                    return;
                }
                $('.case-preset-btn').removeClass('active');
                $('#filterAgentSelect').val('');
                $('#filterDateFrom').val('');
                $('#filterDateTo').val('');
                toggleClearFilterBtn();
                table.ajax.reload();
            });

            // Receive client remaining payment modal
            $(document).on('click', '.receive-client-btn', function () {
                var id = $(this).data('id');
                var adv = parseFloat($(this).data('advance')) || 0;
                var rem = parseFloat($(this).data('remaining')) || 0;

                $('#receiveClientCaseId').text(id);
                $('#receiveClientName').text($(this).data('client'));
                $('#receiveClientTotal').text((adv + rem).toLocaleString());
                $('#receiveClientPaid').text(adv.toLocaleString());
                $('#receiveClientRemaining').text(rem.toLocaleString());
                $('#receiveClientForm').attr('action', '/admin/office-cases/' + id + '/receive-payment');
                $('#receiveAmountInput').attr('max', rem).val(rem);
                $('#receiveClientModal').modal('show');
            });

            // Settle individual case dues modal
            $(document).on('click', '.settle-case-btn', function () {
                var id = $(this).data('id');
                var total = parseFloat($(this).data('total')) || 0;
                var settled = parseFloat($(this).data('settled')) || 0;
                var dues = parseFloat($(this).data('dues')) || 0;
                var type = $(this).data('type');
                var isPayable = type === 'payable';

                $('#settleCaseId').text(id);
                $('#settleCaseClient').text($(this).data('client'));
                $('#settleCaseAgent').text($(this).data('agent'));
                $('#settleCaseForm').attr('action', '/admin/office-cases/' + id + '/settle-dues');

                $('#settleCaseTotal').text((isPayable ? '-' : '+') + total.toLocaleString() + (isPayable ? ' Payable' : ' Receivable'));
                $('#settleCaseSettled').text(settled.toLocaleString());
                $('#settleCaseCurrent')
                    .attr('class', isPayable ? 'text-danger font-weight-bolder' : 'text-success font-weight-bolder')
                    .text((isPayable ? '-' : '+') + dues.toLocaleString() + (isPayable ? ' Payable' : ' Receivable'));

                $('#settleAmountLabel').html(
                    (isPayable ? 'Amount Paid to Agent' : 'Amount Received from Agent') + ' <span class="text-danger">*</span>'
                );
                $('#settleAmountInput').attr('max', dues).val(dues);
                $('#settleCaseModal').modal('show');
            });

            // Delete confirmation
            $(document).on('click', '.delete-office-case', function () {
                var id = $(this).data('id');
                Swal.fire({
                    title: 'Are you sure?',
                    text: 'This case record will be moved to trash.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, delete it!'
                }).then(function (result) {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: '/admin/office-cases/' + id,
                            type: 'DELETE',
                            data: { _token: $('meta[name="csrf-token"]').attr('content') },
                            success: function () {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Deleted!',
                                    text: 'Office case deleted successfully.',
                                    timer: 1500,
                                    showConfirmButton: false
                                });
                                table.ajax.reload(null, false);
                            }
                        });
                    }
                });
            });
        });
    </script>

    @if(session('success'))
        <script>
            Swal.fire({
                icon: 'success',
                title: 'Success!',
                text: "{{ session('success') }}",
                timer: 2000,
                showConfirmButton: false,
                position: 'center'
            });
        </script>
    @endif
@endpush
