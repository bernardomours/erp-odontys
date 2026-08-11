<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Quantidade de material vira decimal em todo o caminho.
     *
     * `products.unit` sempre permitiu kg, ml, cx — mas o estoque era inteiro, então comprar
     * 3 kg de algodão e consumir 0,8 kg numa sessão truncaria a diferença sem avisar. Três
     * casas cobrem grama e mililitro sem exagero.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->decimal('current_stock', 12, 3)->default(0)->change();
            $table->decimal('minimum_stock', 12, 3)->default(5)->change();
        });

        Schema::table('product_consumptions', function (Blueprint $table) {
            $table->decimal('quantity', 12, 3)->change();
        });

        Schema::table('product_purchases', function (Blueprint $table) {
            $table->decimal('quantity', 12, 3)->change();
        });

        // A receita do procedimento já era decimal; só alinha a precisão com o resto.
        Schema::table('procedure_product', function (Blueprint $table) {
            $table->decimal('quantity', 12, 3)->default(1)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->integer('current_stock')->default(0)->change();
            $table->integer('minimum_stock')->default(5)->change();
        });

        Schema::table('product_consumptions', function (Blueprint $table) {
            $table->integer('quantity')->change();
        });

        Schema::table('product_purchases', function (Blueprint $table) {
            $table->integer('quantity')->change();
        });

        Schema::table('procedure_product', function (Blueprint $table) {
            $table->decimal('quantity', 10, 2)->default(1)->change();
        });
    }
};
