@extends('layouts.app')

@section('title', 'Certificate Verification - PRISME')

@section('content')

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-6">

            <div class="text-center mb-4">
                <i class="bi bi-patch-check-fill text-primary"
                   style="font-size: 55px;"></i>

                <h2 class="fw-bold mt-3">Certificate Verification</h2>

                <p class="text-muted">
                    Verify the authenticity of a PRISME certificate.
                </p>
            </div>

            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-4 p-md-5">

                    <form action="{{ route('certificate.verify.search') }}"
                          method="GET">

                        <label class="form-label fw-semibold">
                            Certificate verification code
                        </label>

                        <div class="input-group input-group-lg mb-3">
                            <span class="input-group-text bg-light">
                                <i class="bi bi-upc-scan"></i>
                            </span>

                            <input type="text"
                                   name="code"
                                   class="form-control"
                                   placeholder="ABC-DEF-JHK"
                                   required
                                   style="text-transform: uppercase;">
                        </div>

                        <button type="submit"
                                class="btn btn-primary btn-lg w-100">
                            <i class="bi bi-search me-2"></i>
                            Verify Certificate
                        </button>
                    </form>

                    <div class="text-center my-4">
                        <span class="text-muted">OR</span>
                    </div>

                    <div class="text-center">
                        <div class="mb-3">
                            <i class="bi bi-qr-code-scan text-primary"
                               style="font-size: 55px;"></i>
                        </div>

                        <h5>Scan QR Code</h5>

                        <p class="text-muted small">
                            Scan the QR code printed on your certificate
                            using your phone camera.
                        </p>
                    </div>

                </div>
            </div>

            <p class="text-center text-muted small mt-4">
                PRISME International Symposium © {{ date('Y') }}
            </p>

        </div>
    </div>
</div>

@endsection