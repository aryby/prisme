<?php

namespace App\Http\Controllers;

use App\Models\Paper;
use Illuminate\Http\Request;

class CertificateVerificationController extends Controller
{
    public function index()
    {
        return view('certificates.verify');
    }

    public function search(Request $request)
    {
        $request->validate([
            'code' => ['required', 'string', 'max:100'],
        ]);

        return redirect()->route('certificate.verify.show', [
            'code' => strtoupper(trim($request->code)),
        ]);
    }

    public function show(string $code)
    {
        $paper = Paper::with('author')
            ->where('certificate_code', strtoupper($code))
            ->whereNotNull('certificate_sent_at')
            ->first();

        return view('certificates.result', [
            'valid' => $paper !== null,
            'paper' => $paper,
        ]);
    }
}