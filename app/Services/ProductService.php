<?php

namespace App\Services;

use App\Models\Product;
use App\Models\User;
use App\Jobs\SendLowStockAlert;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use App\Imports\ProductsImport;

class ProductService
{
    /**
     * Create a new product
     */
    public function createProduct(array $data, User $user): Product
    {
        DB::beginTransaction();

        try {
            // Set vendor_id
            $data['vendor_id'] = $user->isVendor() ? $user->id : ($data['vendor_id'] ?? null);

            // Create product
            $product = Product::create($data);

            // Check low stock and dispatch alert if needed
            if ($product->isLowStock()) {
                SendLowStockAlert::dispatch($product);
            }

            DB::commit();

            return $product;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Update product
     */
    public function updateProduct(Product $product, array $data): Product
    {
        DB::beginTransaction();

        try {
            $oldQuantity = $product->stock_quantity;

            $product->update($data);

            // Check if stock quantity changed
            if (isset($data['stock_quantity']) && $data['stock_quantity'] != $oldQuantity) {
                $quantityChange = $data['stock_quantity'] - $oldQuantity;

                // Log inventory change
                $product->inventoryLogs()->create([
                    'type' => $quantityChange > 0 ? 'restock' : 'adjustment',
                    'quantity_before' => $oldQuantity,
                    'quantity_change' => $quantityChange,
                    'quantity_after' => $data['stock_quantity'],
                    'reason' => 'Manual stock update',
                    'user_id' => auth()->id(),
                ]);

                // Check low stock
                if ($product->isLowStock()) {
                    SendLowStockAlert::dispatch($product);
                }
            }

            DB::commit();

            return $product;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Import products from CSV
     */
    public function importFromCsv(UploadedFile $file, User $user): array
    {
        DB::beginTransaction();

        try {
            $import = new ProductsImport($user);
            Excel::import($import, $file);

            DB::commit();

            return [
                'total' => $import->getRowCount(),
                'successful' => $import->getSuccessCount(),
                'failed' => $import->getFailedCount(),
                'errors' => $import->getErrors(),
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            throw new \Exception('CSV import failed: ' . $e->getMessage());
        }
    }

    /**
     * Search products using Elasticsearch (if enabled)
     */
    public function searchProducts(string $query, array $filters = []): array
    {
        if (!config('services.elasticsearch.enabled')) {
            // Fallback to database search
            return $this->databaseSearch($query, $filters);
        }

        // Elasticsearch search implementation
        return $this->elasticsearchSearch($query, $filters);
    }

    /**
     * Database search fallback
     */
    protected function databaseSearch(string $query, array $filters): array
    {
        $results = Product::search($query)
            ->when(isset($filters['category']), function ($q) use ($filters) {
                $q->byCategory($filters['category']);
            })
            ->when(isset($filters['is_active']), function ($q) use ($filters) {
                $q->where('is_active', $filters['is_active']);
            })
            ->active()
            ->paginate(15);

        return $results->toArray();
    }

    /**
     * Elasticsearch search implementation
     */
    protected function elasticsearchSearch(string $query, array $filters): array
    {
        // Placeholder for Elasticsearch implementation
        // This would use elasticsearch/elasticsearch package
        return [];
    }

    /**
     * Check and alert low stock products
     */
    public function checkLowStockProducts(): void
    {
        $lowStockProducts = Product::lowStock()
            ->where('track_inventory', true)
            ->get();

        foreach ($lowStockProducts as $product) {
            SendLowStockAlert::dispatch($product);
        }
    }

    /**
     * Bulk update product prices
     */
    public function bulkUpdatePrices(array $updates): int
    {
        DB::beginTransaction();

        try {
            $count = 0;

            foreach ($updates as $update) {
                $product = Product::find($update['id']);

                if ($product) {
                    $product->update([
                        'price' => $update['price'],
                        'compare_price' => $update['compare_price'] ?? null,
                    ]);
                    $count++;
                }
            }

            DB::commit();

            return $count;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Get product analytics
     */
    public function getProductAnalytics(Product $product): array
    {
        return [
            'total_sales' => $product->sales_count,
            'total_views' => $product->view_count,
            'conversion_rate' => $product->view_count > 0
                ? round(($product->sales_count / $product->view_count) * 100, 2)
                : 0,
            'average_rating' => $product->rating,
            'total_reviews' => $product->review_count,
            'current_stock' => $product->stock_quantity,
            'stock_status' => $product->inStock() ? 'In Stock' : 'Out of Stock',
            'is_low_stock' => $product->isLowStock(),
            'revenue' => $product->orderItems()->sum(DB::raw('quantity * unit_price')),
        ];
    }
}
