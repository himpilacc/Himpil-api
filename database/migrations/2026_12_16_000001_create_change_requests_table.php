<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('change_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained()->cascadeOnDelete();
            $table->string('type', 10); // void | price
            $table->bigInteger('current_total_centavos');
            $table->bigInteger('new_total_centavos')->default(0);
            $table->string('reason', 500);
            $table->string('status', 10)->default('pending'); // pending | approved | rejected
            $table->foreignId('requested_by')->constrained('users');
            $table->foreignId('decided_by')->nullable()->constrained('users');
            $table->timestamp('decided_at')->nullable();
            $table->string('note', 500)->nullable();
            $table->timestamps();
        });

        DB::statement("CREATE UNIQUE INDEX change_requests_one_pending ON change_requests (payment_id) WHERE status = 'pending'");
    }

    public function down(): void
    {
        Schema::dropIfExists('change_requests');
    }
};
