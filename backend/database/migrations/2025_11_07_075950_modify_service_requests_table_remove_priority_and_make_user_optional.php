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
        Schema::table('service_requests', function (Blueprint $table) {
            // Make user_id nullable for anonymous submissions
            $table->foreignId('user_id')->nullable()->change();

            // Remove priority column
            $table->dropColumn('priority');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('service_requests', function (Blueprint $table) {
            // Restore user_id to not nullable
            $table->foreignId('user_id')->nullable(false)->change();

            // Restore priority column
            $table->enum('priority', ['low', 'medium', 'high', 'urgent'])->default('medium')->after('status');
        });
    }
};
