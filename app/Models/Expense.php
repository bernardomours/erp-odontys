<?php

namespace App\Models;

use App\Models\Concerns\HasInstallments;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Expense extends Model
{
    use HasFactory, HasInstallments, SoftDeletes;

    protected $fillable = [
        'clinic_id',
        'user_id',
        'product_purchase_id',
        'supplier_id',
        'financial_category_id',
        'description',
        'total_amount',
        'installments_count',
        'payment_plan',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'supplier_id' => 'integer',
            'financial_category_id' => 'integer',
            'total_amount' => 'decimal:2',
            'installments_count' => 'integer',
        ];
    }

    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(FinancialCategory::class, 'financial_category_id');
    }

    public function professional(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function productPurchase(): BelongsTo
    {
        return $this->belongsTo(ProductPurchase::class);
    }

    /** Tem alguma parcela vencida em aberto. Por parcela, use Installment::isOverdue(). */
    public function isOverdue(): bool
    {
        return $this->installments()->overdue()->exists();
    }
}
