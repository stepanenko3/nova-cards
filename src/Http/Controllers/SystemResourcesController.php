<?php

namespace Stepanenko3\NovaCards\Http\Controllers;

use Illuminate\Routing\Controller;
use Stepanenko3\LaravelSystemResources\Facades\SystemResources;

class SystemResourcesController extends Controller
{
    public function __invoke()
    {
        $ram = SystemResources::ram();
        $ramUsed = SystemResources::ramUsed();
        $ramTotal = SystemResources::ramTotal();

        $disk = SystemResources::disk();
        $diskUsed = SystemResources::diskUsed();
        $diskTotal = SystemResources::diskTotal();

        $cpuName = SystemResources::cpuName();
        $cpu = SystemResources::cpu();

        return response()->json([
            'disk_space' => [
                'total' => $this->formatBytes($diskTotal),
                'used' => $this->formatBytes($diskUsed),
                'use_percentage' => round($disk, 1),
            ],
            'memory_usage' => [
                'total' => $this->formatBytes($ramTotal * 1024),
                'used' => $this->formatBytes($ramUsed * 1024),
                'use_percentage' => round($ram, 1),
            ],
            'cpu_usage' => [
                'name' => $cpuName,
                'use_percentage' => $cpu,
            ],
        ]);
    }

    /**
     * @return array{memory: string, unit: string}
     */
    private function formatBytes(float | int $bytes): array
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB', 'PB', 'EB'];
        $power = $bytes > 0 ? min((int) floor(log($bytes, 1024)), count($units) - 1) : 0;

        return [
            'memory' => sprintf('%.2f', $bytes / 1024 ** $power),
            'unit' => $units[$power],
        ];
    }
}
