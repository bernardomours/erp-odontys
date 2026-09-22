<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CPF/CNPJ era único na plataforma inteira, não por clínica.
 *
 * Três problemas de uma vez:
 *
 * 1. **Funcional**: o mesmo paciente não podia ser atendido em duas clínicas — o segundo
 *    cadastro dava 500 ("Duplicate entry"). Em fornecedor é ainda mais comum: duas clínicas
 *    comprando da mesma distribuidora têm o mesmo CNPJ.
 * 2. **Segurança**: a falha do cadastro revelava à clínica B que aquele CPF é paciente em
 *    alguma outra clínica. Vazamento entre clínicas por canal indireto.
 * 3. **SoftDeletes**: registro excluído continua na tabela e segurava o CPF para sempre.
 *
 * A unicidade que faz sentido é "um cadastro por pessoa **dentro da clínica**". Trocar a
 * restrição é seguro com dados existentes: a antiga (global) era mais estrita que a nova,
 * então nada que já está no banco viola o índice composto.
 *
 * **Por que procurar o índice em vez de chamar `dropUnique(['cpf_cnpj'])` direto:** esse
 * atalho assume que o nome no banco é exatamente `<tabela>_cpf_cnpj_unique`. Em `suppliers`
 * a coluna já passou por um `->change()` (virou nullable), e um recriar de índice pode
 * deixar outro nome. Se o drop falhasse no meio, `customers` já teria sido alterada e
 * `suppliers` não — DDL no MySQL não tem rollback. Procurando pelo índice, a migration
 * também fica repetível: rodar de novo não quebra.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['customers', 'suppliers'] as $tabela) {
            $antigo = $this->nomeDoIndiceUnico($tabela, ['cpf_cnpj']);
            $novoExiste = $this->nomeDoIndiceUnico($tabela, ['clinic_id', 'cpf_cnpj']) !== null;

            Schema::table($tabela, function (Blueprint $table) use ($antigo, $novoExiste) {
                // O composto entra primeiro: em nenhum momento a tabela fica sem proteção
                // contra CPF duplicado dentro da mesma clínica.
                if (! $novoExiste) {
                    $table->unique(['clinic_id', 'cpf_cnpj']);
                }

                if ($antigo !== null) {
                    $table->dropIndex($antigo);
                }
            });
        }
    }

    public function down(): void
    {
        foreach (['customers', 'suppliers'] as $tabela) {
            $composto = $this->nomeDoIndiceUnico($tabela, ['clinic_id', 'cpf_cnpj']);
            $globalExiste = $this->nomeDoIndiceUnico($tabela, ['cpf_cnpj']) !== null;

            Schema::table($tabela, function (Blueprint $table) use ($composto, $globalExiste) {
                // Pode falhar se já existirem CPFs repetidos entre clínicas — e é correto que
                // falhe: voltar ao índice global exigiria escolher qual cadastro descartar.
                if (! $globalExiste) {
                    $table->unique('cpf_cnpj');
                }

                if ($composto !== null) {
                    $table->dropIndex($composto);
                }
            });
        }
    }

    /** Nome do índice único que cobre exatamente estas colunas, ou null se não houver. */
    private function nomeDoIndiceUnico(string $tabela, array $colunas): ?string
    {
        foreach (Schema::getIndexes($tabela) as $indice) {
            if ($indice['unique'] && $indice['columns'] === $colunas) {
                return $indice['name'];
            }
        }

        return null;
    }
};
