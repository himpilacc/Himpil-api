<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->string('role')->default('staff')); // admin | staff

        Schema::create('seats', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('type')->default('seat'); // seat | private | meeting
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('rate_plans', function (Blueprint $t) {
            $t->id();
            $t->string('type')->unique();
            $t->json('packages'); // {"1":50,"2":90} hours => pesos
            $t->decimal('pro_rata_per_hour', 10, 2);
            $t->decimal('overtime_per_hour', 10, 2);
            $t->timestamps();
        });

        // "stays" (not "sessions") so it never clashes with Laravel's own sessions table
        Schema::create('stays', function (Blueprint $t) {
            $t->id();
            $t->foreignId('seat_id')->constrained();
            $t->string('customer_name');
            $t->unsignedSmallInteger('package_hours');
            $t->timestampTz('started_at');
            $t->timestampTz('ended_at')->nullable();
            $t->string('status')->default('active'); // active | ended | paid | cancelled
            $t->unsignedInteger('package_centavos')->nullable();
            $t->unsignedInteger('overtime_seconds')->nullable();
            $t->unsignedInteger('overtime_centavos')->nullable();
            $t->unsignedInteger('total_centavos')->nullable();
            $t->foreignId('started_by')->constrained('users');
            $t->timestamps();
        });
        // A seat can have only one open session at a time
        DB::statement("CREATE UNIQUE INDEX one_open_stay_per_seat ON stays (seat_id) WHERE status IN ('active','ended')");

        Schema::create('payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('stay_id')->unique()->constrained();
            $t->string('method'); // cash | gcash
            $t->unsignedInteger('amount_centavos');
            $t->unsignedInteger('cash_received_centavos')->nullable();
            $t->unsignedInteger('change_centavos')->nullable();
            $t->string('gcash_ref')->nullable();
            $t->string('receipt_no')->unique();
            $t->foreignId('recorded_by')->constrained('users');
            $t->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained();
            $t->string('action');
            $t->string('entity_type');
            $t->unsignedBigInteger('entity_id');
            $t->text('reason')->nullable();
            $t->json('meta')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('stays');
        Schema::dropIfExists('rate_plans');
        Schema::dropIfExists('seats');
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('role'));
    }
};