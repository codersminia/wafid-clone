@extends('layouts.admin')

@section('title', 'Personal Vault Locked')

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
                                        style="width: 72px; height: 72px; background: rgba(246, 78, 96, 0.12);">
                                        <i class="la la-lock text-danger" style="font-size: 36px;"></i>
                                    </div>
                                    <h3 class="font-weight-bolder text-dark mb-2">Personal Vault Locked</h3>
                                    <p class="text-muted font-size-sm mb-0">
                                        Welcome back, <strong>{{ Auth::user()->name }}</strong>. Enter your Vault PIN to view
                                        your private expenses, income, and personal dues.
                                    </p>
                                </div>

                                @if(session('info'))
                                    <div class="alert alert-light-info text-info font-weight-bold mb-5">
                                        <i class="la la-info-circle mr-1"></i> {{ session('info') }}
                                    </div>
                                @endif

                                @if($errors->has('vault_pin'))
                                    <div class="alert alert-danger font-weight-bold mb-5">
                                        {{ $errors->first('vault_pin') }}
                                    </div>
                                @endif

                                @if($retryAfter > 0)
                                    <div class="alert alert-warning font-weight-bold mb-5">
                                        Too many wrong attempts. Try again in {{ $retryAfter }} seconds, or reset your PIN using your account password below.
                                    </div>
                                @endif

                                <form method="POST" action="{{ route('admin.personal_vault.unlock.submit') }}">
                                    @csrf
                                    <div class="form-group mb-6">
                                        <label class="font-weight-bold text-dark">Vault PIN</label>
                                        <input type="password" name="vault_pin" id="vaultPinInput"
                                            class="form-control form-control-lg text-center font-weight-bolder"
                                            style="letter-spacing: 4px; font-size: 1.25rem;"
                                            placeholder="••••" required autofocus>
                                    </div>

                                    <button type="submit" class="btn btn-primary btn-lg btn-block font-weight-bolder mb-4">
                                        <i class="la la-unlock mr-1"></i> Unlock Personal Vault
                                    </button>
                                </form>

                                <div class="text-center pt-2">
                                    <a href="javascript:;" class="text-muted font-weight-bold font-size-sm"
                                        data-toggle="collapse" data-target="#forgotVaultPinCollapse">
                                        Forgot Vault PIN? Reset with Account Password
                                    </a>
                                </div>

                                <div class="collapse mt-5 {{ session('open_reset_pin') || $errors->has('reset_account_password') ? 'show' : '' }}"
                                    id="forgotVaultPinCollapse">
                                    <div class="border rounded p-5 bg-light">
                                        <h6 class="font-weight-bolder text-dark mb-3">Reset Vault PIN</h6>
                                        @if($errors->has('reset_account_password'))
                                            <div class="alert alert-danger py-2 px-3 font-size-sm">
                                                {{ $errors->first('reset_account_password') }}
                                            </div>
                                        @endif
                                        @if($errors->has('vault_pin_confirmation'))
                                            <div class="alert alert-danger py-2 px-3 font-size-sm">
                                                {{ $errors->first('vault_pin_confirmation') }}
                                            </div>
                                        @endif
                                        <form method="POST" action="{{ route('admin.personal_vault.reset_pin') }}">
                                            @csrf
                                            <div class="form-group mb-3">
                                                <label class="font-size-sm font-weight-bold">Account Password</label>
                                                <input type="password" name="account_password" class="form-control"
                                                    placeholder="Current login password" required>
                                            </div>
                                            <div class="form-group mb-3">
                                                <label class="font-size-sm font-weight-bold">New Vault PIN</label>
                                                <input type="password" name="vault_pin" class="form-control"
                                                    placeholder="4-20 characters" minlength="4" maxlength="20" required>
                                            </div>
                                            <div class="form-group mb-4">
                                                <label class="font-size-sm font-weight-bold">Confirm New PIN</label>
                                                <input type="password" name="vault_pin_confirmation" class="form-control"
                                                    placeholder="Re-enter PIN" minlength="4" maxlength="20" required>
                                            </div>
                                            <button type="submit" class="btn btn-warning btn-sm btn-block font-weight-bolder">
                                                Reset PIN &amp; Unlock
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
