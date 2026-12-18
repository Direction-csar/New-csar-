<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\PublicRequest;
use App\Services\RequestTrackingService;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;

class TrackController extends Controller
{
    public function __construct(private RequestTrackingService $tracking)
    {
    }

    public function index(Request $request)
    {
        $reference = RequestTrackingService::normalizeReference((string) $request->query('code', ''));
        $dossier = null;
        if ($reference !== '') {
            $dossier = PublicRequest::where('tracking_code', $reference)->first();
        }
        return view('public.track', [
            'reference' => $reference,
            'dossier' => $dossier?->publicSummary(),
            'notFound' => $reference !== '' && !$dossier,
        ]);
    }

    public function track(Request $request)
    {
        $request->validate(['tracking_code' => 'required|string|max:40']);
        $reference = RequestTrackingService::normalizeReference((string) $request->input('tracking_code'));
        if (!PublicRequest::where('tracking_code', $reference)->exists()) {
            return back()->with('tracking_error', 'Référence introuvable. Vérifiez le numéro indiqué sur votre récépissé.')
                ->withInput(['tracking_code' => $reference]);
        }
        return redirect()->route('suivi.direct', ['code' => $reference]);
    }

    public function verify(Request $request, $locale, $code = null)
    {
        // The localized route is /{locale}/verifier/{code}: the first segment is
        // the locale, never a dossier reference.
        return redirect()->route('suivi.direct', ['code' => $code ?? $locale]);
    }

    public function download(Request $request, $code)
    {
        $dossier = PublicRequest::where('tracking_code', $code)->first();
        if (!$dossier) {
            return redirect()->route('suivi.direct', ['code' => $code])
                ->with('tracking_error', 'Référence introuvable. Vérifiez le numéro indiqué sur votre récépissé.');
        }
        return Pdf::loadView('public.pdf.request', ['request' => $dossier->publicSummary()])
            ->download("demande-{$dossier->tracking_code}.pdf");
    }
}
