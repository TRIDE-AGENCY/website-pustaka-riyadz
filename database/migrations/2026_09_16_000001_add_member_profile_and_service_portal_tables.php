<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY role ENUM('super_admin','admin','member') NOT NULL DEFAULT 'member'");
        } else {
            Schema::table('users', function (Blueprint $table) {
                $table->enum('role', ['super_admin', 'admin', 'member'])->default('member')->change();
            });
        }

        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'phone')) {
                $table->string('phone')->nullable()->after('email');
            }
            if (! Schema::hasColumn('users', 'birth_place')) {
                $table->string('birth_place')->nullable()->after('phone');
            }
            if (! Schema::hasColumn('users', 'birth_date')) {
                $table->date('birth_date')->nullable()->after('birth_place');
            }
            if (! Schema::hasColumn('users', 'nik')) {
                $table->string('nik', 32)->nullable()->after('birth_date');
            }
            if (! Schema::hasColumn('users', 'address')) {
                $table->text('address')->nullable()->after('nik');
            }
            if (! Schema::hasColumn('users', 'village')) {
                $table->string('village')->nullable()->after('address');
            }
            if (! Schema::hasColumn('users', 'district')) {
                $table->string('district')->nullable()->after('village');
            }
            if (! Schema::hasColumn('users', 'city')) {
                $table->string('city')->nullable()->after('district');
            }
            if (! Schema::hasColumn('users', 'province')) {
                $table->string('province')->nullable()->after('city');
            }
            if (! Schema::hasColumn('users', 'postal_code')) {
                $table->string('postal_code', 20)->nullable()->after('province');
            }
        });

        Schema::table('services', function (Blueprint $table) {
            $table->json('workflow_steps')->nullable()->after('is_active');
        });

        DB::table('services')
            ->whereRaw('LOWER(name) LIKE ?', ['%penerbitan%buku%'])
            ->update([
                'workflow_steps' => json_encode([
                    ['name' => 'Penerimaan Naskah', 'description' => null],
                    ['name' => 'Layout', 'description' => null],
                    ['name' => 'Sampul', 'description' => null],
                    ['name' => 'Sertifikat', 'description' => null],
                    ['name' => 'ISBN/QRCBN', 'description' => null],
                    ['name' => 'LoA', 'description' => null],
                    ['name' => 'Finalisasi', 'description' => null],
                ], JSON_THROW_ON_ERROR),
            ]);

        Schema::create('service_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('manuscript_category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('request_number')->unique();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('service_name');
            $table->string('current_stage')->default('Penerimaan Naskah');
            $table->unsignedTinyInteger('progress')->default(0);
            $table->enum('status', ['pending', 'in_review', 'revision', 'completed', 'rejected'])->default('pending');
            $table->timestamp('last_activity_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('service_request_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_request_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->enum('status', ['pending', 'in_review', 'revision', 'completed', 'rejected'])->default('pending');
            $table->unsignedSmallInteger('position')->default(1);
            $table->date('started_at')->nullable();
            $table->date('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('service_request_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_request_step_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type')->default('comment');
            $table->text('message')->nullable();
            $table->string('previous_status')->nullable();
            $table->string('new_status')->nullable();
            $table->timestamps();
        });

        Schema::create('service_request_documents', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('service_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_request_step_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_request_activity_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name');
            $table->string('path')->nullable();
            $table->string('external_url')->nullable();
            $table->string('extension', 20)->nullable();
            $table->unsignedBigInteger('size')->nullable();
            $table->timestamps();
        });

        Schema::create('service_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_request_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('type')->default('service_update');
            $table->string('title');
            $table->text('message')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_notifications');
        Schema::dropIfExists('service_request_approvals');
        Schema::dropIfExists('service_request_documents');
        Schema::dropIfExists('service_request_activities');
        Schema::dropIfExists('service_request_steps');
        Schema::dropIfExists('service_requests');

        Schema::table('services', function (Blueprint $table) {
            $table->dropColumn('workflow_steps');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'phone',
                'birth_place',
                'birth_date',
                'nik',
                'address',
                'village',
                'district',
                'city',
                'province',
                'postal_code',
            ]);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY role ENUM('super_admin','admin') NOT NULL DEFAULT 'admin'");
        } else {
            Schema::table('users', function (Blueprint $table) {
                $table->enum('role', ['super_admin', 'admin'])->default('admin')->change();
            });
        }
    }
};
