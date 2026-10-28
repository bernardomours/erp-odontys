<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Qual recebimento quitou cada item do orçamento.
 *
 * O paciente paga conforme o tratamento anda: R$ 550 hoje pela limpeza e duas
 * restaurações, o resto nas próximas visitas. Sem este vínculo, a tela de
 * receber voltaria a oferecer os mesmos procedimentos na visita seguinte — e
 * cobrar duas vezes a mesma restauração é o erro mais fácil de cometer e o mais
 * constrangedor de descobrir.
 *
 * Aponta para a **parcela**, não para a entrada, porque é a parcela que carrega
 * a data e o valor do que entrou. `nullOnDelete`: estornar o recebimento
 * devolve o item para a lista de "a receber" em vez de apagar a linha do
 * orçamento, que é documento do que foi combinado com o paciente.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('treatment_plan_items', function (Blueprint $table) {
            $table->foreignId('paid_installment_id')
                ->nullable()
                ->after('patient_schedule_id')
                ->constrained('installments')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('treatment_plan_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('paid_installment_id');
        });
    }
};
