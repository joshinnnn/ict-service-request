<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Change any 'closed' status to 'resolved' before removing the enum value
        DB::table('service_requests')->where('status', 'closed')->update(['status' => 'resolved']);

        // Modify the enum to remove 'closed' option
        Schema::table('service_requests', function (Blueprint $table) {
            $table->enum('status', ['pending', 'in_progress', 'resolved'])->change();
        });

        // Remove the closed_at column
        Schema::table('service_requests', function (Blueprint $table) {
            $table->dropColumn('closed_at');
        });
    }

    public function down(): void
    {
        // Restore the closed_at column
        Schema::table('service_requests', function (Blueprint $table) {
            $table->timestamp('closed_at')->nullable();
        });

        // Restore the enum with 'closed' option
        DB::statement("ALTER TABLE service_requests MODIFY status ENUM('pending', 'in_progress', 'resolved', 'closed') DEFAULT 'pending'");
    }
};
