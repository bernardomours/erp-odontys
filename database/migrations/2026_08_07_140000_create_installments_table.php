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
        Schema::create('installments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete();

            /*
             * Exatamente uma das duas é preenchida — a parcela é de uma entrada OU de uma
             * saída. Duas FKs reais em vez de relação polimórfica pra manter o
             * cascadeOnDelete de verdade: parcela órfã em módulo financeiro é dado
             * corrompido silencioso. E por ser tabela única, o fluxo de caixa do mês sai
             * numa query só.
             */
            $table->foreignId('revenue_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('expense_id')->nullable()->constrained()->cascadeOnDelete();

            $table->unsignedSmallInteger('number');
            $table->unsignedSmallInteger('total'); // desnormalizado: exibe "3/12" sem join
            $table->decimal('amount', 10, 2);
            $table->date('due_date');

            $table->string('status', 10)->default('pending');
            $table->date('payment_date')->nullable();
            $table->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();

            // É exatamente a leitura das telas de Entradas/Saídas: por clínica, por situação,
            // ordenado por vencimento.
            $table->index(['clinic_id', 'status', 'due_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('installments');
    }
};
