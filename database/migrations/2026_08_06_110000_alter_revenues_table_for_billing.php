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
        Schema::table('revenues', function (Blueprint $table) {
            $table->foreignId('customer_id')->nullable()->change();

            $table->foreignId('patient_schedule_id')->nullable()->after('clinic_id')->constrained()->nullOnDelete()->unique();
            $table->foreignId('user_id')->nullable()->after('patient_schedule_id')->constrained()->nullOnDelete();
            $table->foreignId('financial_category_id')->nullable()->after('description')->constrained()->nullOnDelete();
            $table->date('payment_date')->nullable()->after('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('revenues', function (Blueprint $table) {
            $table->dropColumn('payment_date');
            $table->dropConstrainedForeignId('financial_category_id');
            $table->dropConstrainedForeignId('user_id');
            $table->dropConstrainedForeignId('patient_schedule_id');

            $table->foreignId('customer_id')->nullable(false)->change();
        });
    }
};
