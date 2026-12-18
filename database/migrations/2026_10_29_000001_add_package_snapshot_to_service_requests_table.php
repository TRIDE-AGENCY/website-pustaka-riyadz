<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_requests', function (Blueprint $table) {
            $table->foreignId('service_package_id')->nullable()->after('service_id')->constrained('service_packages')->nullOnDelete();
            $table->string('package_name')->nullable()->after('service_name');
            $table->string('package_price')->nullable()->after('package_name');
        });
    }

    public function down(): void
    {
        Schema::table('service_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('service_package_id');
            $table->dropColumn(['package_name', 'package_price']);
        });
    }
};
