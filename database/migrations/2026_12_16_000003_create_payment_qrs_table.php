<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Every QR the owner ever uploads is kept, so old payments still point to the QR that was shown
        Schema::create('payment_qrs', function (Blueprint $table) {
            $table->id();
            $table->string('label', 60);
            $table->string('mime', 20);
            $table->text('image'); // base64 of the picture
            $table->boolean('is_active')->default(false);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Only one QR can be in use at a time
        DB::statement('CREATE UNIQUE INDEX payment_qrs_one_active ON payment_qrs (is_active) WHERE is_active');

        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('payment_qr_id')->nullable()->constrained('payment_qrs')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('payment_qr_id');
        });
        Schema::dropIfExists('payment_qrs');
    }
};
