@php
    $selectedType = old('service_type', $officeCase->service_type ?? 'wafid');
@endphp

<style>
    .service-pill-group {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
    }

    .service-pill-option {
        position: relative;
        flex: 1 1 140px;
        margin: 0;
        cursor: pointer;
    }

    .service-pill-option input[type="radio"] {
        position: absolute;
        opacity: 0;
        pointer-events: none;
    }

    .service-pill-card {
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 12px 16px;
        border-radius: 10px;
        border: 1.5px solid #e4e6ef;
        background: #f8f9fc;
        font-weight: 600;
        color: #5e6278;
        transition: all 0.2s ease;
        text-align: center;
    }

    .service-pill-option input[type="radio"]:checked+.service-pill-card {
        border-color: #3699FF;
        background: rgba(54, 153, 255, 0.10);
        color: #187de4;
        box-shadow: 0 3px 10px rgba(54, 153, 255, 0.16);
    }

    .photo-preview-thumb {
        width: 72px;
        height: 72px;
        object-fit: cover;
        border-radius: 8px;
        border: 1px solid #e4e6ef;
    }
</style>

@if ($errors->any())
    <div class="alert alert-custom alert-light-danger fade show mb-6" role="alert">
        <div class="alert-icon"><i class="flaticon-warning"></i></div>
        <div class="alert-text">
            <strong>Please fix the following errors:</strong>
            <ul class="mb-0 mt-1 pl-4">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
@endif

<!-- 1. Service Type Selector (only shown on Create) -->
@if(!$officeCase->exists)
    <div class="form-group mb-7">
        <label class="font-weight-bold text-dark mb-3 d-block">
            Service Type <span class="text-danger">*</span>
        </label>
        <div class="service-pill-group">
            @foreach(\App\Models\OfficeCase::SERVICE_TYPES as $typeKey => $typeLabel)
                <label class="service-pill-option">
                    <input type="radio" name="service_type" value="{{ $typeKey }}" {{ $selectedType === $typeKey ? 'checked' : '' }} required>
                    <span class="service-pill-card">{{ $typeLabel }}</span>
                </label>
            @endforeach
        </div>
    </div>

    <hr class="my-6">
@else
    <input type="hidden" name="service_type" value="{{ $selectedType }}">
@endif

<!-- 2. Client Basic Details (Shared) -->
<h5 class="font-weight-bold text-dark mb-4">Client Details</h5>
<div class="form-group row">
    <div class="col-lg-4 mb-3 mb-lg-0">
        <label>Client Name <span class="text-danger">*</span></label>
        <input type="text" name="client_name" class="form-control"
            value="{{ old('client_name', $officeCase->client_name) }}" placeholder="Enter full name" required>
    </div>

    <div class="col-lg-4 mb-3 mb-lg-0">
        <label>Passport No <span class="text-danger">*</span></label>
        <input type="text" name="passport_no" class="form-control text-uppercase"
            value="{{ old('passport_no', $officeCase->passport_no) }}" placeholder="e.g. AB1234567" required>
    </div>

    <div class="col-lg-4">
        <label>Phone Number</label>
        <input type="text" name="phone" class="form-control" value="{{ old('phone', $officeCase->phone) }}"
            placeholder="03xx xxxxxxx">
    </div>
</div>

