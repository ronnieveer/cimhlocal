<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Extend the users table with authentication/authorization fields
     * (mirrors the business meaning of chaitanyadb.user, improved for Laravel).
     * The role_id foreign key is added in a later phase when the roles table exists.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('user_name', 100)->nullable()->unique()->after('name');
            $table->tinyInteger('status')->default(1)->after('email_verified_at');
            $table->unsignedBigInteger('role_id')->nullable()->after('status');
            $table->timestamp('last_login_at')->nullable()->after('remember_token');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['user_name', 'status', 'role_id', 'last_login_at']);
        });
    }
};
