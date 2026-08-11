<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * `leads` só guardava o contato. Uma lista sem estado não é atendível: o admin não tem
     * como saber quem já ligou, e o mesmo interessado é cobrado duas vezes ou nenhuma.
     */
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            // new | contacted | converted | discarded
            $table->string('status')->default('new')->after('periodo');
            $table->text('notes')->nullable()->after('status');
            $table->timestamp('contacted_at')->nullable()->after('notes');

            // Preenchido quando o contrato fecha: é o que liga o interesse à clínica que
            // nasceu dele. nullOnDelete porque a clínica usa SoftDeletes, mas um dia pode ser
            // removida de vez — e o lead é histórico comercial, não pode sumir junto.
            $table->foreignId('clinic_id')->nullable()->after('contacted_at')->constrained()->nullOnDelete();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->dropIndex(['status', 'created_at']);
            $table->dropConstrainedForeignId('clinic_id');
            $table->dropColumn(['status', 'notes', 'contacted_at']);
        });
    }
};