<!-- 3A. Wafid Medical Specific Fields -->
<div class="service-section mt-6" data-service="wafid">
    <hr class="my-6">
    <h5 class="font-weight-bold text-primary mb-4">Wafid Medical Details</h5>
    <div class="form-group row">
        <div class="col-lg-4 mb-3 mb-lg-0">
            <label>Lab Name</label>
            <input type="text" name="lab_name" list="medicalCentersList" class="form-control"
                value="{{ old('lab_name', $officeCase->lab_name) }}" placeholder="Select or type lab name">
            <datalist id="medicalCentersList">
                @foreach($medicalCenters as $center)
                    <option value="{{ $center }}">
                @endforeach
            </datalist>
        </div>

        <div class="col-lg-4 mb-3 mb-lg-0">
            <label>Case Book Date</label>
            <input type="date" name="case_book_date" class="form-control"
                value="{{ old('case_book_date', optional($officeCase->case_book_date)->format('Y-m-d')) }}">
        </div>

        <div class="col-lg-4">
            <label>Repeat Date</label>
            <input type="date" name="repeat_date" class="form-control"
                value="{{ old('repeat_date', optional($officeCase->repeat_date)->format('Y-m-d')) }}">
        </div>
    </div>

    <div class="form-group">
        <label>Case (Manual)</label>
        <textarea name="case_details" class="form-control" rows="2"
            placeholder="Enter manual case details / medical note">{{ old('case_details', $officeCase->case_details) }}</textarea>
    </div>
</div>

<!-- 3B. NAVTTC Specific Fields -->
<div class="service-section mt-6" data-service="navtec">
    <hr class="my-6">
    <h5 class="font-weight-bold text-info mb-4">NAVTTC Details</h5>
    <div class="form-group row">
        <div class="col-lg-6 mb-3 mb-lg-0">
            <label>Trade (Occupation)</label>
            <input type="text" name="trade" class="form-control" value="{{ old('trade', $officeCase->trade) }}"
                placeholder="e.g. Electrician, Plumber, Driver">
        </div>

        <div class="col-lg-6">
            <label>Center Name</label>
            <input type="text" name="center_name" class="form-control"
                value="{{ old('center_name', $officeCase->center_name) }}" placeholder="Enter test center name">
        </div>
    </div>

    <div class="form-group row">
        <div class="col-lg-6 mb-3 mb-lg-0">
            <label>Test Date</label>
            <input type="date" name="test_date" class="form-control"
                value="{{ old('test_date', optional($officeCase->test_date)->format('Y-m-d')) }}">
        </div>

        <div class="col-lg-6">
            <label>Test Time</label>
            <input type="time" name="test_time" class="form-control"
                value="{{ old('test_time', $officeCase->test_time ? \Carbon\Carbon::parse($officeCase->test_time)->format('H:i') : '') }}">
        </div>
    </div>
</div>

<!-- 3C. Tasheer Specific Fields -->
<div class="service-section mt-6" data-service="tasheer">
    <hr class="my-6">
    <h5 class="font-weight-bold text-success mb-4">Tasheer Details</h5>
    <div class="form-group row">
        <div class="col-lg-6 mb-3 mb-lg-0">
            <label>Embassy / Consulate</label>
            <input type="text" name="embassy" class="form-control" value="{{ old('embassy', $officeCase->embassy) }}"
                placeholder="e.g. Islamabad, Karachi">
        </div>

        <div class="col-lg-6">
            <label>Etimad / Tasheer Center</label>
            <input type="text" name="center_name" class="form-control"
                value="{{ old('center_name', $officeCase->center_name) }}" placeholder="Enter center name">
        </div>
    </div>

    <div class="form-group row">
        <div class="col-lg-6 mb-3 mb-lg-0">
            <label>Appointment Date</label>
            <input type="date" name="appointment_date" class="form-control"
                value="{{ old('appointment_date', optional($officeCase->appointment_date)->format('Y-m-d')) }}">
        </div>

        <div class="col-lg-6">
            <label>Appointment Time</label>
            <input type="time" name="appointment_time" class="form-control"
                value="{{ old('appointment_time', $officeCase->appointment_time ? \Carbon\Carbon::parse($officeCase->appointment_time)->format('H:i') : '') }}">
        </div>
    </div>
</div>

<!-- 3D. Other Service Fields -->
<div class="service-section mt-6" data-service="other">
    <hr class="my-6">
    <h5 class="font-weight-bold text-warning mb-4">Other Service Details</h5>
    <div class="form-group">
        <label>Service / Case Details</label>
        <textarea name="case_details" class="form-control" rows="2"
            placeholder="Describe the service or case">{{ old('case_details', $officeCase->case_details) }}</textarea>
    </div>
