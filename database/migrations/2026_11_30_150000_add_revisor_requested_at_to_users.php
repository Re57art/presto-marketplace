<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('revisor_requested_at')->nullable()->after('is_revisor');
            $table->string('revisor_request_token', 64)->nullable()->unique()->after('revisor_requested_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['revisor_requested_at', 'revisor_request_token']);
        });
    }
};
