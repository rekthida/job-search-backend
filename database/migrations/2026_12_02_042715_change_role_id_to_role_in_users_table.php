<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {

            // Remove foreign key first
            $table->dropForeign(['role_id']);

            // Remove old role_id column
            $table->dropColumn('role_id');

            // Add string role column
            $table->string('role', 50)->default('job_seeker');

        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {

            $table->dropColumn('role');

            $table->foreignId('role_id')
                ->constrained('roles')
                ->restrictOnDelete();

        });
    }
};