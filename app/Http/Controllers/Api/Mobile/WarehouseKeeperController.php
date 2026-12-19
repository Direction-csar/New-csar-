<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Http\Controllers\Controller;
use App\Models\Warehouse;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class WarehouseKeeperController extends Controller
{
    /**
     * Authentification magasinier (même guard que l'admin mais vérification du rôle)
     */
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string|min:6',
        ]);

        if (!Auth::guard('admin')->attempt($request->only('email', 'password'))) {
            return response()->json(['message' => 'Identifiants invalides.'], 401);
        }

        $user = Auth::guard('admin')->user();

        if (!$user->is_active) {
            \Illuminate\Support\Facades\Auth::guard('admin')->logout();
            return response()->json(['message' => 'Compte désactivé.'], 403);
        }

        // Accepter : magasinier, admin, super_admin
        if (!in_array($user->role, ['magasinier', 'admin', 'super_admin'])) {
            Auth::guard('admin')->logout();
            return response()->json(['message' => 'Accès réservé aux magasiniers.'], 403);
        }

        $token = $user->createToken('warehouse-keeper', ['warehouse'])->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
            ]
        ]);
    }

    /**
     * Liste des magasins accessibles
     */
    public function getWarehouses(Request $request)
    {
        $user = $request->user();

        $query = Warehouse::where('status', 'active');

        // Si magasinier simple : seulement ses magasins assignés
        if ($user->role === 'magasinier') {
            $query->whereHas('users', function ($q) use ($user) {
                $q->where('id', $user->id);
            });
        }

        // Inspecteur : strictement limité à son périmètre d'affectation —
        // la restriction s'applique côté serveur, pas seulement dans l'interface.
        if ($user->role === 'inspecteur') {
            $scope = app(\App\Services\Magasin\WarehouseStockService::class)
                ->inspectorScopeWarehouseIds($user);
            $query->whereIn('id', $scope ?: [0]);
        }

        $warehouses = $query->select('id', 'name', 'address as location', 'capacity', 'current_stock', 'status')
            ->orderBy('name')
            ->get();

        return response()->json($warehouses);
    }

    /**
     * Fiche de stock (mouvements d'un magasin)
     */
    public function getStockSheet(Request $request, $warehouseId)
    {
        $request->validate([
            'date_from' => 'nullable|date',
            'date_to'   => 'nullable|date|after_or_equal:date_from',
        ]);

        $dateFrom = $request->input('date_from');
        $dateTo   = $request->input('date_to');

        if ($resp = $this->denyWarehouseAccess($request->user(), (int) $warehouseId)) {
            return $resp;
        }

        $query = StockMovement::with(['creator:id,name'])
            ->where('warehouse_id', $warehouseId)
            ->orderBy('created_at', 'desc');

        if ($dateFrom) $query->whereDate('created_at', '>=', $dateFrom);
        if ($dateTo)   $query->whereDate('created_at', '<=', $dateTo);

        $movements = $query->paginate(50);

        // Solde réel : tous les types (entry/exit/in/out/transfer/adjustment),
        // unités calculées depuis les formats enregistrés dans les libellés
        $balance = $this->calculateBalance($warehouseId);

        return response()->json([
            'movements' => $movements,
            'balance_sacs' => $balance['sacs'],
            'balance_kg'  => $balance['kg'],
            'balance_units' => $balance['units'],
        ]);
    }

    /**
     * Créer un mouvement (entrée ou sortie)
     */
    public function storeMovement(Request $request)
    {
        $request->validate([
            'warehouse_id' => 'required|exists:warehouses,id',
            'movement_date' => 'required|date',
            'label' => 'required|string|max:255',
            'position' => 'nullable|string|max:50',
            'movement_type' => 'required|in:entry,exit,adjustment,report',
            'sacs' => 'required|numeric|min:0',
            'kg' => 'required|numeric|min:0',
            'observation' => 'nullable|string|max:1000',
            'client_ref' => 'nullable|string|max:100',
        ]);

        $user = $request->user();
        if ($resp = $this->warehouseWriteGuard($user)) {
            return $resp;
        }

        // Catalogue officiel : produit existant, actif, format autorisé.
        // Compatibilité ascendante : un ancien libellé « Riz [25kg] » exact
        // reste accepté, mais est converti en product_id + libellé canonique.
        $catalog = app(\App\Services\Magasin\ProductCatalogService::class);
        $resolution = $catalog->resolveForMovementPayload($request->all(), true);
        if (!$resolution['ok']) {
            return response()->json(['message' => $resolution['message']], 422);
        }
        $productId = $resolution['product_id'];
        $canonicalLabel = $resolution['label'];
        $format = (float) $resolution['format'];
        $request->merge(['label' => $canonicalLabel]);

        $type = $request->movement_type;
        $sacs = (float) $request->sacs;
        $kg   = $sacs > 0 ? $sacs * $format : (float) $request->kg;

        if ($resp = $this->denyWarehouseAccess($user, (int) $request->warehouse_id)) {
            return $resp;
        }

        // Idempotence : un client_ref déjà enregistré renvoie le mouvement existant
        $clientRef = $request->client_ref;
        if ($clientRef) {
            $existing = StockMovement::where('reference', $clientRef)->first();
            if ($existing) {
                $meta = json_decode($existing->metadata ?? '{}', true);
                return response()->json([
                    'message' => 'Mouvement déjà enregistré.',
                    'reference' => $existing->reference,
                    'balance_sacs' => $meta['balance_sacs'] ?? null,
                    'balance_kg' => $meta['balance_kg'] ?? null,
                    'movement' => $existing,
                    'duplicate' => true,
                ], 200);
            }
        }

        try {
            $result = DB::transaction(function () use ($request, $user, $type, $sacs, $kg, $clientRef, $productId, $format, $resolution) {
                // Verrou sur le magasin pour sérialiser les sorties concurrentes
                Warehouse::where('id', $request->warehouse_id)->lockForUpdate()->first();

                // Vérifier solde suffisant pour sortie / ajustement négatif
                if (in_array($type, ['exit', 'adjustment'])) {
                    $balance = $this->calculateBalance($request->warehouse_id);
                    if ($sacs > $balance['sacs']) {
                        abort(response()->json([
                            'message' => 'Solde insuffisant. Disponible : ' . $balance['sacs'] . ' contenants'
                        ], 422));
                    }
                    if ($manque = app(\App\Services\Magasin\WarehouseStockService::class)->productShortage((int) $request->warehouse_id, (string) $request->label, (float) $sacs, $productId)) {
                        abort(response()->json(['message' => $manque], 422));
                    }
                }

                // Réutiliser la référence client (idempotence) sinon en générer une
                $ref = $clientRef ?: 'STK-' . strtoupper(Str::random(8));

                $entrySacs = in_array($type, ['entry', 'report']) ? $sacs : 0;
                $entryKg   = in_array($type, ['entry', 'report']) ? $kg : 0;
                $exitSacs  = in_array($type, ['exit']) ? $sacs : 0;
                $exitKg    = in_array($type, ['exit']) ? $kg : 0;

                $balance = $this->calculateBalance($request->warehouse_id);
                $newBalanceSacs = $balance['sacs'] + $entrySacs - $exitSacs;
                $newBalanceKg   = $balance['kg'] + $entryKg - $exitKg;

                $movement = StockMovement::create(array_merge([
                    'warehouse_id'    => $request->warehouse_id,
                    'stock_id'        => null,
                    'type'            => $type,
                    'quantity'        => $sacs,
                    'quantity_before' => $balance['sacs'],
                    'quantity_after'  => $newBalanceSacs,
                    'reason'          => $request->label,
                    'reference'       => $ref,
                    'created_by'      => $user->id,
                    'status'          => 'en_attente',
                ], $this->catalogMovementAttributes($productId, $resolution)));

                $movement->metadata = json_encode([
                    'product_id' => $productId,
                    'format' => $format,
                    'format_unit' => $resolution['unit'],
                    'entry_sacs' => $entrySacs,
                    'entry_kg'   => $entryKg,
                    'exit_sacs'  => $exitSacs,
                    'exit_kg'    => $exitKg,
                    'balance_sacs' => $newBalanceSacs,
                    'balance_kg'   => $newBalanceKg,
                    'position'     => $request->position,
                    'observation'  => $request->observation,
                    'movement_date' => $request->movement_date,
                    'photo_base64' => $request->photo_base64 ?? null,
                    'signature_base64' => $request->signature_base64 ?? null,
                    'client_ref'   => $clientRef,
                ]);
                $movement->save();

                // Stock officiel inchangé : en attente de vérification inspecteur/DTL/DG.

                Log::info('Mouvement de stock créé (en attente de vérification)', [
                    'user_id' => $user->id,
                    'warehouse_id' => $request->warehouse_id,
                    'reference' => $ref,
                    'type' => $type,
                    'sacs' => $sacs,
                ]);

                return [
                    'ref' => $ref,
                    'movement' => $movement,
                    'balance_sacs' => $newBalanceSacs,
                    'balance_kg' => $newBalanceKg,
                ];
            });
        } catch (\Illuminate\Http\Exceptions\HttpResponseException $e) {
            throw $e;
        } catch (\Throwable $e) {
            return response()->json(['message' => 'Erreur enregistrement : ' . $e->getMessage()], 500);
        }

        // Même chaîne de notification que le portail web : inspecteurs du
        // périmètre + supervision — les saisies APK ne doivent pas échapper
        // au workflow de contrôle.
        app(\App\Services\Magasin\WarehouseStockService::class)
            ->notifyMovementRecorded($user, (int) $request->warehouse_id, $type, $sacs, $result['ref']);

        return response()->json([
            'message' => 'Mouvement enregistré avec succès.',
            'reference' => $result['ref'],
            'balance_sacs' => $result['balance_sacs'],
            'balance_kg' => $result['balance_kg'],
            'movement' => $result['movement'],
        ], 201);
    }

    /**
     * Statistiques du magasinier
     */
    public function getStats(Request $request)
    {
        $user = $request->user();

        $today = now()->format('Y-m-d');
        $entriesToday = StockMovement::where('created_by', $user->id)
            ->whereIn('type', ['entry', 'in'])
            ->whereDate('created_at', $today)
            ->sum('quantity');

        $exitsToday = StockMovement::where('created_by', $user->id)
            ->whereIn('type', ['exit', 'out'])
            ->whereDate('created_at', $today)
            ->sum('quantity');

        $totalMovements = StockMovement::where('created_by', $user->id)->count();

        return response()->json([
            'entries_today_sacs' => $entriesToday,
            'exits_today_sacs'   => $exitsToday,
            'total_movements'    => $totalMovements,
        ]);
    }

    /**
     * Synchronisation (batch)
     */
    public function syncMovements(Request $request)
    {
        $request->validate([
            'movements' => 'required|array',
            'movements.*.warehouse_id' => 'required|integer',
            'movements.*.movement_date' => 'required|date',
            'movements.*.label' => 'required|string',
            'movements.*.movement_type' => 'required|in:entry,exit,adjustment,report',
            'movements.*.sacs' => 'required|numeric|min:0',
            'movements.*.kg' => 'required|numeric|min:0',
            'movements.*.client_ref' => 'nullable|string|max:100',
        ]);

        $user = $request->user();
        if ($resp = $this->warehouseWriteGuard($user)) {
            return $resp;
        }
        $results = [];
        $errors = [];

        foreach ($request->movements as $idx => $data) {
            // Contrôle d'accès par mouvement
            if ($this->denyWarehouseAccess($user, (int) $data['warehouse_id']) !== null) {
                $errors[] = ['index' => $idx, 'status' => 'rejected', 'message' => 'Magasin non autorisé'];
                continue;
            }

            // Idempotence : client_ref déjà enregistré -> confirmé sans doublon
            $clientRef = $data['client_ref'] ?? null;
            if ($clientRef) {
                $existing = StockMovement::where('reference', $clientRef)->first();
                if ($existing) {
                    $results[] = ['index' => $idx, 'reference' => $clientRef, 'status' => 'duplicate'];
                    continue;
                }
            }

            // Catalogue officiel : chaque ligne synchronisée est validée —
            // produit inexistant/inactif/format interdit = ligne rejetée.
            $resolution = app(\App\Services\Magasin\ProductCatalogService::class)
                ->resolveForMovementPayload($data, true);
            if (!$resolution['ok']) {
                $errors[] = ['index' => $idx, 'status' => 'rejected', 'message' => $resolution['message']];
                continue;
            }
            $data['product_id'] = $resolution['product_id'];
            $data['label'] = $resolution['label'];
            if (($resolution['format'] ?? 0) > 0 && ($data['sacs'] ?? 0) > 0) {
                $data['kg'] = (float) $data['sacs'] * (float) $resolution['format'];
            }

            try {
                $ref = DB::transaction(function () use ($data, $user, $clientRef, $resolution) {
                    Warehouse::where('id', $data['warehouse_id'])->lockForUpdate()->first();

                    $balance = $this->calculateBalance($data['warehouse_id']);
                    $newBalanceSacs = $balance['sacs'];
                    $newBalanceKg   = $balance['kg'];

                    if ($data['movement_type'] === 'entry' || $data['movement_type'] === 'report') {
                        $newBalanceSacs += $data['sacs'];
                        $newBalanceKg   += $data['kg'];
                    } else {
                        if ($data['sacs'] > $balance['sacs']) {
                            throw new \RuntimeException('Solde insuffisant (' . $balance['sacs'] . ')');
                        }
                        if ($manque = app(\App\Services\Magasin\WarehouseStockService::class)->productShortage((int) $data['warehouse_id'], (string) $data['label'], (float) $data['sacs'], (int) $data['product_id'])) {
                            throw new \RuntimeException($manque);
                        }
                        $newBalanceSacs -= $data['sacs'];
                        $newBalanceKg   -= $data['kg'];
                    }

                    $ref = $clientRef ?: 'STK-' . strtoupper(Str::random(8));

                    StockMovement::create(array_merge([
                        'warehouse_id'    => $data['warehouse_id'],
                        'type'            => $data['movement_type'],
                        'quantity'        => $data['sacs'],
                        'quantity_before' => $balance['sacs'],
                        'quantity_after'  => $newBalanceSacs,
                        'reason'          => $data['label'],
                        'reference'       => $ref,
                        'created_by'      => $user->id,
                        'status'          => 'en_attente',
                        'metadata'        => json_encode([
                            'product_id' => $data['product_id'],
                            'format' => $resolution['format'],
                            'format_unit' => $resolution['unit'],
                            'entry_sacs' => in_array($data['movement_type'], ['entry', 'report']) ? $data['sacs'] : 0,
                            'entry_kg'   => in_array($data['movement_type'], ['entry', 'report']) ? $data['kg'] : 0,
                            'exit_sacs'  => $data['movement_type'] === 'exit' ? $data['sacs'] : 0,
                            'exit_kg'    => $data['movement_type'] === 'exit' ? $data['kg'] : 0,
                            'balance_sacs' => $newBalanceSacs,
                            'balance_kg'   => $newBalanceKg,
                            'position'     => $data['position'] ?? null,
                            'observation'  => $data['observation'] ?? null,
                            'movement_date' => $data['movement_date'],
                            'client_ref'   => $clientRef,
                        ]),
                    ], $this->catalogMovementAttributes((int) $data['product_id'], $resolution)));

                    // Stock officiel inchangé : en attente de vérification.

                    return $ref;
                });

                // Mouvement synchronisé depuis le mode hors connexion : même
                // chaîne de contrôle qu'une saisie directe.
                app(\App\Services\Magasin\WarehouseStockService::class)
                    ->notifyMovementRecorded($user, (int) $data['warehouse_id'], $data['movement_type'], (float) $data['sacs'], $ref);

                $results[] = ['index' => $idx, 'reference' => $ref, 'status' => 'synced'];
            } catch (\Throwable $e) {
                $errors[] = ['index' => $idx, 'status' => 'rejected', 'message' => $e->getMessage()];
            }
        }

        return response()->json([
            'synced' => count(array_filter($results, fn($r) => $r['status'] === 'synced')),
            'errors' => $errors,
            'results' => $results,
        ]);
    }

    /**
     * Liste des produits autorisés + formats de sacs (kg)
     */
    public function getProducts(Request $request)
    {
        // Catalogue officiel centralisé : mêmes données pour le Web et les
        // deux APK (service partagé, aucun catalogue parallèle).
        $products = collect(app(\App\Services\Magasin\WarehouseStockService::class)->products())
            ->map(fn ($p) => [
                'id'         => $p['id'],
                'name'       => $p['name'],
                'category'   => $p['category'],
                'unit'       => $p['unit'],
                'formats_kg' => $p['formats_kg'],
                'container_label' => $p['container_label'] ?? null,
                'image_url'  => $p['image_url'] ?? null,
            ]);

        return response()->json(['products' => $products]);
    }

    /**
     * Transfert inter-magasin
     */
    public function storeTransfer(Request $request)
    {
        $request->validate([
            'warehouse_id' => 'required|exists:warehouses,id',
            'destination_warehouse_id' => 'required|exists:warehouses,id|different:warehouse_id',
            'movement_date' => 'required|date',
            'label' => 'required|string|max:255',
            'sacs' => 'required|numeric|min:1',
            'kg' => 'required|numeric|min:1',
            'observation' => 'nullable|string|max:1000',
            'client_ref' => 'nullable|string|max:100',
        ]);

        $user = $request->user();
        if ($resp = $this->warehouseWriteGuard($user)) {
            return $resp;
        }

        // Catalogue officiel : le produit est obligatoire pour un transfert
        // et conservé dans les deux jambes (même product_id source/destination).
        $catalog = app(\App\Services\Magasin\ProductCatalogService::class);
        $resolution = $catalog->resolveForMovementPayload($request->all(), true);
        if (!$resolution['ok']) {
            return response()->json(['message' => $resolution['message']], 422);
        }
        $productId = $resolution['product_id'];
        $format = (float) $resolution['format'];
        $request->merge(['label' => $resolution['label']]);

        $sacs = (float) $request->sacs;
        $kg   = $sacs > 0 ? $sacs * $format : (float) $request->kg;

        if ($resp = $this->denyWarehouseAccess($user, (int) $request->warehouse_id)) {
            return $resp;
        }
        // Pas de contrôle d'accès sur la destination : la réception
        // sera confirmée par le magasinier du magasin destinataire.

        // Idempotence : un client_ref déjà utilisé renvoie le transfert existant
        $clientRef = $request->client_ref;
        if ($clientRef) {
            $existing = StockMovement::where('reference', $clientRef)->first();
            if ($existing) {
                return response()->json([
                    'message' => 'Transfert déjà enregistré.',
                    'reference' => $existing->reference,
                    'numero_transfert' => $existing->numero_transfert,
                    'duplicate' => true,
                ], 200);
            }
        }

        $ref = $clientRef ?: 'TRF-' . strtoupper(Str::random(8));
        $numeroTransfert = 'T-' . now()->format('Ymd') . '-' . strtoupper(Str::random(4));

        DB::beginTransaction();
        try {
            // Verrous sur les deux magasins (ordre déterministe pour éviter les deadlocks)
            Warehouse::whereIn('id', [$request->warehouse_id, $request->destination_warehouse_id])
                ->orderBy('id')->lockForUpdate()->get();

            $balanceSource = $this->calculateBalance($request->warehouse_id);
            if ($sacs > $balanceSource['sacs']) {
                DB::rollBack();
                return response()->json([
                    'message' => 'Solde insuffisant pour le transfert. Disponible : ' . $balanceSource['sacs'] . ' contenants'
                ], 422);
            }
            // Cohérence produit : la sortie porte sur le produit réellement
            // disponible dans le magasin source (riz ≠ huile).
            if ($manque = app(\App\Services\Magasin\WarehouseStockService::class)->productShortage((int) $request->warehouse_id, (string) $request->label, (float) $sacs, $productId)) {
                DB::rollBack();
                return response()->json(['message' => $manque], 422);
            }

            // Sortie du magasin source
            $newBalanceSource = $balanceSource['sacs'] - $sacs;
            $movementSource = StockMovement::create(array_merge([
                'warehouse_id'    => $request->warehouse_id,
                'stock_id'        => null,
                'type'            => 'transfer',
                'quantity'        => $sacs,
                'quantity_before' => $balanceSource['sacs'],
                'quantity_after'  => $newBalanceSource,
                'reason'          => $request->label . ' (Transfert vers: ' . Warehouse::find($request->destination_warehouse_id)->name . ')',
                'reference'       => $ref,
                'numero_transfert' => $numeroTransfert,
                'entrepot_destination_id' => $request->destination_warehouse_id,
                'created_by'      => $user->id,
                'status'          => 'en_attente',
                'metadata'        => json_encode([
                    'transfer_type' => 'out',
                    'client_ref' => $clientRef,
                    'product_id' => $productId,
                    'format' => $format,
                    'format_unit' => $resolution['unit'],
                    'destination_warehouse_id' => $request->destination_warehouse_id,
                    'destination_warehouse_name' => Warehouse::find($request->destination_warehouse_id)->name,
                    'entry_sacs' => 0,
                    'entry_kg'   => 0,
                    'exit_sacs'  => $sacs,
                    'exit_kg'    => $kg,
                    'balance_sacs' => $newBalanceSource,
                    'balance_kg'   => $newBalanceSource * ($kg / $sacs),
                    'observation'  => $request->observation,
                    'movement_date' => $request->movement_date,
                    'numero_transfert' => $numeroTransfert,
                ]),
            ], $this->catalogMovementAttributes($productId, $resolution)));

            // Entrée dans le magasin destination : même produit, même identifiant.
            $balanceDest = $this->calculateBalance($request->destination_warehouse_id);
            $newBalanceDest = $balanceDest['sacs'] + $sacs;
            $movementDest = StockMovement::create(array_merge([
                'warehouse_id'    => $request->destination_warehouse_id,
                'stock_id'        => null,
                'type'            => 'entry',
                'quantity'        => $sacs,
                'quantity_before' => $balanceDest['sacs'],
                'quantity_after'  => $newBalanceDest,
                'reason'          => $request->label . ' (Transfert depuis: ' . Warehouse::find($request->warehouse_id)->name . ')',
                'reference'       => $ref . '-IN',
                'numero_transfert' => $numeroTransfert,
                'entrepot_destination_id' => $request->warehouse_id,
                'created_by'      => $user->id,
                'status'          => 'en_attente',
            ], $this->catalogMovementAttributes($productId, $resolution)));
            $movementDest->metadata = json_encode([
                'transfer_type' => 'in',
                'product_id' => $productId,
                'format' => $format,
                'format_unit' => $resolution['unit'],
                'source_warehouse_id' => $request->warehouse_id,
                'source_warehouse_name' => Warehouse::find($request->warehouse_id)->name,
                'entry_sacs' => $sacs,
                'entry_kg'   => $kg,
                'exit_sacs'  => 0,
                'exit_kg'    => 0,
                'balance_sacs' => $newBalanceDest,
                'balance_kg'   => $newBalanceDest * ($kg / $sacs),
                'observation'  => $request->observation,
                'movement_date' => $request->movement_date,
                'numero_transfert' => $numeroTransfert,
            ]);
            $movementDest->save();

            // Stock officiel inchangé : les deux jambes restent 'en_attente'
            // (sortie vérifiée par l'inspecteur, réception confirmée par le
            // magasin destinataire, puis vérification).

            DB::commit();

            // Notifications identiques au portail web : inspecteurs des deux
            // magasins + magasinier destinataire.
            app(\App\Services\Magasin\WarehouseStockService::class)
                ->notifyTransferRecorded($user, (int) $request->warehouse_id, (int) $request->destination_warehouse_id, $sacs, $ref, $numeroTransfert);

            return response()->json([
                'message' => 'Transfert enregistré — en attente de vérification et de confirmation de réception.',
                'reference' => $ref,
                'numero_transfert' => $numeroTransfert,
                'source_balance_sacs' => $newBalanceSource,
                'dest_balance_sacs' => $newBalanceDest,
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Erreur transfert : ' . $e->getMessage()], 500);
        }
    }

    /**
     * Inventaire physique (comptage réel vs théorique)
     */
    public function storeInventory(Request $request)
    {
        $request->validate([
            'warehouse_id' => 'required|exists:warehouses,id',
            'movement_date' => 'required|date',
            'label' => 'required|string|max:255',
            'theoretical_sacs' => 'required|numeric|min:0',
            'actual_sacs' => 'required|numeric|min:0',
            'observation' => 'nullable|string|max:1000',
        ]);

        $user = $request->user();
        if ($resp = $this->warehouseWriteGuard($user)) {
            return $resp;
        }

        // Inventaire par produit : sélection officielle obligatoire.
        $catalog = app(\App\Services\Magasin\ProductCatalogService::class);
        $resolution = $catalog->resolveForMovementPayload($request->all(), true);
        if (!$resolution['ok']) {
            return response()->json(['message' => $resolution['message']], 422);
        }
        $productId = $resolution['product_id'];
        $format = (float) $resolution['format'];
        $formatUnit = $resolution['unit'];
        $request->merge(['label' => $resolution['label']]);

        if ($resp = $this->denyWarehouseAccess($user, (int) $request->warehouse_id)) {
            return $resp;
        }

        $theoretical = (float) $request->theoretical_sacs;
        $actual = (float) $request->actual_sacs;
        $diff = $actual - $theoretical;

        $ref = 'INV-' . strtoupper(Str::random(8));

        try {
            $inventory = DB::transaction(function () use ($request, $user, $theoretical, $actual, $diff, $ref, $productId, $format, $formatUnit, $resolution) {
                Warehouse::where('id', $request->warehouse_id)->lockForUpdate()->first();

                // Référence = stock officiel DU PRODUIT compté (même format),
                // pas le solde global du magasin.
                $stockService = app(\App\Services\Magasin\WarehouseStockService::class);
                $official = $stockService->productFormatBalance(
                    (int) $request->warehouse_id, $productId, $format, $formatUnit
                );

                $movement = StockMovement::create(array_merge([
                    'warehouse_id'    => $request->warehouse_id,
                    'stock_id'        => null,
                    'type'            => 'adjustment',
                    'quantity'        => abs($actual - $official),
                    'quantity_before' => $official,
                    'quantity_after'  => $actual,
                    'reason'          => $request->label . ' (Inventaire)',
                    'reference'       => $ref,
                    'raison_ajustement' => 'Inventaire physique',
                    'created_by'      => $user->id,
                    'status'          => 'en_attente',
                ], $this->catalogMovementAttributes($productId, $resolution)));

                $movement->metadata = json_encode([
                    'inventory_type' => true,
                    'product_id' => $productId,
                    'format' => $format,
                    'format_unit' => $formatUnit,
                    'theoretical_sacs' => $official,
                    'official_sacs' => $official,
                    'actual_sacs' => $actual,
                    'difference_sacs' => $actual - $official,
                    'observation' => $request->observation,
                    'movement_date' => $request->movement_date,
                ]);
                $movement->save();

                // Stock officiel inchangé : correction appliquée après
                // vérification par un responsable habilité (DTL/DG).

                return ['movement' => $movement, 'official' => $official];
            });
        } catch (\Throwable $e) {
            return response()->json(['message' => 'Erreur inventaire : ' . $e->getMessage()], 500);
        }

        $movement = $inventory['movement'];
        $official = $inventory['official'];

        // Validation réservée à la DTL, inspecteur du périmètre informé —
        // identique au portail web.
        app(\App\Services\Magasin\WarehouseStockService::class)
            ->notifyInventoryRecorded($user, (int) $request->warehouse_id, $official, $actual, $actual - $official, $ref);

        return response()->json([
            'message' => 'Inventaire enregistré.',
            'reference' => $ref,
            'product_id' => $productId,
            'theoretical_sacs' => $official,
            'actual_sacs' => $actual,
            'difference_sacs' => $actual - $official,
            'movement' => $movement,
        ], 201);
    }

    /**
     * État du stock par produit/format (agrégation depuis mouvements)
     */
    public function getStockStatus(Request $request)
    {
        $request->validate([
            'warehouse_id' => 'required|exists:warehouses,id',
        ]);

        $warehouseId = $request->input('warehouse_id');

        if ($resp = $this->denyWarehouseAccess($request->user(), (int) $warehouseId)) {
            return $resp;
        }

        // Délégation au service central : agrégation par produit officiel
        // (product_id prioritaire, fallback libellés legacy) et par format.
        // Même source de vérité que le portail magasinier web et les rapports.
        return response()->json(
            app(\App\Services\Magasin\WarehouseStockService::class)->stockStatus((int) $warehouseId)
        );
    }

    /**
     * Alertes de seuil (stock bas)
     */
    public function getAlerts(Request $request)
    {
        $user = $request->user();
        $threshold = $request->input('threshold', 100); // Seuil par défaut 100 sacs

        $query = Warehouse::where('status', 'active');

        if ($user->role === 'magasinier') {
            $query->whereHas('users', function ($q) use ($user) {
                $q->where('id', $user->id);
            });
        }

        // Inspecteur : alertes strictement limitées à son périmètre d'affectation.
        if ($user->role === 'inspecteur') {
            $scope = app(\App\Services\Magasin\WarehouseStockService::class)
                ->inspectorScopeWarehouseIds($user);
            $query->whereIn('id', $scope ?: [0]);
        }

        $warehouses = $query->get(['id', 'name', 'region', 'capacity', 'current_stock']);
        $alerts = [];

        foreach ($warehouses as $wh) {
            $percentage = $wh->capacity > 0 ? ($wh->current_stock / $wh->capacity) * 100 : 0;
            if ($wh->current_stock <= $threshold || $percentage <= 10) {
                $alerts[] = [
                    'warehouse_id' => $wh->id,
                    'warehouse_name' => $wh->name,
                    'region' => $wh->region,
                    'current_stock' => $wh->current_stock,
                    'capacity' => $wh->capacity,
                    'percentage' => round($percentage, 1),
                    'severity' => $percentage <= 5 ? 'critical' : ($percentage <= 10 ? 'warning' : 'info'),
                ];
            }
        }

        return response()->json([
            'alerts' => $alerts,
            'threshold' => $threshold,
            'count' => count($alerts),
        ]);
    }

    /**
     * Reçu d'un mouvement (traçabilité)
     */
    public function getReceipt(Request $request, $reference)
    {
        $movement = StockMovement::with(['creator:id,name', 'warehouse:id,name,region'])
            ->where('reference', $reference)
            ->first();

        if (!$movement) {
            return response()->json(['message' => 'Mouvement non trouvé.'], 404);
        }

        // Le reçu d'un magasin hors périmètre n'est pas lisible (inspecteur/magasinier).
        if ($resp = $this->denyWarehouseAccess($request->user(), (int) $movement->warehouse_id)) {
            return $resp;
        }

        $meta = json_decode($movement->metadata ?? '{}', true);

        return response()->json([
            'receipt' => [
                'reference' => $movement->reference,
                'numero_transfert' => $movement->numero_transfert,
                'type' => $movement->type,
                'type_label' => $this->movementTypeLabel($movement->type),
                'warehouse_name' => $movement->warehouse->name ?? '',
                'warehouse_region' => $movement->warehouse->region ?? '',
                'created_by' => $movement->creator->name ?? '',
                'created_at' => $movement->created_at->format('d/m/Y H:i:s'),
                'movement_date' => $meta['movement_date'] ?? $movement->created_at->format('Y-m-d'),
                'reason' => $movement->reason,
                'quantity_sacs' => $movement->quantity,
                'quantity_before' => $movement->quantity_before,
                'quantity_after' => $movement->quantity_after,
                'metadata' => $meta,
            ],
        ]);
    }

    /**
     * URL de la photo d'un produit à partir de son nom (correspondance exacte, puis par préfixe).
     */
    /**
     * Kits d'aide à préparer / prêts / remis pour les entrepôts du magasinier.
     * Émis par le DTL : le magasinier sait qui va venir et ce qu'il doit préparer.
     */
    public function getAidTickets(Request $request)
    {
        $user = $request->user();

        $warehouseIds = [];
        if ($user->role === 'magasinier') {
            $warehouseIds = Warehouse::whereIn('id', array_filter([$user->warehouse_id]))->pluck('id')->all();
            if (empty($warehouseIds) && $user->warehouse_id) {
                $warehouseIds = [$user->warehouse_id];
            }
        }

        $tickets = \App\Models\AidTicket::with(['items', 'publicRequest:id,tracking_code,full_name', 'warehouse:id,name'])
            ->whereIn('status', [\App\Models\AidTicket::STATUS_ISSUED, \App\Models\AidTicket::STATUS_COLLECTED])
            ->when($user->role === 'magasinier', function ($q) use ($warehouseIds) {
                // Ses entrepôts + les tickets en lieu libre (visibles par tous les magasiniers)
                $q->where(function ($sub) use ($warehouseIds) {
                    $sub->whereNull('warehouse_id');
                    if (!empty($warehouseIds)) {
                        $sub->orWhereIn('warehouse_id', $warehouseIds);
                    }
                });
            })
            ->orderByRaw('collected_at IS NULL DESC')  // non remis d'abord
            ->orderBy('created_at', 'desc')
            ->limit(100)
            ->get()
            ->map(fn ($t) => [
                'id' => $t->id,
                'ticket_code' => $t->ticket_code,
                'status' => $t->status,
                'ready' => $t->isReady(),
                'ready_at' => $t->ready_at?->toIso8601String(),
                'beneficiary' => $t->publicRequest?->full_name,
                'tracking_code' => $t->publicRequest?->tracking_code,
                'pickup_location' => $t->pickupLabel(),
                'pickup_date' => $t->pickup_date?->format('Y-m-d'),
                'pickup_instructions' => $t->pickup_instructions,
                'items' => $t->items->map(fn ($i) => [
                    'label' => $i->label,
                    'quantity' => (float) $i->quantity,
                    'unit' => $i->unit,
                ])->all(),
                'collected_at' => $t->collected_at?->toIso8601String(),
            ]);

        return response()->json(['success' => true, 'data' => $tickets]);
    }

    /**
     * Le magasinier a physiquement préparé le kit : il le marque « prêt ».
     * Le DTL est notifié ; le demandeur peut alors venir se faire scanner.
     */
    public function markAidTicketReady(Request $request, int $id)
    {
        $user = $request->user();
        $ticket = \App\Models\AidTicket::with('publicRequest')->find($id);

        if (!$ticket) {
            return response()->json(['success' => false, 'message' => 'Ticket introuvable.'], 404);
        }
        if ($ticket->status !== \App\Models\AidTicket::STATUS_ISSUED) {
            return response()->json(['success' => false, 'message' => 'Kit déjà remis ou ticket annulé.'], 422);
        }

        // Un magasinier simple ne marque que les kits de ses entrepôts (ou lieu libre)
        if ($user->role === 'magasinier' && $ticket->warehouse_id) {
            $mine = (int) $user->warehouse_id === (int) $ticket->warehouse_id;
            if (!$mine) {
                return response()->json(['success' => false, 'message' => 'Ce kit ne relève pas de votre entrepôt.'], 403);
            }
        }

        if (!$ticket->isReady()) {
            $ticket->update(['ready_at' => now(), 'ready_by' => $user->id]);

            // Le DTL est informé que le kit est prêt à être remis
            try {
                $demande = $ticket->publicRequest;
                $dtls = \App\Models\User::whereIn('role', ['dtl', 'admin', 'super_admin'])->where('is_active', true)->get();
                foreach ($dtls as $d) {
                    \App\Models\Notification::create([
                        'type' => 'kit_pret',
                        'title' => 'Kit prêt : ' . ($demande?->tracking_code ?? $ticket->ticket_code),
                        'message' => "Le kit {$ticket->ticket_code} est prêt à {$ticket->pickupLabel()} (préparé par {$user->name}). Le demandeur peut venir le récupérer.",
                        'icon' => 'fa-box-open',
                        'user_id' => $d->id,
                        'read' => false,
                        'data' => ['ticket_id' => $ticket->id, 'ticket_code' => $ticket->ticket_code],
                    ]);
                }
            } catch (\Throwable $e) {
                Log::warning('Notification kit prêt échouée: ' . $e->getMessage());
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Kit marqué comme prêt.',
            'data' => ['ticket_code' => $ticket->ticket_code, 'ready' => true, 'ready_at' => $ticket->fresh()->ready_at?->toIso8601String()],
        ]);
    }

    /**
     * Annulation du marquage « prêt » (erreur de manipulation), tant que le kit n'est pas remis.
     */
    public function unmarkAidTicketReady(Request $request, int $id)
    {
        $ticket = \App\Models\AidTicket::find($id);
        if (!$ticket) {
            return response()->json(['success' => false, 'message' => 'Ticket introuvable.'], 404);
        }
        if ($ticket->status !== \App\Models\AidTicket::STATUS_ISSUED) {
            return response()->json(['success' => false, 'message' => 'Kit déjà remis : impossible de modifier.'], 422);
        }
        $ticket->update(['ready_at' => null, 'ready_by' => null]);

        return response()->json(['success' => true, 'message' => 'Marquage « prêt » retiré.']);
    }


    private function productImageUrl(?string $name): ?string
    {
        static $map = null;
        if ($map === null) {
            $map = \App\Models\Product::whereNotNull('image')
                ->get(['name', 'image'])
                ->mapWithKeys(fn ($p) => [mb_strtolower(trim($p->name)) => $p->image_url])
                ->all();
        }

        $key = mb_strtolower(trim((string) $name));
        if ($key === '') return null;
        if (isset($map[$key])) return $map[$key];

        foreach ($map as $productName => $url) {
            if (str_starts_with($key, $productName) || str_starts_with($productName, $key)) {
                return $url;
            }
        }
        return null;
    }

    /**
     * Unité d'un produit ('kg' ou 'L') d'après son nom, null si inconnu.
     */
    private function productUnit(?string $name): ?string
    {
        static $map = null;
        if ($map === null) {
            $map = \App\Models\Product::get(['name', 'unit'])
                ->mapWithKeys(function ($p) {
                    $u = mb_strtolower(trim((string) $p->unit));
                    $liquid = $u === 'l' || str_starts_with($u, 'litre');
                    return [mb_strtolower(trim((string) $p->name)) => $liquid ? 'L' : 'kg'];
                })
                ->all();
        }

        $key = mb_strtolower(trim((string) $name));
        if ($key === '') return null;
        if (isset($map[$key])) return $map[$key];

        foreach ($map as $productName => $unit) {
            if (str_starts_with($key, $productName) || str_starts_with($productName, $key)) {
                return $unit;
            }
        }
        return null;
    }

    /**
     * Refuse l'accès à un magasin pour un magasinier qui n'y est pas rattaché.
     * Retourne une réponse 403 ou null si l'accès est autorisé.
     */
    /**
     * Garde d'écriture : seuls les acteurs « magasin » (magasinier, admin,
     * super_admin) peuvent saisir des mouvements. Un token inspecteur
     * (login/inspecteur) ne doit jamais créer de mouvement directement.
     */
    private function warehouseWriteGuard($user): ?\Illuminate\Http\JsonResponse
    {
        if (!$user || !in_array($user->role, ['magasinier', 'admin', 'super_admin'], true)) {
            return response()->json(['message' => 'Accès réservé aux acteurs magasin.'], 403);
        }
        return null;
    }

    private function denyWarehouseAccess($user, int $warehouseId): ?\Illuminate\Http\JsonResponse
    {
        if (!$user) {
            return response()->json(['message' => 'Non authentifié.'], 401);
        }

        if ($user->role === 'inspecteur') {
            // Un inspecteur ne consulte que les magasins de son périmètre
            // d'affectation — jamais les autres.
            $allowed = app(\App\Services\Magasin\WarehouseStockService::class)
                ->inspectorCanAccessWarehouse($user, $warehouseId);

            return $allowed
                ? null
                : response()->json(['message' => 'Magasin hors de votre périmètre de contrôle.'], 403);
        }

        if ($user->role !== 'magasinier') {
            return null; // admin / super_admin / dtl / dg : accès libre
        }

        $allowed = Warehouse::where('id', $warehouseId)
            ->whereHas('users', function ($q) use ($user) {
                $q->where('id', $user->id);
            })
            ->exists();

        return $allowed
            ? null
            : response()->json(['message' => 'Magasin non autorisé.'], 403);
    }

    private function movementTypeLabel($type)
    {
        $labels = [
            'entry' => 'Entrée de stock',
            'exit' => 'Sortie de stock',
            'in' => 'Entrée de stock',
            'out' => 'Sortie de stock',
            'adjustment' => 'Ajustement',
            'transfer' => 'Transfert',
            'report' => 'Report',
        ];
        return $labels[$type] ?? $type;
    }

    /**
     * Signe d'un mouvement : +1 entrée, -1 sortie, écart signé pour ajustement.
     * Convention canonique : entry/report/in = entrée, exit/out = sortie,
     * transfer = sortie (l'entrée destination est enregistrée en type 'entry').
     */
    private function signedQuantity(StockMovement $m): float
    {
        switch ($m->type) {
            case 'entry':
            case 'report':
            case 'in':
                return (float) $m->quantity;
            case 'exit':
            case 'out':
            case 'transfer':
                return -(float) $m->quantity;
            case 'adjustment':
                $diff = (float) $m->quantity_after - (float) $m->quantity_before;
                return $diff != 0.0 ? $diff : (float) $m->quantity;
            default:
                return 0.0;
        }
    }

    /**
     * Extrait le format et l'unité d'un libellé « Produit [25kg] » / « Huile [20L] ».
     * Retourne [valeur, 'kg'|'L'] ou null si non détecté.
     */
    private function parseFormatFromReason(?string $reason): ?array
    {
        if ($reason && preg_match('/\[(\d+)\s*(kg|L|litres?)\]/i', $reason, $mm)) {
            return [(int) $mm[1], strtolower($mm[2]) === 'kg' ? 'kg' : 'L'];
        }
        return null;
    }

    /**
     * Attributs de traçabilité produit pour tout mouvement créé par l'API :
     * product_id (si la colonne existe) + nom officiel dans la colonne legacy
     * « produit » pour la compatibilité des rapports historiques.
     *
     * @param array{product?:\App\Models\Product} $resolution
     */
    private function catalogMovementAttributes(?int $productId, array $resolution): array
    {
        $attributes = [];
        if (\Illuminate\Support\Facades\Schema::hasColumn('stock_movements', 'product_id') && $productId !== null) {
            $attributes['product_id'] = $productId;
        }
        if (\Illuminate\Support\Facades\Schema::hasColumn('stock_movements', 'produit') && isset($resolution['product'])) {
            $attributes['produit'] = $resolution['product']->name;
        }
        return $attributes;
    }

    private function calculateBalance($warehouseId)
    {
        // Solde officiel : uniquement les mouvements vérifiés (hors attentes/rejets).
        $movements = StockMovement::where('warehouse_id', $warehouseId)
            ->where(function ($q) {
                $q->whereNull('status')->orWhereNotIn('status', ['en_attente', 'rejetee', 'anomalie', 'rejected']);
            })
            ->get(['type', 'quantity', 'quantity_before', 'quantity_after', 'reason']);

        $sacs = 0;
        $units = [];
        foreach ($movements as $m) {
            $signed = $this->signedQuantity($m);
            $sacs += $signed;
            // Somme par unité réelle quand le libellé porte le format
            if (($fmt = $this->parseFormatFromReason($m->reason)) !== null) {
                [$val, $unit] = $fmt;
                $units[$unit] = ($units[$unit] ?? 0) + $signed * $val;
            }
        }

        return [
            'sacs'  => max(0, $sacs),
            'kg'    => max(0, $units['kg'] ?? 0),
            'units' => $units,
        ];
    }

    /**
     * Missions de sortie de stock affectées au magasinier par le DTL.
     * Admin/super_admin voient toutes les missions stock_exit actives.
     */
    public function getMissions(Request $request)
    {
        $user = $request->user();

        $query = \App\Models\RequestMission::where('type', \App\Models\RequestMission::TYPE_STOCK_EXIT)
            ->with('request:id,tracking_code,full_name,region,workflow_status');

        if ($user->role === 'magasinier') {
            $query->where('assigned_to', $user->id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        } else {
            $query->whereIn('status', ['affectee', 'en_cours']);
        }

        $missions = $query->orderBy('created_at', 'desc')->limit(50)->get()->map(function ($m) {
            return [
                'id' => $m->id,
                'tracking_code' => $m->request?->tracking_code,
                'demandeur' => $m->request?->full_name,
                'region' => $m->request?->region,
                'instructions' => $m->instructions,
                'status' => $m->status,
                'assigned_at' => $m->created_at?->toIso8601String(),
            ];
        });

        return response()->json(['missions' => $missions]);
    }

    /**
     * Déclarer l'exécution d'une mission de sortie de stock.
     * Le mouvement de stock doit avoir été enregistré via /movements ;
     * ce endpoint rattache le justificatif (référence mouvement) à la mission.
     */
    public function reportMission(Request $request, $id)
    {
        $request->validate([
            'movement_reference' => 'nullable|string|max:100',
            'report' => 'required|string|min:10|max:5000',
        ]);

        $user = $request->user();
        if ($resp = $this->warehouseWriteGuard($user)) {
            return $resp;
        }
        $mission = \App\Models\RequestMission::where('type', \App\Models\RequestMission::TYPE_STOCK_EXIT)
            ->findOrFail($id);

        // Seul le magasinier assigné (ou admin) peut clôturer la mission
        if ($user->role === 'magasinier' && $mission->assigned_to !== $user->id) {
            return response()->json(['message' => 'Mission non affectée à cet utilisateur.'], 403);
        }
        if (in_array($mission->status, ['terminee', 'annulee'], true)) {
            return response()->json(['message' => 'Mission déjà clôturée.'], 409);
        }

        // Vérifier que la référence de mouvement existe si fournie
        $movementId = null;
        if ($request->filled('movement_reference')) {
            $movement = StockMovement::where('reference', $request->movement_reference)->first();
            if (!$movement) {
                return response()->json(['message' => 'Référence de mouvement introuvable.'], 422);
            }
            // Le justificatif doit être une sortie de stock
            if (!in_array($movement->type, ['out', 'exit'], true)) {
                return response()->json(['message' => 'La référence doit correspondre à une sortie de stock.'], 422);
            }
            // Magasinier : le mouvement doit appartenir à un de ses magasins
            if ($resp = $this->denyWarehouseAccess($user, (int) $movement->warehouse_id)) {
                return $resp;
            }
            $movementId = $movement->id;
        }

        DB::transaction(function () use ($mission, $request, $movementId, $user) {
            $mission->update([
                'status' => 'terminee',
                'report' => $request->report,
                'completed_at' => now(),
            ]);

            if ($movementId) {
                StockMovement::where('id', $movementId)->update([
                    'public_request_id' => $mission->public_request_id,
                    'request_mission_id' => $mission->id,
                ]);
            }

            $mission->request?->logWorkflowAction(
                'Sortie de stock exécutée',
                "Mission #{$mission->id} clôturée par {$user->name} : {$request->report}",
                $user->id
            );
        });

        return response()->json(['message' => 'Mission clôturée avec justificatif.']);
    }
}
