<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('inventory_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->onDelete('cascade');
            $table->foreignId('variant_id')->nullable()->constrained('product_variants')->onDelete('cascade');
            $table->foreignId('order_id')->nullable()->constrained()->onDelete('set null');
            $table->foreignId('user_id')->nullable()->constrained()->onDelete('set null');

            $table->enum('type', [
                'sale',
                'restock',
                'adjustment',
                'return',
                'damage',
                'transfer'
            ]);

            $table->integer('quantity_before');
            $table->integer('quantity_change');
            $table->integer('quantity_after');

            $table->string('reference')->nullable(); // Order number, PO number, etc.
            $table->text('reason')->nullable();
            $table->json('meta_data')->nullable();

            $table->timestamps();

            // Indexes
            $table->index('product_id');
            $table->index('variant_id');
            $table->index('order_id');
            $table->index('type');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inventory_logs');
    }
};
