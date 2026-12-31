@extends('layouts.app')

@section('title', 'Certificate Verification Result - PRISME')

@section('content')

    <div class="row-fluid top0">
        <div class="panel">
            <div class="" style="padding:10px;margin:10px">
                <div class="container py-5">
                    <div class="row justify-content-center ">
                        <div class="col-md-8 col-lg-7">

                            <div class="card border-0 rounded-4">
                                <div class="card-body p-4 p-md-5">
                                    <h4> &nbsp;&nbsp;&nbsp;Certificate Verification</h4>

                                    <form method="GET" action="{{ route('certificate.verify') }}">
                                        <input name="code" value="{{ $code }}" placeholder="XXXX-XXXX-XXXX"
                                            aria-label="Verification Code" required>
                                        <button type="submit">Verify</button>
                                    </form>

                                    @if ($code)
                                        @if (!$certificate)
                                            <div class="text-center mb-4">

                                                <h3 class="fw-bold text-danger mt-3">
                                                    Certificate Not Verified
                                                </h3>

                                                <p class="text-muted">
                                                    We could not verify this certificate.
                                                </p>
                                            </div>

                                            <div class="alert alert-danger text-center" style="width:90%">
                                                Invalid or unavailable certificate code.
                                                Please check the code and try again.
                                            </div>
                                        @elseif ($certificate->is_revoked)
                                            <div class="text-center mb-4">
               
                                                <h3 class="fw-bold text-danger mt-3">
                                                    Certificate revoked
                                                </h3>


                                            </div>

                                            <div  class="alert alert-danger text-center"  style="width:90%">
                                                This certificate has
                                                been revoked.
                                            </div>
                                        @else
                                            <div class="text-center mb-4">
                                                <i class="bi bi-patch-check-fill text-success" style="font-size: 65px;"></i>

                                                <h3 class="fw-bold text-success mt-3">
                                                    Certificate Verified
                                                </h3>

                                                <p class="text-muted">
                                                    This certificate is authentic and valid.
                                                </p>
                                            </div>
                                            <div class="alert alert-success text-center"  style="width:90%">
                                                <strong>
                                                    <i class="bi bi-shield-check me-2"></i>       Valid Certificate
                                                </strong>
                                            </div>

                                            <hr>
                                            <div class=" mb-4" style="align-items: center;">
                                                <h5 class="fw-bold mb-3">
                                                    Certificate Information
                                                </h5>
                                                <dl>
                                                    <dt>Certificate No.</dt>
                                                    <dd>{{ $certificate->number }}</dd>
                                                    <dt>{{ $certificate->authors->count() > 1 ? 'Authors' : 'Name' }}</dt>
                                                    @foreach ($certificate->authors as $author)
                                                        <dd>{{ $author->name }}</dd>
                                                    @endforeach
                                                    <dt>Title or Designation</dt>
                                                    <dd>{{ $certificate->title }}</dd>
                                                    <dt>Issue Date</dt>
                                                    <dd>{{ $certificate->issued_on }}</dd>
                                                </dl>
                                            </div>
                                        @endif
                                    @endif

                                </div>

                                <p class="text-center text-muted small mt-4">
                                    PRISME International Symposium
                                </p>

                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
