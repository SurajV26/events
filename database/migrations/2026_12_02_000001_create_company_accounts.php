<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('slug', 100)->unique();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
            $table->string('username', 40)->nullable();
            $table->foreignId('company_id')->nullable()->constrained();
            $table->foreignId('manager_id')->nullable()->constrained('users');
            $table->string('role', 20)->nullable();
            $table->json('permissions')->nullable();
            $table->unique(['company_id', 'username']);
            $table->index('manager_id');
        });
    }

    public function down(): void
    {
        if (DB::table('users')->whereNull('email')->exists()) {
            throw new RuntimeException('An email is required for every user before reverting the company account migration.');
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['company_id', 'username']);
            $table->dropIndex(['manager_id']);
            $table->dropForeign(['manager_id']);
            $table->dropForeign(['company_id']);
            $table->dropColumn(['username', 'company_id', 'manager_id', 'role', 'permissions']);
            $table->string('email')->change();
        });

        Schema::dropIfExists('companies');
    }
};
