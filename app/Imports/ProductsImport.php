<?php

namespace App\Imports;

use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\SkipsFailures;
use Maatwebsite\Excel\Concerns\SkipsOnFailure;

class ProductsImport implements
    ToCollection,
    WithHeadingRow,
    WithValidation,
    SkipsEmptyRows,
    SkipsOnFailure
{
    use SkipsFailures;

    protected User $vendor;
    protected int $rowCount = 0;
    protected int $successCount = 0;
    protected int $failedCount = 0;
    protected array $errors = [];

    public function __construct(User $vendor)
    {
        $this->vendor = $vendor;
    }

    /**
     * Process the collection
     */
    public function collection(Collection $rows): void
    {
        foreach ($rows as $index => $row) {
            $this->rowCount++;

            try {
                $this->createProduct($row);
                $this->successCount++;
            } catch (\Exception $e) {
                $this->failedCount++;
                $this->errors[] = [
                    'row' => $index + 2, // +2 for header and 0-index
                    'error' => $e->getMessage(),
                    'data' => $row->toArray(),
                ];
            }
        }
    }

    /**
     * Create product from row data
     */
    protected function createProduct(Collection $row): void
    {
        $data = [
            'vendor_id' => $this->vendor->id,
            'name' => $row['name'],
            'sku' => $row['sku'],
            'slug' => Str::slug($row['name']),
            'description' => $row['description'] ?? null,
            'short_description' => $row['short_description'] ?? null,
            'price' => (float) $row['price'],
            'cost_price' => isset($row['cost_price']) ? (float) $row['cost_price'] : null,
            'compare_price' => isset($row['compare_price']) ? (float) $row['compare_price'] : null,
            'stock_quantity' => (int) ($row['stock_quantity'] ?? 0),
            'low_stock_threshold' => (int) ($row['low_stock_threshold'] ?? 10),
            'track_inventory' => isset($row['track_inventory'])
                ? filter_var($row['track_inventory'], FILTER_VALIDATE_BOOLEAN)
                : true,
            'barcode' => $row['barcode'] ?? null,
            'weight' => isset($row['weight']) ? (float) $row['weight'] : null,
            'weight_unit' => $row['weight_unit'] ?? 'kg',
            'category' => $row['category'] ?? null,
            'tags' => isset($row['tags']) ? explode(',', $row['tags']) : null,
            'is_active' => isset($row['is_active'])
                ? filter_var($row['is_active'], FILTER_VALIDATE_BOOLEAN)
                : true,
            'is_featured' => isset($row['is_featured'])
                ? filter_var($row['is_featured'], FILTER_VALIDATE_BOOLEAN)
                : false,
            'published_at' => now(),
        ];

        Product::create($data);
    }

    /**
     * Validation rules
     */
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'sku' => 'required|string|unique:products,sku',
            'price' => 'required|numeric|min:0',
            'stock_quantity' => 'nullable|integer|min:0',
            'weight' => 'nullable|numeric|min:0',
        ];
    }

    /**
     * Custom validation messages
     */
    public function customValidationMessages(): array
    {
        return [
            'name.required' => 'Product name is required',
            'sku.required' => 'SKU is required',
            'sku.unique' => 'SKU already exists',
            'price.required' => 'Price is required',
            'price.numeric' => 'Price must be a number',
        ];
    }

    /**
     * Get row count
     */
    public function getRowCount(): int
    {
        return $this->rowCount;
    }

    /**
     * Get success count
     */
    public function getSuccessCount(): int
    {
        return $this->successCount;
    }

    /**
     * Get failed count
     */
    public function getFailedCount(): int
    {
        return $this->failedCount;
    }

    /**
     * Get errors
     */
    public function getErrors(): array
    {
        return $this->errors;
    }
}

// =============================================================================

// Example CSV format for product import
// Save this as: storage/app/sample-products.csv
