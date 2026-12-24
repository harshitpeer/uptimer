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
        Schema::create('workspaces', function (Blueprint $table) {
            $table->id();
            $table->string('name', 40);
            $table->string('slug', 30)->unique();
            $table->unsignedInteger('default_interval')->default(60);
            $table->string('timezone', 64)->default('UTC');
            $table->boolean('status_page_enabled')->default(false);
            $table->string('status_domain')->nullable()->unique();
            $table->unsignedInteger('degraded_threshold_ms')->default(1000);
            $table->unsignedInteger('realert_after_minutes')->default(2);
            $table->boolean('notify_email')->default(true);
            $table->boolean('notify_slack')->default(true);
            $table->boolean('notify_sms')->default(true);
            $table->boolean('weekly_digest')->default(true);
            $table->timestamp('digest_sent_at')->nullable();
            $table->json('escalation_policy')->nullable();
            $table->timestamps();
        });

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('role', 20)->default('member');
            $table->string('timezone', 64)->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->text('api_key');
            $table->string('api_key_hash', 64)->unique();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->string('key', 64)->primary();
            $table->json('value');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('settings');
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
        Schema::dropIfExists('workspaces');
    }
};
