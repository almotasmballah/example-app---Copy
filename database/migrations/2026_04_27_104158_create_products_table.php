<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id(); // معرف تلقائي
            $table->string('name'); // اسم المنتج
            $table->decimal('price', 10, 2); // السعر
            $table->integer('stock')->default(100); // الكمية المتاحة
            $table->integer('initial_stock')->default(0);
            $table->integer('current_stock')->default(0);
            $table->timestamps(); // حقول created_at و updated_at
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
