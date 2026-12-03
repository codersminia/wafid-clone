@extends('layouts.admin')

@section('title', 'Office Agents')

@section('content')
    <style>
        .agent-stat-card {
            border-radius: 12px;
            border: 1px solid #ebedf3;
            background: #ffffff;
            padding: 18px 20px;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.04);
            height: 100%;
        }
        .agent-stat-label {
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: #7e8299;
            margin-bottom: 6px;
        }
        .agent-stat-value {
            font-size: 1.7rem;
            font-weight: 700;
            line-height: 1.2;
        }
        #office_agents_table {
            width: 100% !important;
        }
        #office_agents_table thead th {
            padding: 11px 6px !important;
            vertical-align: middle !important;
            white-space: nowrap;
            font-size: 11.5px !important;
            font-weight: 600 !important;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        #office_agents_table thead th.sorting,
        #office_agents_table thead th.sorting_asc,
        #office_agents_table thead th.sorting_desc {
            padding-right: 14px !important;
        }
        #office_agents_table tbody td {
            padding: 6px 6px !important;
            vertical-align: middle !important;
            font-size: 12px;
            line-height: 1.2 !important;
            overflow: hidden;
        }
        .agent-action-btn {
            width: 34px !important;
            height: 34px !important;
            display: inline-flex !important;
            align-items: center;
            justify-content: center;
            border-radius: 8px !important;
        }
        .agent-action-btn i {
            font-size: 17px !important;
        }
        @media (min-width: 992px) {
            #office_agents_table {
                table-layout: fixed !important;
            }
            .office-agents-table-wrap {
                overflow-x: hidden !important;
            }
        }
        #office_agents_table.dtr-inline.collapsed > tbody > tr[role="row"] > td.dtr-control,
        #office_agents_table.dtr-inline.collapsed > tbody > tr[role="row"] > th.dtr-control {
            padding-left: 30px !important;
        }
        #office_agents_table tbody td.child {
            padding: 10px 12px !important;
            background: #f8f9fb;
            overflow: visible !important;
            white-space: normal !important;
        }
        #office_agents_table ul.dtr-details {
            display: block !important;
            width: 100%;
            margin: 0;
            padding: 0;
            list-style: none;
        }
        #office_agents_table ul.dtr-details > li {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            padding: 7px 0 !important;
            border-bottom: 1px solid #ebedf3;
        }
        #office_agents_table ul.dtr-details > li:last-child {
            border-bottom: none;
        }
        #office_agents_table ul.dtr-details .dtr-title {
            font-weight: 700;
            color: #7e8299;
            font-size: 11px;
            text-transform: uppercase;
            white-space: nowrap;
        }
        #office_agents_table ul.dtr-details .dtr-data {
            text-align: right;
        }
        @media (max-width: 991px) {
            .office-agents-table-wrap {
                overflow-x: visible !important;
            }
            #office_agents_table thead th {
                width: auto !important;
            }
            #office_agents_table tbody td {
                overflow: visible !important;
            }
            .d-flex.flex-column-fluid {
                padding-top: 1.2rem !important;
            }
        }
    </style>

    <div class="content d-flex flex-column flex-column-fluid" id="kt_content">
        <div class="d-flex flex-column-fluid">
            <div class="container-fluid">

                <!-- Summary Cards -->
                <div class="row mb-6">
                    <div class="col-md-3 col-sm-6 mb-4 mb-md-0">
                        <div class="agent-stat-card">
                            <div class="agent-stat-label">Saved Agents</div>
                            <div class="agent-stat-value text-dark">{{ number_format($summary['total_agents']) }}</div>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6 mb-4 mb-md-0">
                        <div class="agent-stat-card">
                            <div class="agent-stat-label">Total Receivable (+)</div>
                            <div class="agent-stat-value text-success">{{ number_format($summary['total_receivable'], 0) }}</div>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6 mb-4 mb-sm-0">
                        <div class="agent-stat-card">
                            <div class="agent-stat-label">Total Payable (-)</div>
                            <div class="agent-stat-value text-danger">{{ number_format($summary['total_payable'], 0) }}</div>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <div class="agent-stat-card">
                            <div class="agent-stat-label">Net Balance</div>
                            @php $netTotal = $summary['net_dues']; @endphp
                            <div class="agent-stat-value {{ $netTotal >= 0 ? 'text-success' : 'text-danger' }}">
                                {{ $netTotal > 0 ? '+' : ($netTotal < 0 ? '-' : '') }}{{ number_format(abs($netTotal), 0) }}
                                <span class="font-size-sm font-weight-bold">
                                    {{ $netTotal > 0 ? 'Receivable' : ($netTotal < 0 ? 'Payable' : 'Settled') }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Main Card -->
                <div class="card card-custom">
                    <div class="card-header flex-wrap py-5">
                        <div class="card-title">
                            <h3 class="card-label">
                                Office Agents &amp; Running Dues
                                <span class="d-block text-muted pt-1 font-size-sm">
                                    Manage saved people for "Assigned To" and track their running dues across all cases
                                </span>
                            </h3>
                        </div>
                        <div class="card-toolbar">
                            <button type="button" class="btn btn-primary font-weight-bolder" id="openAddAgentModalBtn">
                                <i class="la la-plus"></i> Add Agent
                            </button>
                        </div>
                    </div>

                    <div class="card-body">
                        @if($errors->any())
                            <div class="alert alert-danger mb-5">
                                <ul class="mb-0 pl-4">
                                    @foreach($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <div class="table-responsive office-agents-table-wrap">
                            <table class="table table-striped table-head-custom mb-0" id="office_agents_table">
                                <thead class="thead-dark">
                                    <tr>
                                        <th style="width: 4%;">#</th>
                                        <th style="width: 13%;">Name</th>
                                        <th style="width: 12%;">Phone</th>
                                        <th style="width: 6%;">Cases</th>
                                        <th style="width: 11%;">Receivable</th>
                                        <th style="width: 9%;">Payable</th>
                                        <th style="width: 17%;">Net Balance</th>
                                        <th style="width: 10%;">Notes</th>
                                        <th style="width: 18%;">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($agents as $agent)
                                        @php
                                            $cleanPhone = $agent->phone ? preg_replace('/\D/', '', $agent->phone) : '';
                                            if ($cleanPhone && str_starts_with($cleanPhone, '0')) {
                                                $cleanPhone = '92' . substr($cleanPhone, 1);
                                            }
                                        @endphp
                                        <tr>
                                            <td>{{ $agent->id }}</td>
                                            <td class="font-weight-bolder text-dark">{{ $agent->name }}</td>
                                            <td>
                                                @if($agent->phone)
                                                    <a href="https://wa.me/{{ $cleanPhone }}" target="_blank"
                                                        class="text-success font-weight-bold">
                                                        <i class="fab fa-whatsapp mr-1"></i>{{ $agent->phone }}
                                                    </a>
                                                @else
                                                    <span class="text-muted">—</span>
                                                @endif
                                            </td>
                                            <td>
                                                <span class="label label-lg label-light-primary label-inline font-weight-bold">
                                                    {{ $agent->cases_count }}
                                                </span>
                                            </td>
                                            <td class="font-weight-bold text-success">
                                                {{ number_format($agent->receivable_dues, 0) }}
                                            </td>
                                            <td class="font-weight-bold text-danger">
                                                {{ number_format($agent->payable_dues, 0) }}
                                            </td>
                                            <td>
                                                @php $agentNet = (float) $agent->net_balance; @endphp
                                                @if($agentNet > 0)
                                                    <span class="label label-lg label-light-success label-inline font-weight-bold text-nowrap">
                                                        +{{ number_format($agentNet, 0) }} Receivable
                                                    </span>
                                                @elseif($agentNet < 0)
                                                    <span class="label label-lg label-light-danger label-inline font-weight-bold text-nowrap">
                                                        -{{ number_format(abs($agentNet), 0) }} Payable
                                                    </span>
                                                @else
                                                    <span class="label label-lg label-light label-inline font-weight-bold text-muted text-nowrap">
                                                        0 Settled
                                                    </span>
                                                @endif
                                            </td>
                                            <td class="text-muted text-truncate" title="{{ $agent->notes }}">{{ $agent->notes ?: '—' }}</td>
                                            <td>
                                                <div class="d-inline-flex align-items-center flex-nowrap">
                                                    <button type="button"
                                                        class="btn btn-light-success btn-icon agent-action-btn adjust-balance-btn mr-1"
                                                        data-id="{{ $agent->id }}"
                                                        data-name="{{ $agent->name }}"
                                                        data-receivable="{{ (float) $agent->receivable_dues }}"
                                                        data-payable="{{ (float) $agent->payable_dues }}"
                                                        data-net="{{ (float) $agent->net_balance }}"
                                                        title="Pay / Add Balance">
                                                        <i class="la la-money"></i>
                                                    </button>
                                                    <a href="{{ route('admin.office_cases.index', ['agent_id' => $agent->id]) }}"
                                                        class="btn btn-light-info btn-icon agent-action-btn mr-1" title="View Cases">
                                                        <i class="la la-folder-open"></i>
                                                    </a>
                                                    <button type="button"
                                                        class="btn btn-light-primary btn-icon agent-action-btn edit-agent-btn mr-1"
                                                        data-id="{{ $agent->id }}"
                                                        data-name="{{ $agent->name }}"
                                                        data-phone="{{ $agent->phone }}"
                                                        data-notes="{{ $agent->notes }}"
                                                        data-receivable="{{ (float) $agent->receivable_dues }}"
                                                        data-payable="{{ (float) $agent->payable_dues }}"
                                                        title="Edit">
                                                        <i class="la la-edit"></i>
                                                    </button>
                                                    <button type="button"
                                                        class="btn btn-light-danger btn-icon agent-action-btn delete-agent-btn"
                                                        data-id="{{ $agent->id }}"
                                                        title="Delete">
                                                        <i class="la la-trash"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="9" class="text-center text-muted py-8">
                                                No saved people/agents yet. Click <strong>Add Agent</strong> to create one.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <!-- Add / Edit Agent Modal -->
    <div class="modal fade" id="agentFormModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <form id="agentModalForm" method="POST" action="{{ route('admin.office_agents.store') }}">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title" id="agentModalTitle">Add Agent</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <i aria-hidden="true" class="ki ki-close"></i>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <label>Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="agentModalName" class="form-control"
                                placeholder="Enter person / agent name" required>
                        </div>
                        <div class="form-group">
                            <label>Phone (Optional)</label>
                            <input type="text" name="phone" id="agentModalPhone" class="form-control"
                                placeholder="03xx xxxxxxx">
                        </div>
                        <div class="form-group row" id="agentOpeningBalanceRow">
                            <div class="col-6">
                                <label>Receivable (+)</label>
                                <input type="number" step="0.01" min="0" name="receivable_dues" id="agentModalReceivable"
                                    class="form-control" value="0">
                            </div>
                            <div class="col-6">
                                <label>Payable (-)</label>
                                <input type="number" step="0.01" min="0" name="payable_dues" id="agentModalPayable"
                                    class="form-control" value="0">
                            </div>
                        </div>
                        <div class="form-group mb-0">
                            <label>Notes (Optional)</label>
                            <textarea name="notes" id="agentModalNotes" class="form-control" rows="2"
                                placeholder="Optional remarks..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary font-weight-bold" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary font-weight-bold" id="agentModalSubmitBtn">Save</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Pay / Add Balance Modal -->
    <div class="modal fade" id="adjustBalanceModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <form id="adjustBalanceForm" method="POST" action="">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">Pay / Add Balance — <span id="adjustAgentName" class="text-primary"></span></h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <i aria-hidden="true" class="ki ki-close"></i>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="bg-light rounded p-3 mb-5 d-flex justify-content-between text-center">
                            <div>
                                <div class="text-muted font-size-xs font-weight-bold">RECEIVABLE</div>
                                <div class="font-weight-bolder text-success" id="adjustCurrentRecv">0</div>
                            </div>
                            <div>
                                <div class="text-muted font-size-xs font-weight-bold">PAYABLE</div>
                                <div class="font-weight-bolder text-danger" id="adjustCurrentPay">0</div>
                            </div>
                            <div>
                                <div class="text-muted font-size-xs font-weight-bold">NET BALANCE</div>
                                <div class="font-weight-bolder" id="adjustCurrentNet">0</div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Transaction Type <span class="text-danger">*</span></label>
                            <select name="action_type" id="adjustActionType" class="form-control" required>
                                <option value="received_from_agent">Received from Agent (Cash In)</option>
                                <option value="paid_to_agent">Paid to Agent (Cash Out)</option>
                            </select>
                        </div>

                        <div class="form-group mb-0">
                            <label>Amount <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0.01" name="amount" id="adjustAmountInput"
                                class="form-control" placeholder="Enter amount" required>
                            <small id="adjustPreviewText" class="text-muted d-block mt-2"></small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary font-weight-bold" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success font-weight-bold">Update Balance</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(document).ready(function () {
            @if($agents->count() > 0)
                $('#office_agents_table').DataTable({
                    responsive: true,
                    autoWidth: false,
                    pageLength: 50,
                    lengthMenu: [[25, 50, 100, 250], [25, 50, 100, 250]],
                    order: [[1, 'asc']],
                    columnDefs: [
                        { targets: 0, responsivePriority: 8 },
                        { targets: 1, responsivePriority: 1 },
                        { targets: 2, responsivePriority: 4 },
                        { targets: 3, responsivePriority: 5 },
                        { targets: 4, responsivePriority: 6 },
                        { targets: 5, responsivePriority: 7 },
                        { targets: 6, responsivePriority: 2 },
                        { targets: 7, responsivePriority: 9 },
                        { targets: 8, orderable: false, searchable: false, responsivePriority: 3 }
                    ]
                });
            @endif

            $('#openAddAgentModalBtn').on('click', function () {
                $('#agentModalTitle').text('Add Agent');
                $('#agentModalForm').attr('action', "{{ route('admin.office_agents.store') }}");
                $('#agentModalName').val('');
                $('#agentModalPhone').val('');
                $('#agentModalReceivable').val('0').prop('disabled', false);
                $('#agentModalPayable').val('0').prop('disabled', false);
                $('#agentOpeningBalanceRow').show();
                $('#agentModalNotes').val('');
                $('#agentModalSubmitBtn').text('Save Agent');
                $('#agentFormModal').modal('show');
            });

            $(document).on('click', '.edit-agent-btn', function () {
                var id = $(this).data('id');
                $('#agentModalTitle').text('Edit Agent');
                $('#agentModalForm').attr('action', '/admin/office-agents/' + id + '/update');
                $('#agentModalName').val($(this).data('name'));
                $('#agentModalPhone').val($(this).data('phone') || '');
                $('#agentModalReceivable, #agentModalPayable').prop('disabled', true);
                $('#agentOpeningBalanceRow').hide();
                $('#agentModalNotes').val($(this).data('notes') || '');
                $('#agentModalSubmitBtn').text('Update Agent');
                $('#agentFormModal').modal('show');
            });

            var currentAdjustNet = 0;

            function updateAdjustPreview() {
                var amt = parseFloat($('#adjustAmountInput').val()) || 0;
                var type = $('#adjustActionType').val();
                var $preview = $('#adjustPreviewText');

                if (amt <= 0) {
                    $preview.text('');
                    return;
                }

                var newNet = type === 'received_from_agent'
                    ? (currentAdjustNet - amt)
                    : (currentAdjustNet + amt);

                if (newNet > 0) {
                    $preview.html('New Net Balance: <strong class="text-success">+' + newNet.toLocaleString() + ' Receivable</strong>');
                } else if (newNet < 0) {
                    $preview.html('New Net Balance: <strong class="text-danger">-' + Math.abs(newNet).toLocaleString() + ' Payable</strong>');
                } else {
                    $preview.html('New Net Balance: <strong class="text-muted">0 Settled</strong>');
                }
            }

            $(document).on('click', '.adjust-balance-btn', function () {
                var id = $(this).data('id');
                var recv = parseFloat($(this).data('receivable')) || 0;
                var pay = parseFloat($(this).data('payable')) || 0;
                var net = parseFloat($(this).data('net')) || 0;
                currentAdjustNet = net;

                $('#adjustAgentName').text($(this).data('name'));
                $('#adjustBalanceForm').attr('action', '/admin/office-agents/' + id + '/adjust-balance');
                $('#adjustCurrentRecv').text(recv.toLocaleString());
                $('#adjustCurrentPay').text(pay.toLocaleString());

                if (net > 0) {
                    $('#adjustCurrentNet').attr('class', 'font-weight-bolder text-success')
                        .text('+' + net.toLocaleString() + ' Receivable');
                    $('#adjustActionType').val('received_from_agent');
                } else if (net < 0) {
                    $('#adjustCurrentNet').attr('class', 'font-weight-bolder text-danger')
                        .text('-' + Math.abs(net).toLocaleString() + ' Payable');
                    $('#adjustActionType').val('paid_to_agent');
                } else {
                    $('#adjustCurrentNet').attr('class', 'font-weight-bolder text-muted').text('0 Settled');
                    $('#adjustActionType').val('paid_to_agent');
                }

                $('#adjustAmountInput').val('');
                $('#adjustPreviewText').text('');
                $('#adjustBalanceModal').modal('show');
            });

            $('#adjustAmountInput, #adjustActionType').on('input change', updateAdjustPreview);

            $(document).on('click', '.delete-agent-btn', function () {
                var id = $(this).data('id');
                Swal.fire({
                    title: 'Are you sure?',
                    text: 'This agent will be removed from the active list.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, delete!'
                }).then(function (result) {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: '/admin/office-agents/' + id,
                            type: 'DELETE',
                            data: { _token: $('meta[name="csrf-token"]').attr('content') },
                            success: function () {
                                location.reload();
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
