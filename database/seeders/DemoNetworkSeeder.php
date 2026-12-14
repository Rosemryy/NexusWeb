<?php

namespace Database\Seeders;

use App\Models\AlertSetting;
use App\Models\Router;
use Illuminate\Database\Seeder;

class DemoNetworkSeeder extends Seeder
{
    public function run(): void
    {
        $routers = [
            [
                'name' => 'RTR-Semarang-HQ',
                'location' => 'Semarang Tengah · Kantor Pusat',
                'model' => 'CCR2004-1G-12S+2XS',
                'host' => 'hq-smg.nexusweb.id',
                'api_port' => 8728,
                'routeros_version' => '7.16',
                'status' => 'online',
                'cpu_load' => 24,
                'ram_usage' => 38,
                'latency_ms' => 6,
                'rx_mbps' => 118.40,
                'tx_mbps' => 44.80,
                'uptime' => '32d 14h 11m',
            ],
            [
                'name' => 'RTR-Cabang-Banyumanik',
                'location' => 'Banyumanik · Ruko Operasional',
                'model' => 'RB4011iGS+RM',
                'host' => 'bmn-smg.nexusweb.id',
                'api_port' => 8728,
                'routeros_version' => '7.15',
                'status' => 'online',
                'cpu_load' => 19,
                'ram_usage' => 41,
                'latency_ms' => 11,
                'rx_mbps' => 64.20,
                'tx_mbps' => 21.50,
                'uptime' => '19d 08h 47m',
            ],
            [
                'name' => 'RTR-Gudang-Genuk',
                'location' => 'Kawasan Industri Genuk',
                'model' => 'RB750Gr3',
                'host' => 'gnk-smg.nexusweb.id',
                'api_port' => 8728,
                'routeros_version' => '6.49.15',
                'status' => 'online',
                'cpu_load' => 31,
                'ram_usage' => 52,
                'latency_ms' => 14,
                'rx_mbps' => 38.60,
                'tx_mbps' => 12.90,
                'uptime' => '11d 03h 19m',
            ],
            [
                'name' => 'RTR-Kafe-Tembalang',
                'location' => 'Tembalang · Outlet Hotspot',
                'model' => 'hAP ax3',
                'host' => 'tmb-smg.nexusweb.id',
                'api_port' => 8728,
                'routeros_version' => '7.16',
                'status' => 'online',
                'cpu_load' => 16,
                'ram_usage' => 29,
                'latency_ms' => 9,
                'rx_mbps' => 27.90,
                'tx_mbps' => 8.40,
                'uptime' => '08d 21h 05m',
            ],
        ];

        foreach ($routers as $router) {
            Router::firstOrCreate(['name' => $router['name']], $router);
        }

        AlertSetting::firstOrCreate([], [
            'telegram_enabled' => true,
            'telegram_chat_id' => '@budi_noc_semarang',
            'whatsapp_enabled' => true,
            'whatsapp_number' => '6281228904410',
            'cpu_threshold_pct' => 85,
            'latency_threshold_ms' => 80,
            'packet_loss_threshold_pct' => 5,
        ]);
    }
}
