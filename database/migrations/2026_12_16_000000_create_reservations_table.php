<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('seat_id')->constrained()->cascadeOnDelete();
            $table->string('customer_name', 100);
            $table->string('phone', 30)->nullable();
            $table->timestamp('arrive_at');
            $table->string('status', 20)->default('active'); // active | used | cancelled
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Only one active reservation per seat
        DB::statement("CREATE UNIQUE INDEX reservations_one_active_per_seat ON reservations (seat_id) WHERE status = 'active'");
    }

    public function down(): void
    {
        Schema::dropIfExists('reservations');
    }
};
