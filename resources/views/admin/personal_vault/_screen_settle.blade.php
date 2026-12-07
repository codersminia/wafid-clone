<div id="vaultScreenSettle" class="vault-screen {{ $initialScreen === 'settle' ? 'active' : '' }}">
    <div class="vault-settle-shell">
        <div class="vault-topbar">
            <button type="button" class="vault-back-btn js-back-ledger">
                <i class="la la-arrow-left"></i> Back
            </button>
            <h4 class="font-weight-bolder text-dark m-0">Due Settlement</h4>
            <button type="button" id="settleEditEntryBtn" class="btn btn-sm btn-light-primary font-weight-bold"
                style="border-radius: 10px;">
                <i class="la la-edit"></i> Edit
            </button>
        </div>

        <div class="card card-custom border-0 shadow-sm mb-5" style="border-radius: 16px;">
            <div class="card-body p-5">
                <div class="mb-3">
                    <span id="settleTypeBadge" class="label label-inline font-weight-bold label-light-primary mb-2">Due</span>
                    <h4 class="font-weight-bolder text-dark mb-1" id="settleEntryTitle">—</h4>
                    <div class="text-muted font-size-sm" id="settlePersonMeta"></div>
                </div>

                <div class="settle-summary-grid">
                    <div class="settle-stat-box">
                        <div class="lbl">Total Due</div>
                        <div class="val text-dark" id="settleTotalAmount">0</div>
                    </div>
                    <div class="settle-stat-box">
                        <div class="lbl">Settled</div>
                        <div class="val text-success" id="settlePaidAmount">0</div>
                    </div>
                    <div class="settle-stat-box">
                        <div class="lbl">Pending</div>
                        <div class="val text-danger" id="settlePendingAmount">0</div>
                    </div>
                </div>

                <div class="alert alert-danger d-none mb-4" id="settleErrorsBox" style="border-radius: 10px;"></div>

                <div id="settleFormWrap">
                    <form id="vaultSettleForm" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" id="settleEntryId" value="">
                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label class="font-weight-bold">
                                    Payment Amount <span class="text-danger">*</span>
                                    <a href="javascript:;" id="settleFillFullBtn" class="font-size-xs ml-1 text-primary">(Fill Full)</a>
                                </label>
                                <input type="number" step="0.01" min="0.01" inputmode="decimal" name="amount"
                                    id="settleAmountInput" class="form-control vault-input-lg font-weight-bolder" required>
                            </div>
                            <div class="col-md-6 form-group">
                                <label class="font-weight-bold">Payment Date <span class="text-danger">*</span></label>
                                <input type="date" name="settlement_date" id="settleDateInput" class="form-control vault-input-lg" required>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label class="font-weight-bold">Payment Method</label>
                                <select name="payment_method" id="settleMethodSelect" class="form-control vault-input-lg">
                                    <option value="">— Optional —</option>
                                    @foreach($paymentMethods as $pm)
                                        <option value="{{ $pm }}">{{ $pm }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6 form-group">
                                <label class="font-weight-bold">Notes (Optional)</label>
                                <input type="text" name="notes" id="settleNotesInput" class="form-control vault-input-lg"
                                    placeholder="e.g., Cash installment">
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="font-weight-bold">Proof / Receipt (Optional)</label>
                            <input type="file" name="receipt_photo" id="settleReceiptInput" class="form-control-file"
                                accept="image/*,.pdf">
                        </div>

                        <button type="submit" id="settleSubmitBtn" class="btn btn-success btn-block font-weight-bolder"
                            style="height: 46px; border-radius: 12px; font-size: 15px;">
                            <i class="la la-check-circle mr-1"></i> Record Payment
                        </button>
                    </form>
                </div>

                <div id="settleFullyPaidNotice" class="alert alert-light-success text-success font-weight-bold text-center mb-0 d-none"
                    style="border-radius: 12px;">
                    <i class="la la-check-circle mr-1"></i> This due is fully settled!
                </div>
            </div>
        </div>

        <div class="mb-6">
            <h5 class="font-weight-bolder text-dark mb-3">
                Payment History (<span id="settleHistoryCount">0</span>)
            </h5>
            <div id="settleHistoryList"></div>
        </div>
    </div>
</div>
