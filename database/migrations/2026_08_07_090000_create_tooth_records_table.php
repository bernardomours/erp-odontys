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
        Schema::create('tooth_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();

            // Quem registrou e de onde veio: prontuário é registro clínico, precisa ser
            // rastreável. nullOnDelete pra não perder o histórico se o usuário sair da equipe.
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('patient_schedule_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('procedure_id')->nullable()->constrained()->nullOnDelete();

            $table->string('tooth_number', 2);
            $table->string('surface', 20)->nullable();
            $table->string('status', 10);
            $table->text('notes')->nullable();
            $table->date('performed_at')->nullable();

            $table->timestamps();

            // O estado atual de uma face é o registro mais recente dela — esse índice é o que
            // faz essa leitura (a mais frequente da tela) ser direta.
            $table->index(['customer_id', 'tooth_number', 'surface']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tooth_records');
    }
};
