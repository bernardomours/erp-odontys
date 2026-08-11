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
        Schema::table('expenses', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('clinic_id')->constrained()->nullOnDelete();
            $table->foreignId('product_purchase_id')->nullable()->after('user_id')->constrained()->nullOnDelete()->unique();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('product_purchase_id');
            $table->dropConstrainedForeignId('user_id');
        });
    }
};
