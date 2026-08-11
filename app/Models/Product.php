<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'clinic_id',
        'name',
        'minimum_stock',
        'unit',
        'current_stock',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'id' => 'integer',
            // Decimal: `unit` permite kg/ml, então 0,8 kg de algodão precisa caber.
            'current_stock' => 'decimal:3',
            'minimum_stock' => 'decimal:3',
        ];
    }

    public function procedures(): BelongsToMany
    {
        return $this->belongsToMany(Procedure::class)
                    ->withPivot('quantity')
                    ->withTimestamps();
    }

    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }

    public function purchases(): HasMany
    {
        return $this->hasMany(ProductPurchase::class);
    }

    public function consumptions(): HasMany
    {
        return $this->hasMany(ProductConsumption::class);
    }

    public function isLowStock(): bool
    {
        return (float) $this->current_stock <= (float) $this->minimum_stock;
    }

    /** Estoque abaixo de zero: o consumo registrado passou do que havia cadastrado. */
    public function isNegativeStock(): bool
    {
        return (float) $this->current_stock < 0;
    }
}
