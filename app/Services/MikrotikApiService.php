<?php

namespace App\Services;

use App\Models\AlertSetting;
use App\Models\Incident;
use App\Models\Router;
use Illuminate\Support\Facades\Http;

class MikrotikApiService
{
    public function pollTelemetry(Router $router): array
    {
        if ($router->status === 'down') {
            return [
                'cpu_load' => 0,
                'ram_usage' => 0,
                'latency_ms' => 0,
                'packet_loss' => 100,
                'rx_mbps' => 0.0,
                'tx_mbps' => 0.0,
            ];
        }

        $jitter = random_int(-3, 4);
        $cpu = max(4, min(99, $router->cpu_load + $jitter));
        $latency = max(2, $router->latency_ms + random_int(-2, 3));
        $rx = max(1.2, round((float) $router->rx_mbps + (random_int(-65, 80) / 10), 2));
        $tx = max(0.5, round((float) $router->tx_mbps + (random_int(-30, 35) / 10), 2));

        return [
            'cpu_load' => $cpu,
            'ram_usage' => max(12, min(96, $router->ram_usage + random_int(-1, 2))),
            'latency_ms' => $latency,
            'packet_loss' => $router->status === 'degraded' ? random_int(6, 18) : 0,
            'rx_mbps' => $rx,
            'tx_mbps' => $tx,
        ];
    }

    /**
     * Kirim notifikasi otomatis ke Telegram Bot API (HTML format) & WhatsApp Gateway.
     */
    public function dispatchAlert(Incident $incident, AlertSetting $settings): array
    {
        $router = $incident->router;
        $icon = $incident->severity === 'critical' ? '🚨' : '⚠️';

        $telegramHtml = implode("\n", [
            "{$icon} <b>NEXUSWEB ALERT · " . strtoupper($incident->severity) . "</b>",
            '',
            '<b>Router:</b> ' . e($router->name),
            '<b>Lokasi:</b> ' . e($router->location),
            '<b>Masalah:</b> ' . e($incident->title),
            '<b>Akar Masalah:</b> ' . e($incident->root_cause),
            '<b>Rekomendasi:</b> ' . e($incident->recommendation),
        ]);

        $delivered = ['telegram' => false, 'whatsapp' => false, 'telegram_error' => null];
        $botToken = (string) env('TELEGRAM_BOT_TOKEN');

        if ($settings->telegram_enabled && $botToken !== '' && $settings->telegram_chat_id !== '') {
            $resp = Http::timeout(6)->post(
                "https://api.telegram.org/bot{$botToken}/sendMessage",
                [
                    'chat_id' => $settings->telegram_chat_id,
                    'text' => $telegramHtml,
                    'parse_mode' => 'HTML',
                    'disable_web_page_preview' => true,
                ]
            );
            $delivered['telegram'] = $resp->successful() && (bool) $resp->json('ok');
            if (!$delivered['telegram']) {
                $delivered['telegram_error'] = (string) ($resp->json('description') ?? "HTTP {$resp->status()}");
            }
        }

        if ($settings->whatsapp_enabled && env('WHATSAPP_GATEWAY_URL')) {
            Http::timeout(4)->withHeaders([
                'Authorization' => (string) env('WHATSAPP_API_KEY'),
            ])->post((string) env('WHATSAPP_GATEWAY_URL'), [
                'target' => $settings->whatsapp_number,
                'message' => strip_tags($telegramHtml),
            ]);
            $delivered['whatsapp'] = true;
        }

        return $delivered;
    }
}