</div>

<hr class="my-6">

<!-- 4. Payment & Assignment (Shared) -->
<h5 class="font-weight-bold text-dark mb-4">Payment &amp; Assignment</h5>
<div class="form-group row">
    <div class="col-lg-3 col-md-6 mb-3 mb-lg-0">
        <label>Advance Amount</label>
        <input type="number" step="0.01" min="0" name="advance_amount" class="form-control"
            value="{{ old('advance_amount', $officeCase->advance_amount ?? 0) }}">
    </div>

    <div class="col-lg-3 col-md-6 mb-3 mb-lg-0">
        <label>Remaining Amount</label>
        <input type="number" step="0.01" min="0" name="remaining_amount" class="form-control"
            value="{{ old('remaining_amount', $officeCase->remaining_amount ?? 0) }}">
    </div>

    <div class="col-lg-3 col-md-6 mb-3 mb-md-0">
        <div class="d-flex align-items-center justify-content-between mb-2">
            <label class="mb-0">Assigned To</label>
            <button type="button" class="btn btn-xs btn-light-primary font-weight-bold px-2 py-1" data-toggle="modal"
                data-target="#quickAddAgentModal" title="Add New Agent / Person">
                <i class="la la-plus"></i> Add
            </button>
        </div>
        @php
            $selectedAgentId = old('agent_id', $officeCase->agent_id);
        @endphp
        <select name="agent_id" id="agentSelect" class="form-control">
            <option value="">-- Unassigned --</option>
            @foreach($agents as $agent)
                @php
                    $baseNetDues = (float) ($agent->net_balance ?? 0);
                    if ($officeCase->exists && (int) $officeCase->agent_id === (int) $agent->id) {
                        $caseSigned = (($officeCase->dues_type ?: 'receivable') === 'payable' ? -1 : 1)
                            * $officeCase->pending_dues;
                        $baseNetDues -= $caseSigned;
                    }
                @endphp
                <option value="{{ $agent->id }}" data-net-dues="{{ $baseNetDues }}" {{ (string) $selectedAgentId === (string) $agent->id ? 'selected' : '' }}>
                    {{ $agent->name }}{{ $agent->phone ? ' (' . $agent->phone . ')' : '' }}
                </option>
            @endforeach
        </select>
        @if($officeCase->exists && !$officeCase->agent_id && $officeCase->assigned_to)
            <small class="text-muted d-block mt-1">Legacy text: {{ $officeCase->assigned_to }}</small>
        @endif
    </div>

    <div class="col-lg-3 col-md-6">
        <label>Assigned To Dues</label>
        @php
            $selectedDuesType = old('dues_type', $officeCase->dues_type ?: 'receivable');
            $duesVal = old('assigned_to_dues', $officeCase->assigned_to_dues ?? 0);
            if (is_numeric($duesVal) && floor((float) $duesVal) == (float) $duesVal) {
                $duesVal = (int) $duesVal;
            }
        @endphp
        <div class="input-group flex-nowrap">
            <input type="number" step="0.01" min="0" name="assigned_to_dues" id="assignedToDuesInput"
                class="form-control" style="flex: 1 1 auto; min-width: 0;" value="{{ $duesVal }}">
            <div class="input-group-append" style="flex: 0 0 86px;">
                <select name="dues_type" id="duesTypeSelect" class="form-control font-weight-bold px-2"
                    style="border-top-left-radius: 0; border-bottom-left-radius: 0; width: 86px; font-size: 12.5px;">
                    <option value="receivable" {{ $selectedDuesType === 'receivable' ? 'selected' : '' }}>Recv (+)
                    </option>
                    <option value="payable" {{ $selectedDuesType === 'payable' ? 'selected' : '' }}>Pay (-)</option>
                </select>
            </div>
        </div>
        <small id="agentDuesSummary" class="text-muted d-block mt-1" style="display: none;"></small>
        @if($officeCase->exists && (float) $officeCase->settled_dues > 0)
            <small class="text-success font-weight-bold d-block mt-1">
                Paid: {{ number_format((float) $officeCase->settled_dues, 0) }} ·
                Left: {{ number_format($officeCase->pending_dues, 0) }}
            </small>
        @endif
    </div>
