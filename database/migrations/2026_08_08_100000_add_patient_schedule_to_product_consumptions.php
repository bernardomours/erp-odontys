<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Liga o consumo ao atendimento que o gerou. Sem isso não dá pra responder "de onde saiu
     * esse material?" — e num controle de estoque essa é a pergunta que sempre aparece
     * quando o número na tela não bate com a prateleira.
     */
    public function up(): void
    {
        Schema::table('product_consumptions', function (Blueprint $table) {
            $table->foreignId('patient_schedule_id')->nullable()->after('product_id')->constrained()->nullOnDelete();
            $table->foreignId('procedure_id')->nullable()->after('patient_schedule_id')->constrained()->nullOnDelete();

            $table->index(['clinic_id', 'consumption_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('product_consumptions', function (Blueprint $table) {
            $table->dropIndex(['clinic_id', 'consumption_date']);
            $table->dropConstrainedForeignId('procedure_id');
            $table->dropConstrainedForeignId('patient_schedule_id');
        });
    }
};
