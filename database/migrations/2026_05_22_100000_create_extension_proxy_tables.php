<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('extension_proxy_nodes', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('label');
            $table->string('location')->nullable();
            $table->string('country_code', 2)->nullable();
            $table->string('host');
            $table->unsignedSmallInteger('socks_port')->default(1080);
            $table->unsignedSmallInteger('http_proxy_port');
            $table->string('http_proxy_host')->nullable();
            $table->boolean('status')->default(true);
            $table->unsignedInteger('max_sessions')->default(500);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('extension_proxy_sessions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('extension_proxy_node_id')->constrained()->cascadeOnDelete();
            $table->string('proxy_username', 64)->unique();
            $table->string('proxy_password_hash');
            $table->string('device_fingerprint', 128)->nullable();
            $table->string('client_ip', 45)->nullable();
            $table->string('sanctum_token_id', 64)->nullable();
            $table->enum('status', ['active', 'disconnected', 'expired', 'revoked'])->default('active');
            $table->timestamp('expires_at');
            $table->timestamp('last_heartbeat_at')->nullable();
            $table->timestamp('disconnected_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['status', 'expires_at']);
        });

        Schema::create('extension_proxy_events', function (Blueprint $table) {
            $table->id();
            $table->uuid('session_id')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('extension_proxy_node_id')->nullable()->constrained()->nullOnDelete();
            $table->string('event_type', 64);
            $table->string('client_ip', 45)->nullable();
            $table->string('user_agent')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['event_type', 'created_at']);
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('extension_proxy_events');
        Schema::dropIfExists('extension_proxy_sessions');
        Schema::dropIfExists('extension_proxy_nodes');
    }
};
