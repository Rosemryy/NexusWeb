<?php

namespace App\Http\Controllers;

use App\Models\AlertSetting;
use App\Models\Incident;
use App\Models\Router;
use App\Services\MikrotikApiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RouterController extends Controller
{
    public function __construct(private readonly MikrotikApiService $mikrotik) {}

    public function telemetry(): JsonResponse
    {
        $routers = Router::orderBy('id')->get()->map(function (Router $router) {
            return array_merge($router->toArray(), $this->mikrotik->pollTelemetry($router));
        });

        return response()->json([
            'timestamp' => now()->toIso8601String(),
            'routers' => $routers,
            'incidents' => Incident::with('router')->latest()->limit(15)->get(),
            'settings' => AlertSetting::first(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'location' => ['required', 'string', 'max:120'],
            'model' => ['required', 'string', 'max:80'],
            'host' => ['required', 'string', 'max:160'],
            'api_port' => ['required', 'integer', 'min:1', 'max:65535'],
            'routeros_version' => ['required', 'string', 'max:24'],
        ]);

        $router = Router::create(array_merge($validated, [
            'status' => 'online',
            'cpu_load' => 14,
            'ram_usage' => 28,
            'latency_ms' => 10,
            'rx_mbps' => 24.5,
            'tx_mbps' => 8.1,
            'uptime' => '0d 00h 01m',
        ]));

        return response()->json(['router' => $router], 201);
    }

    public function destroy(Router $router): JsonResponse
    {
        $router->delete();
        return response()->json(['deleted' => true]);
    }
}
