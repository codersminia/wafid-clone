@extends('layouts.admin')

@section('title', 'Edit Office Case')

@section('content')
    <div class="content d-flex flex-column flex-column-fluid" id="kt_content">
        <div class="d-flex flex-column-fluid">
            <div class="container">
                <div class="card card-custom">
                    <div class="card-header">
                        <div class="card-title">
                            <h3 class="card-label">
                                Edit Office Case #{{ $officeCase->id }}
                                <span class="text-muted font-size-sm ml-2">({{ $officeCase->service_label }})</span>
                            </h3>
                        </div>
                        <div class="card-toolbar">
                            <a href="{{ route('admin.office_cases.index') }}"
                                class="btn btn-light-primary font-weight-bold">
                                <i class="la la-arrow-left"></i> Back to Cases
                            </a>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('admin.office_cases.update', $officeCase->id) }}"
                        enctype="multipart/form-data">
                        @csrf
                        <div class="card-body">
                            @include('admin.office_cases._form')
                        </div>
                        <div class="card-footer">
                            <button type="submit" class="btn btn-primary font-weight-bold mr-2">Update Case</button>
                            <a href="{{ route('admin.office_cases.index') }}"
                                class="btn btn-secondary font-weight-bold">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
