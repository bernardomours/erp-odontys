<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('clinic_id')->nullable()->after('id')->constrained()->nullOnDelete();
        });

        // Migra o vínculo existente na pivot (1º clínica de cada usuário) para a nova coluna.
        DB::table('clinic_user')
            ->orderBy('id')
            ->get()
            ->unique('user_id')
            ->each(function ($row) {
                DB::table('users')
                    ->where('id', $row->user_id)
                    ->whereNull('clinic_id')
                    ->update(['clinic_id' => $row->clinic_id]);
            });

        Schema::dropIfExists('clinic_user');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::create('clinic_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
        });

        DB::table('users')
            ->whereNotNull('clinic_id')
            ->get(['id', 'clinic_id'])
            ->each(function ($user) {
                DB::table('clinic_user')->insert([
                    'user_id' => $user->id,
                    'clinic_id' => $user->clinic_id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            });

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('clinic_id');
        });
    }
};
