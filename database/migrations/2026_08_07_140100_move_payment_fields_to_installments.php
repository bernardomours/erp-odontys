<?php

use Carbon\CarbonImmutable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Gera as parcelas dos lançamentos que já existem e só então remove as colunas de
     * pagamento do pai. A ordem importa: apagar antes de migrar perderia o histórico.
     */
    public function up(): void
    {
        // `installments` (quantidade) passa a se chamar `installments_count`, pra liberar o
        // nome pra relação com a tabela de parcelas.
        Schema::table('revenues', function (Blueprint $table) {
            $table->renameColumn('installments', 'installments_count');
        });

        Schema::table('expenses', function (Blueprint $table) {
            $table->renameColumn('installments', 'installments_count');
        });

        $this->migrar('revenues', 'revenue_id');
        $this->migrar('expenses', 'expense_id');

        Schema::table('revenues', function (Blueprint $table) {
            $table->dropColumn(['installment_amount', 'payment_date']);
        });

        Schema::table('expenses', function (Blueprint $table) {
            $table->dropColumn(['installment_amount', 'payment_date', 'due_date']);
        });
    }

    private function migrar(string $tabela, string $fk): void
    {
        DB::table($tabela)->orderBy('id')->chunkById(200, function ($lancamentos) use ($tabela, $fk) {
            $linhas = [];

            foreach ($lancamentos as $lancamento) {
                $quantidade = max(1, (int) ($lancamento->installments_count ?? 1));
                $pago = $lancamento->status === 'paid';

                // Base do vencimento: a saída já tinha due_date; a entrada, não — usa a data
                // de lançamento, que é o mais próximo da intenção original.
                $base = CarbonImmutable::parse(
                    ($tabela === 'expenses' ? $lancamento->due_date : null) ?? $lancamento->created_at
                )->startOfDay();

                $centavos = (int) round((float) $lancamento->total_amount * 100);
                $porParcela = intdiv($centavos, $quantidade);

                for ($n = 1; $n <= $quantidade; $n++) {
                    $valor = $n === $quantidade
                        ? $centavos - ($porParcela * ($quantidade - 1))
                        : $porParcela;

                    $vencimento = $n === 1
                        ? $base
                        : $base->addMonthsNoOverflow($n - 1);

                    $linhas[] = [
                        'clinic_id' => $lancamento->clinic_id,
                        $fk => $lancamento->id,
                        'number' => $n,
                        'total' => $quantidade,
                        'amount' => $valor / 100,
                        'due_date' => $vencimento->toDateString(),
                        'status' => $pago ? 'paid' : 'pending',
                        'payment_date' => $pago ? ($lancamento->payment_date ?? $vencimento->toDateString()) : null,
                        'created_at' => $lancamento->created_at,
                        'updated_at' => $lancamento->updated_at,
                    ];
                }
            }

            if ($linhas) {
                DB::table('installments')->insert($linhas);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('revenues', function (Blueprint $table) {
            $table->decimal('installment_amount', 10, 2)->nullable();
            $table->date('payment_date')->nullable();
        });

        Schema::table('expenses', function (Blueprint $table) {
            $table->decimal('installment_amount', 10, 2)->nullable();
            $table->date('payment_date')->nullable();
            $table->date('due_date')->nullable();
        });

        // Devolve ao pai o retrato que ele guardava: valor da parcela, e a data da primeira
        // quitação / do primeiro vencimento.
        foreach ([['revenues', 'revenue_id'], ['expenses', 'expense_id']] as [$tabela, $fk]) {
            DB::table($tabela)->orderBy('id')->chunkById(200, function ($lancamentos) use ($tabela, $fk) {
                foreach ($lancamentos as $lancamento) {
                    $parcelas = DB::table('installments')->where($fk, $lancamento->id)->orderBy('number');

                    $dados = ['installment_amount' => $parcelas->clone()->value('amount')];

                    if ($tabela === 'expenses') {
                        $dados['due_date'] = $parcelas->clone()->value('due_date');
                    }

                    $dados['payment_date'] = $parcelas->clone()->whereNotNull('payment_date')->value('payment_date');

                    DB::table($tabela)->where('id', $lancamento->id)->update($dados);
                }
            });
        }

        DB::table('installments')->delete();

        Schema::table('revenues', function (Blueprint $table) {
            $table->renameColumn('installments_count', 'installments');
        });

        Schema::table('expenses', function (Blueprint $table) {
            $table->renameColumn('installments_count', 'installments');
        });
    }
};
