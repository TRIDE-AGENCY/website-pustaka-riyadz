<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_request_steps', function (Blueprint $table) {
            $table->timestamp('completion_requested_at')->nullable()->after('completed_at');
        });
    }

    public function down(): void
    {
        Schema::table('service_request_steps', function (Blueprint $table) {
            $table->dropColumn('completion_requested_at');
        });
    }
};
