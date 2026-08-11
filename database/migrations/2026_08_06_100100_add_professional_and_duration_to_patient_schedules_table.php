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
        Schema::table('patient_schedules', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('clinic_id')->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('duration_minutes')->default(30)->after('schedule_date');
            $table->index(['clinic_id', 'user_id', 'schedule_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('patient_schedules', function (Blueprint $table) {
            $table->dropIndex(['clinic_id', 'user_id', 'schedule_date']);
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn('duration_minutes');
        });
    }
};
