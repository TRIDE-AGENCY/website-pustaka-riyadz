<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_request_documents', function (Blueprint $table) {
            $table->boolean('downloadable')->default(true)->after('size');
        });
    }

    public function down(): void
    {
        Schema::table('service_request_documents', function (Blueprint $table) {
            $table->dropColumn('downloadable');
        });
    }
};
