<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Casts\Attribute;

/**
 * CEP é gravado só com dígitos — a coluna é `varchar(8)`.
 *
 * O formulário manda com máscara ("59633-760", 9 caracteres). No SQLite de desenvolvimento
 * isso passava, porque o SQLite ignora o tamanho do varchar; no MySQL de produção, em modo
 * strict, estoura com "Data too long for column 'zip_code'" e derruba o cadastro.
 *
 * Normalizar aqui, e não em cada tela, cobre de uma vez Pacientes (criar e editar),
 * Fornecedores e Clínicas no Filament — qualquer caminho que grave o model.
 */
trait NormalizesZipCode
{
    protected function zipCode(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value) => $value === null ? null : (preg_replace('/\D/', '', $value) ?: null),
        );
    }
}