</div>

<hr class="my-6">

<!-- 5. Photos & Notes -->
<h5 class="font-weight-bold text-dark mb-4">Documents &amp; Notes</h5>
<div class="form-group row">
    <div class="col-lg-6 mb-4 mb-lg-0">
        <label>Passport Photo</label>
        <div class="d-flex align-items-center">
            @if(!empty($officeCase->passport_photo))
                <a href="{{ asset($officeCase->passport_photo) }}" target="_blank" class="mr-3">
                    <img src="{{ asset($officeCase->passport_photo) }}" alt="Passport Photo" class="photo-preview-thumb">
                </a>
            @endif
            <div class="custom-file">
                <input type="file" name="passport_photo" class="custom-file-input" id="passportPhotoInput"
                    accept="image/*">
                <label class="custom-file-label" for="passportPhotoInput">Choose passport photo...</label>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <label>Slip Photo <span class="text-muted font-size-sm">(Wafid / Optional)</span></label>
        <div class="d-flex align-items-center">
            @if(!empty($officeCase->slip_photo))
                <a href="{{ asset($officeCase->slip_photo) }}" target="_blank" class="mr-3">
                    <img src="{{ asset($officeCase->slip_photo) }}" alt="Slip Photo" class="photo-preview-thumb">
                </a>
            @endif
            <div class="custom-file">
                <input type="file" name="slip_photo" class="custom-file-input" id="slipPhotoInput" accept="image/*">
                <label class="custom-file-label" for="slipPhotoInput">Choose slip photo...</label>
            </div>
        </div>
    </div>
</div>

<div class="form-group mt-4 mb-0">
    <label>Additional Notes (Optional)</label>
    <textarea name="notes" class="form-control" rows="2"
        placeholder="Any extra remarks...">{{ old('notes', $officeCase->notes) }}</textarea>
</div>

