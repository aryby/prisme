@extends('layouts.app')

@section('title', 'Certificate Verification Result - PRISME')

@section('content')

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-7">

            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-4 p-md-5">

                    @if($valid)

                        <div class="text-center mb-4">
                            <i class="bi bi-patch-check-fill text-success"
                               style="font-size: 65px;"></i>

                            <h3 class="fw-bold text-success mt-3">
                                Certificate Verified
                            </h3>

                            <p class="text-muted">
                                This certificate is authentic and valid.
                            </p>
                        </div>

                        <div class="alert alert-success text-center">
                            <strong>
                                <i class="bi bi-shield-check me-2"></i>
                                Valid Certificate
                            </strong>
                        </div>

                        <hr>

                        <h5 class="fw-bold mb-3">
                            Certificate Information
                        </h5>

                        <div class="mb-3">
                            <small class="text-muted">Certificate Code</small>
                            <div class="fw-bold">
                                {{ $paper->certificate_code }}
                            </div>
                        </div>

                        <div class="mb-3">
                            <small class="text-muted">Participant</small>
                            <div class="fw-semibold">
                                {{ $paper->author->name }}
                            </div>
                        </div>

                        <div class="mb-3">
                            <small class="text-muted">Paper Title</small>
                            <div class="fw-semibold">
                                {{ $paper->title }}
                            </div>
                        </div>

                        <div class="mb-3">
                            <small class="text-muted">Issue Date</small>
                            <div class="fw-semibold">
                                {{ $paper->certificate_sent_at?->format('d M Y') ?? '-' }}
                            </div>
                        </div>

                    @else

                        <div class="text-center mb-4">
                            <i class="bi bi-x-circle-fill text-danger"
                               style="font-size: 65px;"></i>

                            <h3 class="fw-bold text-danger mt-3">
                                Certificate Not Verified
                            </h3>

                            <p class="text-muted">
                                We could not verify this certificate.
                            </p>
                        </div>

                        <div class="alert alert-danger text-center">
                            Invalid or unavailable certificate code.
                            Please check the code and try again.
                        </div>

                    @endif

                    <div class="text-center mt-4">
                        <a href="{{ route('certificate.verify') }}"
                           class="btn btn-outline-primary">
                            <i class="bi bi-arrow-left me-2"></i>
                            Verify Another Certificate
                        </a>
                    </div>

                </div>
            </div>

            <p class="text-center text-muted small mt-4">
                PRISME International Symposium
            </p>

        </div>
    </div>
</div>

@endsection