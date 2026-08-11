<?php

namespace App\Support;

use App\Models\PatientSchedule;
use App\Models\ProductConsumption;

/**
 * A baixa dos materiais que o procedimento consome.
 *
 * Isto morava dentro de "Faturar e Finalizar", o que amarrava o estoque ao caixa. São coisas
 * diferentes: o material sai da prateleira porque o **atendimento aconteceu**, não porque o
 * dinheiro entrou. A diferença ficou visível quando o orçamento passou a faturar antes: um
 * atendimento de orçamento aprovado é concluído sem faturar, e o material precisava sair
 * mesmo assim.
 *
 * Então a baixa é disparada por **concluir o atendimento**, seja qual for o caminho.
 */
class MaterialWriteOff
{
    /**
     * Dá baixa nos materiais do procedimento do agendamento.
     *
     * **Idempotente**: se o agendamento já tem consumo registrado, não faz nada. Faturar
     * conclui o atendimento, então sem essa trava os dois caminhos baixariam duas vezes o
     * mesmo material.
     *
     * **Estoque insuficiente não bloqueia.** O atendimento já aconteceu e o material já foi
     * usado — travar aqui transformaria um cadastro desatualizado num bloqueio de caixa. O
     * saldo pode ficar negativo, e é isso que sinaliza a divergência entre o sistema e a
     * prateleira na tela de Produtos.
     */
    public static function forSchedule(PatientSchedule $patientSchedule, ?int $userId = null): void
    {
        if ($patientSchedule->productConsumptions()->exists()) {
            return;
        }

        $procedure = $patientSchedule->procedure()->with('products')->first();

        if (! $procedure || $procedure->products->isEmpty()) {
            return;
        }

        foreach ($procedure->products as $product) {
            $quantidade = (float) $product->pivot->quantity;

            if ($quantidade <= 0) {
                continue;
            }

            ProductConsumption::create([
                'clinic_id' => $patientSchedule->clinic_id,
                'product_id' => $product->id,
                'patient_schedule_id' => $patientSchedule->id,
                'procedure_id' => $procedure->id,
                'quantity' => $quantidade,
                'consumption_date' => now()->toDateString(),
                'reason' => "Atendimento de {$procedure->name}",
                'user_id' => $userId,
            ]);

            $product->decrement('current_stock', $quantidade);
        }
    }
}
