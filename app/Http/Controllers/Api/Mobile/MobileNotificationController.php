<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\Request;

/**
 * Notifications métier des APK Magasinier et Inspecteur.
 *
 * Réutilise le système de notifications Laravel existant (table notifications,
 * alimentée par StockOperationService / WarehouseStockService) — aucune
 * notification locale ou fictive côté mobile.
 *
 * Sécurité :
 * - rôles limités à inspecteur / magasinier (jamais DG, DTL, contrôle) ;
 * - chaque utilisateur ne lit et ne marque que SES notifications (user_id) ;
 * - le périmètre est garanti en amont : les notifications ne sont émises
 *   qu'aux acteurs concernés (inspecteur couvrant le magasin, magasinier
 *   du magasin concerné) — voir les tests d'isolation.
 */
class MobileNotificationController extends Controller
{
    private const ROLES = ['inspecteur', 'magasinier'];

    private function denyUnlessMobileRole($user)
    {
        if (!$user || !in_array($user->role, self::ROLES, true)) {
            return response()->json(['message' => 'Accès réservé aux applications magasinier et inspecteur.'], 403);
        }
        return null;
    }

    /** Catégorie métier déduite du contenu réel de la notification. */
    private function category(Notification $n): string
    {
        $title = (string) $n->title;
        return match (true) {
            str_contains($title, 'exécuter') || str_contains($title, 'Instruction') => 'instruction',
            str_contains($title, 'contrôler') || str_contains($title, 'vérifier') || str_contains($title, 'Inspection') || str_contains($title, 'Mission') => 'controle',
            str_contains($title, 'validé') || str_contains($title, 'vérifiée') => 'validation',
            str_contains($title, 'rejeté') || str_contains($title, 'rejetée') || str_contains($title, 'correction') => 'rejet',
            str_contains($title, 'Anomalie') || str_contains($title, 'anomalie') || str_contains($title, 'Alerte') => 'alerte',
            str_contains($title, 'Transfert') || str_contains($title, 'réception') || str_contains($title, 'Réception') => 'reception',
            default => 'information',
        };
    }

    private function serialize(Notification $n): array
    {
        $data = is_array($n->data) ? $n->data : [];
        return [
            'id' => $n->id,
            'title' => $n->title,
            'message' => $n->message,
            'category' => $this->category($n),
            'type' => $n->type,
            'icon' => $n->icon,
            'read' => (bool) $n->read,
            'action_url' => $n->action_url,
            'operation_id' => $data['stock_operation_id'] ?? null,
            'operation_reference' => $data['operation_reference'] ?? null,
            'movement_reference' => $data['movement_reference'] ?? null,
            'warehouse_id' => $data['warehouse_id'] ?? null,
            'created_at' => $n->created_at?->toIso8601String(),
            'created_at_human' => $n->created_at?->diffForHumans(),
        ];
    }

    /** GET /api/warehouse/v1/notifications — liste paginée des notifications de l'utilisateur. */
    public function index(Request $request)
    {
        if ($r = $this->denyUnlessMobileRole($request->user())) return $r;

        $filter = $request->query('filter', 'all');
        $q = Notification::where('user_id', $request->user()->id)
            ->whereIn('type', ['stock_operation', 'stock_movement'])
            ->latest('id');
        if ($filter === 'unread') {
            $q->where('read', false);
        } elseif ($filter === 'read') {
            $q->where('read', true);
        }

        $perPage = min(50, max(1, (int) $request->query('per_page', 30)));
        $page = $q->paginate($perPage);

        return response()->json([
            'notifications' => collect($page->items())->map(fn ($n) => $this->serialize($n))->values(),
            'unread_count' => Notification::where('user_id', $request->user()->id)
                ->whereIn('type', ['stock_operation', 'stock_movement'])->where('read', false)->count(),
            'pagination' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'total' => $page->total(),
            ],
        ])->header('Cache-Control', 'no-store, private');
    }

    /** GET /api/warehouse/v1/notifications/unread-count — compteur léger pour le badge. */
    public function unreadCount(Request $request)
    {
        if ($r = $this->denyUnlessMobileRole($request->user())) return $r;

        return response()->json([
            'unread_count' => Notification::where('user_id', $request->user()->id)
                ->whereIn('type', ['stock_operation', 'stock_movement'])->where('read', false)->count(),
        ])->header('Cache-Control', 'no-store, private');
    }

    /** POST /api/warehouse/v1/notifications/{id}/read — marque UNE notification de l'utilisateur. */
    public function markRead(Request $request, int $id)
    {
        if ($r = $this->denyUnlessMobileRole($request->user())) return $r;

        // Isolation stricte : la notification d'un autre utilisateur est indiscernable (404).
        $notification = Notification::where('user_id', $request->user()->id)->find($id);
        if (!$notification) {
            return response()->json(['message' => 'Notification introuvable.'], 404);
        }

        if (!$notification->read) {
            $notification->forceFill(['read' => true, 'read_at' => now()])->save();
        }

        return response()->json(['ok' => true, 'notification' => $this->serialize($notification)]);
    }

    /** POST /api/warehouse/v1/notifications/read-all — marque toutes les notifications de l'utilisateur. */
    public function markAllRead(Request $request)
    {
        if ($r = $this->denyUnlessMobileRole($request->user())) return $r;

        $count = Notification::where('user_id', $request->user()->id)
            ->whereIn('type', ['stock_operation', 'stock_movement'])
            ->where('read', false)
            ->update(['read' => true, 'read_at' => now()]);

        return response()->json(['ok' => true, 'marked' => $count]);
    }
}
