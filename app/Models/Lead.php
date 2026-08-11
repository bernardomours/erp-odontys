<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Um interessado que preencheu o formulário da landing. É a única tabela do sistema que não
 * pertence a uma clínica — o lead ainda não é cliente. Quando o contrato fecha, ele vira uma
 * `Clinic` e o vínculo fica em `clinic_id`.
 */
class Lead extends Model
{
    /**
     * O pipeline (`status`, `notes`, …) precisa ser assinalável porque o formulário do admin
     * grava por ele.
     *
     * Isso **não** abre o formulário público: o `LeadController` chama `create()` com o
     * retorno de `$request->validate()`, que devolve só as chaves validadas — `status` e
     * `clinic_id` não estão entre elas e nunca chegam ao model, venham ou não no POST.
     * Coberto por `InteressesAdminTest`.
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'plano',
        'periodo',
        'status',
        'notes',
        'contacted_at',
        'clinic_id',
    ];

    public const STATUSES = ['new', 'contacted', 'converted', 'discarded'];

    protected function casts(): array
    {
        return [
            'contacted_at' => 'datetime',
        ];
    }

    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }

    public function scopeNew(Builder $query): Builder
    {
        return $query->where('status', 'new');
    }

    /** Ainda não resolvido — é o que precisa de ação do admin. */
    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn('status', ['new', 'contacted']);
    }

    public function isConverted(): bool
    {
        return $this->status === 'converted';
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'new' => 'Novo',
            'contacted' => 'Em contato',
            'converted' => 'Convertido',
            'discarded' => 'Descartado',
            default => $this->status,
        };
    }

    /** O plano e o período escolhidos na landing, quando informados. */
    public function planLabel(): ?string
    {
        if (! $this->plano) {
            return null;
        }

        return $this->periodo ? "{$this->plano} · {$this->periodo}" : $this->plano;
    }
}
