<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('routers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('location', 120);
            $table->string('model', 80);
            $table->string('host', 160);
            $table->unsignedSmallInteger('api_port')->default(8728);
            $table->string('routeros_version', 24)->default('7.16');
            $table->enum('status', ['online', 'degraded', 'down'])->default('online');
            $table->unsignedTinyInteger('cpu_load')->default(18);
            $table->unsignedTinyInteger('ram_usage')->default(34);
            $table->unsignedSmallInteger('latency_ms')->default(9);
            $table->decimal('rx_mbps', 8, 2)->default(42.50);
            $table->decimal('tx_mbps', 8, 2)->default(16.20);
            $table->string('uptime', 48)->default('14d 06h 22m');
            $table->timestamps();
        });

        Schema::create('incidents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('router_id')->constrained('routers')->cascadeOnDelete();
            $table->string('type', 48); // isp_down, latency_spike, cpu_overload
            $table->enum('severity', ['warning', 'critical'])->default('critical');
            $table->string('title', 180);
            $table->text('root_cause');
            $table->text('recommendation');
            $table->boolean('notified_telegram')->default(true);
            $table->boolean('notified_whatsapp')->default(true);
            $table->timestamp('acknowledged_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('alert_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('telegram_enabled')->default(true);
            $table->string('telegram_chat_id', 80)->default('@budi_noc_semarang');
            $table->boolean('whatsapp_enabled')->default(true);
            $table->string('whatsapp_number', 32)->default('6281228904410');
            $table->unsignedTinyInteger('cpu_threshold_pct')->default(85);
            $table->unsignedSmallInteger('latency_threshold_ms')->default(80);
            $table->unsignedTinyInteger('packet_loss_threshold_pct')->default(5);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alert_settings');
        Schema::dropIfExists('incidents');
        Schema::dropIfExists('routers');
    }
};
