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
        Schema::table('customers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('responsible_id');

            $table->string('guardian_name')->nullable()->after('birth_date');
            $table->string('guardian_cpf')->nullable()->after('guardian_name');
            $table->string('guardian_phone')->nullable()->after('guardian_cpf');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn(['guardian_name', 'guardian_cpf', 'guardian_phone']);

            $table->foreignId('responsible_id')->nullable()->constrained('customers')->nullOnDelete();
        });
    }
};
