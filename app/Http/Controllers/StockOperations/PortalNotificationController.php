<?php

namespace App\Http\Controllers\StockOperations;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Notifications métier des 4 portails stock (DG, DTL, Inspecteur, Magasinier)
 * et du module Gestion du contrôle.
 *
 * Chaque utilisateur ne voit QUE ses propres notifications — le filtrage
 * par user_id est appliqué systématiquement, quel que soit le rôle.
 */
class PortalNotificationController extends Controller
{
    private function user(): \App\Models\User
    {
        return Auth::user();
    }

    /** Page complète « Mes notifications » avec filtres Toutes / Non lues / Lues. */
    public function index(Request $request)
    {
        $filter = $request->query('filter', 'all');
        $query = Notification::where('user_id', $this->user()->id)
            ->orderBy('created_at', 'desc');

        if ($filter === 'unread') {
            $query->where('read', false);
        } elseif ($filter === 'read') {
            $query->where('read', true);
        }

        $notifications = $query->paginate(20)->withQueryString();
        $unreadCount = Notification::where('user_id', $this->user()->id)->where('read', false)->count();

        $portal = $this->portalFromPath($request);

        return view('stock-portal-notifications.index', [
            'notifications' => $notifications,
            'unreadCount' => $unreadCount,
            'filter' => $filter,
            'portal' => $portal,
            'portalLabel' => $this->portalLabel($portal),
        ]);
    }

    /** Flux JSON pour la cloche (badge + dropdown) — rafraîchissement automatique. */
    public function feed(Request $request)
    {
        $userId = $this->user()->id;
        $notifications = Notification::where('user_id', $userId)
            ->orderBy('created_at', 'desc')
            ->limit(8)
            ->get()
            ->map(fn (Notification $n) => [
                'id' => $n->id,
                'title' => $n->title,
                'message' => $n->message,
                'icon' => $n->icon ?? 'fa-bell',
                'read' => (bool) $n->read,
                'action_url' => $n->action_url,
                'time_ago' => $n->created_at?->diffForHumans(),
                'created_at' => $n->created_at?->format('d/m/Y H:i'),
            ]);

        return response()->json([
            'notifications' => $notifications,
            'unread_count' => Notification::where('user_id', $userId)->where('read', false)->count(),
        ]);
    }

    /** Marque comme lue puis renvoie vers la page métier concernée. */
    public function open(Request $request, int $id)
    {
        $notification = Notification::where('id', $id)
            ->where('user_id', $this->user()->id)
            ->firstOrFail();

        $notification->markAsRead();

        $url = $notification->action_url;
        // Sécurité : n'accepter que des liens internes relatifs.
        if ($url && str_starts_with($url, '/') && !str_starts_with($url, '//')) {
            return redirect($url);
        }

        return back();
    }

    public function markAsRead(Request $request, int $id)
    {
        $notification = Notification::where('id', $id)
            ->where('user_id', $this->user()->id)
            ->firstOrFail();

        $notification->markAsRead();

        return response()->json(['success' => true]);
    }

    public function markAllAsRead(Request $request)
    {
        Notification::where('user_id', $this->user()->id)
            ->where('read', false)
            ->update(['read' => true, 'read_at' => now()]);

        if ($request->expectsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('success', 'Toutes les notifications ont été marquées comme lues.');
    }

    private function portalFromPath(Request $request): string
    {
        $path = $request->path();
        foreach (['dg', 'dtl', 'inspecteur', 'magasinier', 'controle'] as $p) {
            if (str_starts_with($path, $p . '/') || $path === $p) {
                return $p;
            }
        }
        return 'dtl';
    }

    private function portalLabel(string $portal): string
    {
        return match ($portal) {
            'dg' => 'Direction Générale',
            'dtl' => 'DTL — Pilotage',
            'inspecteur' => 'Portail Inspecteur',
            'magasinier' => 'Portail Magasinier',
            'controle' => 'Gestion du contrôle',
            default => 'CSAR',
        };
    }
}
