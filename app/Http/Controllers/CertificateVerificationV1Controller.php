<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use Illuminate\Http\Request;

class CertificateVerificationV1Controller extends Controller
{
    public function __invoke(Request $request, ?string $code = null)
    {
        // Formulaire de saisie : ?code=XXXX redirige vers l'URL propre
        if ($code === null && $request->filled('code')) {
            $input = Certificate::normalizeCode($request->string('code')->value());

            if (preg_match('/^[A-Z0-9-]{1,64}$/', $input)) {
                return redirect()->route('certificate.verify', $input);
            }

            $code = $input;
        }

        $code = $code === null ? null : Certificate::normalizeCode($code);

        return view('certificate.verify', [
            'code' => $code,
            'certificate' => $code ? Certificate::where('code', $code)->first() : null,
        ]);
    }
}
