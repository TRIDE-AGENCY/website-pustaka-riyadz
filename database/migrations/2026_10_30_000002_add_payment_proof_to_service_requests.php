<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_requests', function (Blueprint $table) {
            $table->string('payment_proof_path')->nullable();
            $table->string('payment_proof_name')->nullable();
            $table->string('payment_amount')->nullable();
            $table->string('payment_bank_name')->nullable();
            $table->string('payment_account_name')->nullable();
            $table->string('payment_account_number')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('service_requests', function (Blueprint $table) {
            $table->dropColumn([
                'payment_proof_path',
                'payment_proof_name',
                'payment_amount',
                'payment_bank_name',
                'payment_account_name',
                'payment_account_number',
            ]);
        });
    }
};
