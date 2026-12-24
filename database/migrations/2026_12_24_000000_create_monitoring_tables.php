<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Check times and rollup slots are stored as Unix timestamps, so grouping
     * them into chart buckets is the same integer maths on every database.
     */
    public function up(): void
    {
        Schema::create('monitors', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->string('name', 60);
            $table->string('url', 2048);
            $table->string('group_name', 40);
            $table->string('hue', 10);
            $table->unsignedInteger('interval')->default(60);
            $table->unsignedInteger('threshold_ms')->nullable();
            $table->json('channels');
            $table->boolean('is_public')->default(true);
            $table->boolean('is_paused')->default(false);
            $table->string('status', 10)->default('pending');
            $table->unsignedInteger('failure_streak')->default(0);
            $table->unsignedInteger('slow_streak')->default(0);
            $table->unsignedBigInteger('streak_started_at')->nullable();
            $table->unsignedBigInteger('next_check_at')->default(0);
            $table->unsignedBigInteger('last_checked_at')->nullable();
            $table->unsignedInteger('last_response_ms')->nullable();
            $table->timestamp('ssl_expires_at')->nullable();
            $table->string('ssl_issuer')->nullable();
            $table->unsignedInteger('ssl_warned_days')->nullable();
            $table->timestamps();

            $table->index(['is_paused', 'next_check_at']);
        });

        Schema::create('checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('monitor_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('checked_at')->index();
            $table->string('status', 10);
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->unsignedInteger('response_ms')->nullable();
            $table->string('error')->nullable();

            $table->index(['monitor_id', 'checked_at']);
        });

        Schema::create('check_rollups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('monitor_id')->constrained()->cascadeOnDelete();
            $table->bigInteger('slot')->index();
            $table->unsignedInteger('checks')->default(0);
            $table->unsignedInteger('down')->default(0);
            $table->unsignedInteger('degraded')->default(0);
            $table->unsignedInteger('responses')->default(0);
            $table->unsignedBigInteger('response_ms')->default(0);
            $table->unsignedInteger('max_ms')->default(0);
            $table->unsignedBigInteger('dns_ms')->default(0);
            $table->unsignedBigInteger('connect_ms')->default(0);
            $table->unsignedBigInteger('tls_ms')->default(0);
            $table->unsignedBigInteger('wait_ms')->default(0);
            $table->unsignedBigInteger('download_ms')->default(0);
            $table->json('histogram');

            $table->unique(['monitor_id', 'slot']);
        });

        Schema::create('incidents', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('monitor_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('impact', 10);
            $table->string('cause');
            $table->text('summary');
            $table->timestamp('started_at');
            $table->timestamp('alerted_at');
            $table->timestamp('realerted_at')->nullable();
            $table->unsignedTinyInteger('escalation_level')->default(0);
            $table->timestamp('acknowledged_at')->nullable();
            $table->foreignId('acknowledged_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('recovered_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['monitor_id', 'resolved_at']);
        });

        Schema::create('incident_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('incident_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 20);
            $table->text('body');
            $table->timestamps();
        });

        Schema::create('integrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);
            $table->text('config');
            $table->timestamp('last_sent_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->string('last_error')->nullable();
            $table->timestamps();

            $table->unique(['workspace_id', 'type']);
        });

        Schema::create('subscribers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->string('email');
            $table->string('token', 64)->unique();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();

            $table->unique(['workspace_id', 'email']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subscribers');
        Schema::dropIfExists('integrations');
        Schema::dropIfExists('incident_updates');
        Schema::dropIfExists('incidents');
        Schema::dropIfExists('check_rollups');
        Schema::dropIfExists('checks');
        Schema::dropIfExists('monitors');
    }
};
