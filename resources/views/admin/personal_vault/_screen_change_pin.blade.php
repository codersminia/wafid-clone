<div id="vaultScreenPin" class="vault-screen {{ $initialScreen === 'change_pin' ? 'active' : '' }}">
    <div style="max-width: 520px; margin: 0 auto;">
        <div class="vault-topbar">
            <button type="button" class="vault-back-btn js-back-ledger">
                <i class="la la-arrow-left"></i> Back
            </button>
            <h4 class="font-weight-bolder text-dark m-0">Change Vault PIN</h4>
            <div style="width: 72px;"></div>
        </div>

        <div class="card card-custom border-0 shadow-sm" style="border-radius: 16px;">
            <div class="card-body p-6">
                <div class="alert alert-danger d-none mb-5" id="pinErrorsBox" style="border-radius: 10px;"></div>

                <form id="vaultChangePinForm">
                    @csrf
                    <div class="form-group">
                        <label class="font-weight-bold">Current Vault PIN <span class="text-danger">*</span></label>
                        <input type="password" name="current_pin" id="pinCurrentInput" class="form-control vault-input-lg"
                            placeholder="Enter current PIN" required>
                    </div>

                    <div class="form-group">
                        <label class="font-weight-bold">New Vault PIN <span class="text-danger">*</span></label>
                        <input type="password" name="vault_pin" id="pinNewInput" class="form-control vault-input-lg"
                            minlength="4" maxlength="20" placeholder="4-20 characters" required>
                    </div>

                    <div class="form-group mb-6">
                        <label class="font-weight-bold">Confirm New PIN <span class="text-danger">*</span></label>
                        <input type="password" name="vault_pin_confirmation" id="pinConfirmInput" class="form-control vault-input-lg"
                            minlength="4" maxlength="20" placeholder="Re-enter new PIN" required>
                    </div>

                    <button type="submit" id="pinSubmitBtn" class="btn btn-primary btn-block vault-submit-btn">
                        <i class="la la-key mr-1"></i> Update PIN
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