@push('scripts')
    <!-- Quick Add Agent Modal (rendered outside main form) -->
    <div class="modal fade" id="quickAddAgentModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add Saved Person / Agent</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <i aria-hidden="true" class="ki ki-close"></i>
                    </button>
                </div>
                <div class="modal-body">
                    <div id="quickAgentError" class="alert alert-danger py-2 px-3 small" style="display:none;"></div>
                    <div class="form-group">
                        <label>Name <span class="text-danger">*</span></label>
                        <input type="text" id="quickAgentName" class="form-control" placeholder="e.g. Ali Khan">
                    </div>
                    <div class="form-group">
                        <label>Phone (Optional)</label>
                        <input type="text" id="quickAgentPhone" class="form-control" placeholder="03xx xxxxxxx">
                    </div>
                    <div class="form-group row mb-0">
                        <div class="col-6">
                            <label>Receivable (+)</label>
                            <input type="number" step="0.01" min="0" id="quickAgentReceivable" class="form-control"
                                value="0">
                        </div>
                        <div class="col-6">
                            <label>Payable (-)</label>
                            <input type="number" step="0.01" min="0" id="quickAgentPayable" class="form-control" value="0">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary font-weight-bold" data-dismiss="modal">Cancel</button>
                    <button type="button" id="saveQuickAgentBtn" class="btn btn-primary font-weight-bold">Save &amp;
                        Select</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        $(document).ready(function () {
            function toggleServiceSections() {
                var selected = $('input[name="service_type"]:checked').val()
                    || $('input[name="service_type"][type="hidden"]').val()
                    || 'wafid';

                $('.service-section').each(function () {
                    var sectionService = $(this).data('service');
                    var isMatch = (sectionService === selected);

                    $(this).toggle(isMatch);
                    // Disable inactive section inputs so shared field names (center_name, case_details) never conflict
                    $(this).find('input, textarea, select').prop('disabled', !isMatch);
                });
            }

            $('input[name="service_type"]').on('change', toggleServiceSections);
            toggleServiceSections();

            $('.custom-file-input').on('change', function () {
                var fileName = $(this).val().split('\\').pop();
                $(this).next('.custom-file-label').text(fileName || 'Choose file...');
            });

            // Initialize Select2 for Assigned To
            var $agentSelect = $('#agentSelect').select2({
                placeholder: '-- Unassigned --',
                allowClear: true,
                width: '100%'
            });

            function formatSignedDues(val) {
                if (val > 0) {
                    return '<strong class="text-success">+' + Math.abs(val).toLocaleString() + ' Recv</strong>';
                }
                if (val < 0) {
                    return '<strong class="text-danger">-' + Math.abs(val).toLocaleString() + ' Pay</strong>';
                }
                return '<strong class="text-muted">0</strong>';
            }

            var existingCaseSettled = {{ $officeCase->exists ? (float) $officeCase->settled_dues : 0 }};

            function updateAgentDuesSummary() {
                var $opt = $agentSelect.find('option:selected');
                var agentId = $agentSelect.val();
                var $summary = $('#agentDuesSummary');

                if (!agentId) {
                    $summary.hide().text('');
                    return;
                }

                var existingNet = parseFloat($opt.attr('data-net-dues')) || 0;
                var currentDues = parseFloat($('#assignedToDuesInput').val()) || 0;
                var pendingForCase = Math.max(0, currentDues - existingCaseSettled);
                var sign = ($('#duesTypeSelect').val() === 'payable') ? -1 : 1;
                var newNet = existingNet + (sign * pendingForCase);

                $summary.html(
                    'Prev: ' + formatSignedDues(existingNet) +
                    ' · New: ' + formatSignedDues(newNet)
                ).show();
            }

            $agentSelect.on('change', updateAgentDuesSummary);
            $('#assignedToDuesInput, #duesTypeSelect').on('input change', updateAgentDuesSummary);
            updateAgentDuesSummary();

            // Quick Add Agent via AJAX
            $('#saveQuickAgentBtn').on('click', function () {
                var name = $.trim($('#quickAgentName').val());
                var phone = $.trim($('#quickAgentPhone').val());
                var receivable = parseFloat($('#quickAgentReceivable').val()) || 0;
                var payable = parseFloat($('#quickAgentPayable').val()) || 0;
                var $err = $('#quickAgentError');

                if (!name) {
                    $err.text('Name is required.').show();
                    return;
                }

                $err.hide();
                var $btn = $(this).prop('disabled', true).text('Saving...');

                $.ajax({
                    url: "{{ route('admin.office_agents.quick_store') }}",
                    type: 'POST',
                    data: {
                        _token: $('meta[name="csrf-token"]').attr('content'),
                        name: name,
                        phone: phone,
                        receivable_dues: receivable,
                        payable_dues: payable
                    },
                    success: function (res) {
                        if (res.status === 'success' && res.agent) {
                            var label = res.agent.name + (res.agent.phone ? ' (' + res.agent.phone + ')' : '');
                            var newOption = new Option(label, res.agent.id, true, true);
                            $(newOption).attr('data-net-dues', res.agent.running_net_dues || 0);
                            $agentSelect.append(newOption).trigger('change');

                            $('#quickAgentName').val('');
                            $('#quickAgentPhone').val('');
                            $('#quickAgentReceivable').val('0');
                            $('#quickAgentPayable').val('0');
                            $('#quickAddAgentModal').modal('hide');
                        }
                    },
                    error: function (xhr) {
                        var msg = (xhr.responseJSON && xhr.responseJSON.message)
                            ? xhr.responseJSON.message
                            : 'Failed to save agent.';
                        $err.text(msg).show();
                    },
                    complete: function () {
                        $btn.prop('disabled', false).text('Save & Select');
                    }
                });
            });
        });
    </script>
@endpush