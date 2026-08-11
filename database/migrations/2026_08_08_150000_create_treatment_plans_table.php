<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('treatment_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            // Quem orçou. nullOnDelete: o orçamento é registro da clínica e sobrevive à
            // saída do profissional — perder o histórico junto com o usuário seria pior.
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();

            // Sequencial por clínica: é o número que o paciente vê no documento impresso.
            $table->unsignedInteger('number');

            $table->string('status')->default('draft'); // draft | approved | rejected
            $table->date('valid_until')->nullable();

            // Totais persistidos e recalculados quando os itens mudam, pra listagem e PDF
            // lerem um número só em vez de somar os filhos linha a linha.
            $table->decimal('items_total', 12, 2)->default(0);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('total_amount', 12, 2)->default(0);

            $table->text('notes')->nullable();
            $table->timestamp('approved_at')->nullable();

            // Unique: um orçamento aprovado gera exatamente uma entrada financeira. Mesma
            // trava de revenues.patient_schedule_id — duplicidade de caixa morre no banco.
            $table->foreignId('revenue_id')->nullable()->unique()->constrained()->nullOnDelete();

            $table->timestamps();

            $table->unique(['clinic_id', 'number']);
            $table->index(['clinic_id', 'status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('treatment_plans');
    }
};
