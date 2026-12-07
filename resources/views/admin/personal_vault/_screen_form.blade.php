<div id="vaultScreenForm" class="vault-screen {{ in_array($initialScreen, ['create', 'edit'], true) ? 'active' : '' }}">
    <div class="vault-form-shell">
        <div class="vault-topbar">
            <button type="button" class="vault-back-btn js-back-ledger">
                <i class="la la-arrow-left"></i> Back
            </button>
            <h4 class="font-weight-bolder text-dark m-0" id="formScreenHeading">New Vault Entry</h4>
            <button type="button" id="formTopSettleBtn" class="btn btn-sm btn-light-success font-weight-bold"
                style="border-radius: 10px; display: none;">
                <i class="la la-money"></i> Settle
            </button>
            <div id="formTopSpacer" style="width: 72px;"></div>
        </div>

        <div class="card card-custom border-0 shadow-sm" style="border-radius: 16px;">
            <div class="card-body p-5 p-md-7">
                <div class="alert alert-danger d-none mb-5" id="formScreenErrors" style="border-radius: 12px;"></div>

                <form id="vaultEntryForm" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" id="formEntryId" value="">

                    <!-- 4-Way Entry Type Picker -->
                    <div class="vault-type-grid">
                        <label class="vault-type-pill active" data-type="expense">
                            <input type="radio" name="entry_type" value="expense" checked>
                            <i class="la la-minus-circle"></i>
                            <span>Expense</span>
                        </label>
                        <label class="vault-type-pill" data-type="income">
                            <input type="radio" name="entry_type" value="income">
                            <i class="la la-plus-circle"></i>
                            <span>Income</span>
                        </label>
                        <label class="vault-type-pill" data-type="receivable">
                            <input type="radio" name="entry_type" value="receivable">
                            <i class="la la-arrow-circle-down"></i>
                            <span>Receivable (+)</span>
                        </label>
                        <label class="vault-type-pill" data-type="payable">
                            <input type="radio" name="entry_type" value="payable">
                            <i class="la la-arrow-circle-up"></i>
                            <span>Payable (-)</span>
                        </label>
                    </div>

                    <!-- Hero Amount Field -->
                    <div class="vault-amount-box">
                        <label for="formAmountInput" class="font-size-xs font-weight-bold text-uppercase text-muted mb-1 d-block">
                            Amount <span class="text-danger">*</span>
                        </label>
                        <input type="number" step="0.01" min="0.01" inputmode="decimal" name="amount" id="formAmountInput"
                            class="form-control vault-amount-input" placeholder="0" required>
                    </div>

                    <!-- Essential Fields -->
                    <div class="row">
                        <div class="col-md-8 form-group">
                            <label class="font-weight-bold">Title <span class="text-danger">*</span></label>
                            <input type="text" name="title" id="formTitleInput" class="form-control vault-input-lg"
                                placeholder="e.g., Fuel, Electricity Bill, Loan to Ali" required>
                        </div>
                        <div class="col-md-4 form-group">
                            <label class="font-weight-bold">Date <span class="text-danger">*</span></label>
                            <input type="date" name="entry_date" id="formDateInput" class="form-control vault-input-lg" required>
                        </div>
                    </div>

                    <!-- Person & Due Date (Shown prominently for Dues) -->
                    <div class="row" id="formDuePersonSection" style="display: none;">
                        <div class="col-md-7 form-group">
                            <label class="font-weight-bold">Person / Party Name</label>
                            <input type="text" name="person_name" id="formDuePersonName" class="form-control vault-input-lg"
                                placeholder="Who is this due with?">
                        </div>
                        <div class="col-md-5 form-group">
                            <label class="font-weight-bold">Return / Due Date</label>
                            <input type="date" name="due_date" id="formDueDateInput" class="form-control vault-input-lg">
                        </div>
                    </div>

                    <!-- Category with Quick Chips -->
                    <div class="form-group">
                        <label class="font-weight-bold">Category</label>
                        <input type="text" name="category" id="formCategoryInput" class="form-control vault-input-lg"
                            list="vaultCategoryList" placeholder="Tap a chip below or type your own">
                        <datalist id="vaultCategoryList"></datalist>
                        <div id="formCategoryChips" class="mt-2"></div>
                    </div>

                    <!-- Collapsible Optional Details -->
                    <div class="mb-5">
                        <a href="javascript:;" class="font-weight-bold font-size-sm text-primary d-inline-flex align-items-center"
                            data-toggle="collapse" data-target="#vaultMoreDetails">
                            <i class="la la-sliders mr-1" style="font-size: 16px;"></i>
                            More Details (Payment Method, Phone, Receipt, Notes)
                        </a>

                        <div class="collapse mt-3" id="vaultMoreDetails">
                            <div class="bg-light rounded p-4 border">
                                <div class="row">
                                    <div class="col-md-6 form-group">
                                        <label class="font-weight-bold">Payment Method</label>
                                        <select name="payment_method" id="formMethodSelect" class="form-control vault-input-lg">
                                            <option value="">— Optional —</option>
                                            @foreach($paymentMethods as $pm)
                                                <option value="{{ $pm }}">{{ $pm }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="col-md-6 form-group">
                                        <label class="font-weight-bold">Phone / WhatsApp</label>
                                        <input type="text" name="person_phone" id="formPhoneInput" class="form-control vault-input-lg"
                                            placeholder="03xx xxxxxxx">
                                    </div>
                                </div>

                                <div class="form-group" id="formOptionalPersonWrap">
                                    <label class="font-weight-bold">Person / Vendor Name (Optional)</label>
                                    <input type="text" id="formOptionalPersonName" class="form-control vault-input-lg"
                                        placeholder="Store, vendor, or person">
                                </div>

                                <div class="form-group">
                                    <label class="font-weight-bold">Receipt / Slip Photo or PDF</label>
                                    <input type="file" name="receipt_photo" id="formReceiptInput" class="form-control-file"
                                        accept="image/*,.pdf">
                                    <small class="form-text text-muted">Private storage only (max 5MB: JPG, PNG, WEBP, PDF).</small>

                                    <div id="formExistingReceiptWrap" class="mt-2 align-items-center flex-wrap" style="gap: 10px; display: none;">
                                        <a href="#" target="_blank" id="formExistingReceiptLink"
                                            class="btn btn-xs btn-light-info font-weight-bold">
                                            <i class="la la-eye"></i> View Current Receipt
                                        </a>
                                        <label class="checkbox checkbox-inline checkbox-danger mb-0 font-size-sm">
                                            <input type="checkbox" name="remove_receipt" id="formRemoveReceiptChk" value="1">
                                            <span></span> Remove receipt
                                        </label>
                                    </div>
                                </div>

                                <div class="form-group mb-0">
                                    <label class="font-weight-bold">Private Notes</label>
                                    <textarea name="notes" id="formNotesInput" class="form-control" rows="2"
                                        placeholder="Optional remarks..."></textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    <button type="submit" id="formSubmitBtn" class="btn btn-primary btn-block vault-submit-btn">
                        <i class="la la-check-circle mr-1"></i> Save Entry
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
