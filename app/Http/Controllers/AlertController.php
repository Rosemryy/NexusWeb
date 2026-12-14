<?php

namespace App\Http\Controllers;

use App\Models\AlertSetting;
use App\Models\Incident;
use App\Models\Router;
use App\Services\MikrotikApiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AlertController extends Controller
{
    public function __construct(private readonly MikrotikApiService $mikrotik) {}

    public function simulate(Request $request): JsonResponse
    {
        $scenario = (string) $request->input('scenario', 'isp_down');
        $settings = AlertSetting::firstOrFail();

        if ($scenario === 'recover_all') {
            Router::query()->update([
                'status' => 'online',
                'cpu_load' => 21,
                'latency_ms' => 10,
            ]);
            Incident::whereNull('resolved_at')->update(['resolved_at' => now()]);
            return response()->json(['status' => 'recovered']);
        }

        $scenarios = [
            'isp_down' => [
                'router_name' => 'RTR-Cabang-Banyumanik',
                'status' => 'down',
                'severity' => 'critical',
                'cpu_load' => 0,
                'latency_ms' => 0,
                'title' => 'Link ISP Utama Putus (100% Packet Loss)',
                'root_cause' => 'Interface ether1-ISP-Utama tidak menerima sinyal carrier (no-link). Ping gateway 103.145.22.1 RTO berturut-turut.',
                'recommendation' => 'Aktifkan failover ke ether2-ISP-Backup dan periksa status LOS merah pada ONT fiber cabang Banyumanik.',
            ],
            'latency_spike' => [
                'router_name' => 'RTR-Kafe-Tembalang',
                'status' => 'degraded',
                'severity' => 'warning',
                'cpu_load' => 48,
                'latency_ms' => 194,
                'title' => 'Lonjakan Latency > 180 ms pada Hotspot',
                'root_cause' => 'Trafik upload pada bridge-Hotspot mencapai batas 96% kapasitas ISP sehingga antrean queue melonjak.',
                'recommendation' => 'Terapkan limitasi Simple Queue / PCQ pada subnet tamu dan cek perangkat pengunggah besar di Torch.',
            ],
            'cpu_overload' => [
                'router_name' => 'RTR-Gudang-Genuk',
                'status' => 'degraded',
                'severity' => 'critical',
                'cpu_load' => 96,
                'latency_ms' => 88,
                'title' => 'CPU MikroTik RB750Gr3 Overload (96%)',
                'root_cause' => 'Lonjakan rule firewall filter & DNS flood dari port WAN (UDP 53) membebani prosesor router.',
                'recommendation' => 'Blokir akses DNS remote dari interface WAN pada /ip firewall filter dan aktifkan FastTrack.',
            ],
        ];

        $cfg = $scenarios[$scenario] ?? $scenarios['isp_down'];
        $router = Router::where('name', $cfg['router_name'])->first() ?? Router::firstOrFail();

        $router->update([
            'status' => $cfg['status'],
            'cpu_load' => $cfg['cpu_load'],
            'latency_ms' => $cfg['latency_ms'],
        ]);

        $incident = Incident::create([
            'router_id' => $router->id,
            'type' => $scenario,
            'severity' => $cfg['severity'],
            'title' => $cfg['title'],
            'root_cause' => $cfg['root_cause'],
            'recommendation' => $cfg['recommendation'],
            'notified_telegram' => $settings->telegram_enabled,
            'notified_whatsapp' => $settings->whatsapp_enabled,
        ]);

        $this->mikrotik->dispatchAlert($incident, $settings);

        return response()->json(['incident' => $incident->load('router')], 201);
    }

    public function acknowledge(Incident $incident): JsonResponse
    {
        $incident->update(['acknowledged_at' => now()]);
        return response()->json(['incident' => $incident]);
    }

    public function updateSettings(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'telegram_enabled' => ['required', 'boolean'],
            'telegram_chat_id' => ['required', 'string', 'max:80'],
            'whatsapp_enabled' => ['required', 'boolean'],
            'whatsapp_number' => ['required', 'string', 'max:32'],
            'cpu_threshold_pct' => ['required', 'integer', 'min:50', 'max:99'],
            'latency_threshold_ms' => ['required', 'integer', 'min:20', 'max:500'],
            'packet_loss_threshold_pct' => ['required', 'integer', 'min:1', 'max:50'],
        ]);

        $settings = AlertSetting::firstOrFail();
        $settings->update($validated);

        return response()->json(['settings' => $settings]);
    }
}
