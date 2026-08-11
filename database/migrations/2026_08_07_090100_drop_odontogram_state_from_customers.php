<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * O odontograma passou a ser registrado em `tooth_records`, com histórico e autoria.
     * Esta coluna guardava só um retrato do estado atual e nunca chegou a ser usada em tela.
     */
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn('odontogram_state');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->json('odontogram_state')->nullable();
        });
    }
};
