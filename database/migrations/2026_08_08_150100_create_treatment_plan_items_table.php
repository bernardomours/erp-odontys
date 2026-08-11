<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('treatment_plan_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('treatment_plan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete();

            // nullOnDelete e não cascade: apagar um procedimento do catálogo não pode
            // evaporar linhas de um orçamento já apresentado ao paciente. O nome e o preço
            // ficam congelados abaixo justamente pra sobreviver a isso.
            $table->foreignId('procedure_id')->nullable()->constrained()->nullOnDelete();
            $table->string('description');

            // Dente/face são opcionais: nem tudo é por face (clareamento, documentação).
            $table->string('tooth_number', 3)->nullable();
            $table->string('surface', 20)->nullable();

            $table->decimal('quantity', 8, 2)->default(1);
            // Congelado no momento em que o item entra: reajuste no catálogo não pode mudar
            // orçamento já feito.
            $table->decimal('unit_price', 12, 2);
            $table->decimal('total', 12, 2);

            // Preenchido quando o item vira agendamento — é o que impede faturar duas vezes.
            $table->foreignId('patient_schedule_id')->nullable()->constrained()->nullOnDelete();

            $table->timestamps();

            $table->index('patient_schedule_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('treatment_plan_items');
    }
};
