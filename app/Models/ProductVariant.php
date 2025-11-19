<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductVariant extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'product_id',
        'sku',
        'name',
        'attributes',
        'price',
        'compare_price',
        'stock_quantity',
        'barcode',
        'weight',
        'image',
        'is_active',
        'position',
    ];

    protected $casts = [
        'attributes' => 'array',
        'price' => 'decimal:2',
        'compare_price' => 'decimal:2',
        'weight' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class, 'variant_id');
    }

    public function inventoryLogs()
    {
        return $this->hasMany(InventoryLog::class, 'variant_id');
    }

    /**
     * Check if variant is in stock
     */
    public function inStock(): bool
    {
        return $this->stock_quantity > 0;
    }

    /**
     * Decrease stock quantity
     */
    public function decreaseStock(int $quantity, ?int $orderId = null): void
    {
        $quantityBefore = $this->stock_quantity;
        $this->decrement('stock_quantity', $quantity);
        $this->refresh();

        $this->inventoryLogs()->create([
            'product_id' => $this->product_id,
            'order_id' => $orderId,
            'type' => 'sale',
            'quantity_before' => $quantityBefore,
            'quantity_change' => -$quantity,
            'quantity_after' => $this->stock_quantity,
            'reference' => $orderId ? "Order #$orderId" : null,
        ]);
    }

    /**
     * Increase stock quantity
     */
    public function increaseStock(int $quantity, string $type = 'restock'): void
    {
        $quantityBefore = $this->stock_quantity;
        $this->increment('stock_quantity', $quantity);
        $this->refresh();

        $this->inventoryLogs()->create([
            'product_id' => $this->product_id,
            'type' => $type,
            'quantity_before' => $quantityBefore,
            'quantity_change' => $quantity,
            'quantity_after' => $this->stock_quantity,
        ]);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
