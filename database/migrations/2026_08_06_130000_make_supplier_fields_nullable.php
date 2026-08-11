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
        Schema::table('suppliers', function (Blueprint $table) {
            $table->string('cpf_cnpj')->nullable()->change();
            $table->string('phone')->nullable()->change();
            $table->string('zip_code', 8)->nullable()->change();
            $table->string('street')->nullable()->change();
            $table->string('neighborhood')->nullable()->change();
            $table->string('number')->nullable()->change();
            $table->string('city')->nullable()->change();
            $table->string('state', 2)->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('suppliers', function (Blueprint $table) {
            $table->string('cpf_cnpj')->nullable(false)->change();
            $table->string('phone')->nullable(false)->change();
            $table->string('zip_code', 8)->nullable(false)->change();
            $table->string('street')->nullable(false)->change();
            $table->string('neighborhood')->nullable(false)->change();
            $table->string('number')->nullable(false)->change();
            $table->string('city')->nullable(false)->change();
            $table->string('state', 2)->nullable(false)->change();
        });
    }
};
