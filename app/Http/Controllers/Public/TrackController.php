<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\PublicRequest;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;

class TrackController extends Controller
{
    /** Retire espaces, espaces insécables et caractères invisibles d'une référence collée. */
    private static function normalizeReference(string $reference): string
    {
        return strtoupper((string) preg_replace('/[\s\x{00A0}\x{200B}-\x{200D}\x{2060}\x{FEFF}]+/u', '', $reference));
    }

    public function index(Request $request)
    {
        $reference = self::normalizeReference((string) $request->query('code', ''));
        $dossier = null;
        if ($reference !== '') {
            $dossier = PublicRequest::where('tracking_code', $reference)->first();
        }
        $summary = $dossier?->publicSummary();
        $qrSvg = null;
        if ($dossier && $summary?->aid_ticket && $summary->aid_ticket->status !== 'collected') {
            $qrSvg = $this->qrSvg($dossier->aidTicket->qr_token);
        }
        return view('public.track', [
            'reference' => $reference,
            'dossier' => $summary,
            'ticketQrSvg' => $qrSvg,
            'notFound' => $reference !== '' && !$dossier,
        ]);
    }

    public function track(Request $request)
    {
        $request->validate(['tracking_code' => 'required|string|max:40']);
        $reference = self::normalizeReference((string) $request->input('tracking_code'));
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

    /**
     * Téléchargement du ticket de retrait (PDF avec QR code).
     * L'URL contient le jeton QR aléatoire (40 caractères) : seul le
     * demandeur, qui le découvre sur sa page de suivi, peut y accéder.
     */
    public function ticketPdf(string $token)
    {
        $ticket = \App\Models\AidTicket::where('qr_token', $token)
            ->with('items', 'warehouse', 'publicRequest')
            ->first();

        if (!$ticket || $ticket->status === \App\Models\AidTicket::STATUS_CANCELLED) {
            return redirect()->route('suivi.direct')
                ->with('tracking_error', 'Ticket introuvable ou annulé.');
        }

        return Pdf::loadView('public.pdf.aid-ticket', [
            'ticket' => $ticket,
            'demande' => $ticket->publicRequest,
            'qrMatrix' => $this->qrMatrix($ticket->qr_token),
            'logoBase64' => $this->logoBase64(),
        ])->setPaper([0, 0, 226.77, 841.89]) // 80 mm de large, format reçu
            ->download('ticket-retrait-' . $ticket->ticket_code . '.pdf');
    }

    /**
     * QR en SVG inline pour la page web de suivi (le demandeur le presente
     * sur son telephone ; le magasinier le scanne avec l'APK).
     */
    private function qrSvg(string $content): string
    {
        $renderer = new \BaconQrCode\Renderer\ImageRenderer(
            new \BaconQrCode\Renderer\RendererStyle\RendererStyle(240, 1),
            new \BaconQrCode\Renderer\Image\SvgImageBackEnd()
        );
        return (new \BaconQrCode\Writer($renderer))->writeString($content);
    }

    /**
     * Matrice QR brute (cases noires/blanches) rendue en tableau HTML :
     * affichage garanti dans dompdf, sans dépendre d'imagick ni du SVG.
     */
    private function qrMatrix(string $content): \BaconQrCode\Encoder\ByteMatrix
    {
        return \BaconQrCode\Encoder\Encoder::encode(
            $content,
            \BaconQrCode\Common\ErrorCorrectionLevel::M()
        )->getMatrix();
    }

    private function logoBase64(): string
    {
        $path = public_path('images/csar-logo.png');
        if (!is_file($path)) {
            return '';
        }
        return 'data:image/png;base64,' . base64_encode(file_get_contents($path));
    }
}
