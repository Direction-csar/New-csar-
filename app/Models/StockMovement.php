<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class StockMovement extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'stock_id',
        'warehouse_id',
        'type',
        'quantity',
        'quantity_before',
        'quantity_after',
        'reason',
        'reference',
        'created_by',
        'product_id',
        'produit',
        'unite',
        'prix_unitaire',
        'total',
        'responsable',
        'motif',
        'date_mouvement',
        'fournisseur',
        'numero_facture',
        'destinataire',
        'numero_bon',
        'numero_transfert',
        'entrepot_destination_id',
        'raison_ajustement',
        'metadata',
        'public_request_id',
        'request_mission_id',
        'stock_operation_id',
        'status',
        'validated_by',
        'validated_at',
        'rejection_reason',
    ];

    protected $casts = [
        'quantity' => 'decimal:2',
        'quantity_before' => 'decimal:2',
        'quantity_after' => 'decimal:2',
        'validated_at' => 'datetime',
    ];

    /**
     * Produit officiel du catalogue CSAR.
     */
    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Opération de stock à l'origine du mouvement (circuit DG→DTL→Inspecteur→Magasinier).
     */
    public function stockOperation()
    {
        return $this->belongsTo(StockOperation::class, 'stock_operation_id');
    }

    /**
     * Relation avec l'entrepôt
     */
    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    /**
     * Relation avec le stock
     */
    public function stock()
    {
        return $this->belongsTo(Stock::class);
    }

    /**
     * Relation avec l'utilisateur créateur
     */
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Scope pour filtrer par entrepôt
     */
    public function scopeForWarehouse($query, $warehouseId)
    {
        return $query->where('warehouse_id', $warehouseId);
    }

    /**
     * Scope pour filtrer par type de mouvement
     */
    public function scopeOfType($query, $type)
    {
        return $query->where('type', $type);
    }

    /**
     * Scope pour filtrer par période
     */
    public function scopeInPeriod($query, $startDate, $endDate)
    {
        return $query->whereBetween('created_at', [$startDate, $endDate]);
    }

    // Accessors
    public function getQuantityFormattedAttribute()
    {
        return number_format($this->quantity, 0, ',', ' ');
    }

    public function getTypeFormattedAttribute()
    {
        return ucfirst($this->type);
    }
}
