@extends('layouts.admin')

@section('title', 'Setup Personal Vault')

@section('content')
    <div class="content d-flex flex-column flex-column-fluid" id="kt_content">
        <div class="d-flex flex-column-fluid">
            <div class="container">
                <div class="row justify-content-center mt-8">
                    <div class="col-md-7 col-lg-5">
                        <div class="card card-custom shadow-sm border-0" style="border-radius: 16px;">
                            <div class="card-body p-8 p-md-10">
                                <div class="text-center mb-7">
                                    <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-4"
                                        style="width: 72px; height: 72px; background: rgba(54, 153, 255, 0.12);">
                                        <i class="la la-shield text-primary" style="font-size: 38px;"></i>
                                    </div>
                                    <h3 class="font-weight-bolder text-dark mb-2">Setup Your Personal Vault</h3>
                                    <p class="text-muted font-size-sm mb-0">
                                        Create a private PIN to protect your personal expenses, income, and dues.
                                        Vault records stay completely hidden from the dashboard and office reports.
                                    </p>
                                </div>

                                @if($errors->any())
                                    <div class="alert alert-danger mb-5">
                                        <ul class="mb-0 pl-4">
                                            @foreach($errors->all() as $error)
                                                <li>{{ $error }}</li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endif

                                <form method="POST" action="{{ route('admin.personal_vault.setup_pin.store') }}">
                                    @csrf
                                    <div class="form-group">
                                        <label class="font-weight-bold text-dark">Account Password <span class="text-danger">*</span></label>
                                        <input type="password" name="account_password" class="form-control form-control-lg"
                                            placeholder="Verify your login password" required autofocus>
                                        <span class="form-text text-muted">Required to confirm you are the account owner.</span>
                                    </div>

                                    <div class="form-group">
                                        <label class="font-weight-bold text-dark">New Vault PIN / Passcode <span class="text-danger">*</span></label>
                                        <input type="password" name="vault_pin" class="form-control form-control-lg"
                                            placeholder="Enter 4-20 character PIN" minlength="4" maxlength="20" required>
                                    </div>

                                    <div class="form-group mb-7">
                                        <label class="font-weight-bold text-dark">Confirm Vault PIN <span class="text-danger">*</span></label>
                                        <input type="password" name="vault_pin_confirmation" class="form-control form-control-lg"
                                            placeholder="Re-enter Vault PIN" minlength="4" maxlength="20" required>
                                    </div>

                                    <button type="submit" class="btn btn-primary btn-lg btn-block font-weight-bolder">
                                        <i class="la la-lock mr-1"></i> Create PIN &amp; Open Vault
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
