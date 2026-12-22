<?php

namespace Stepanenko3\NovaCards\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Laravel\Nova\Nova;
use Throwable;

class VersionsController
{
    public function __invoke()
    {
        return [
            'os' => php_uname('s') . ' (' . php_uname('r') . ' - ' . php_uname('v') . ')',
            'php' => PHP_VERSION,
            'database' => $this->getDatabase(),
            'laravel' => app()->version(),
            'nova' => Nova::version(),
        ];
    }

    private function getDatabase(): string
    {
        try {
            $connection = DB::connection();

            return $connection->getDriverName() . ' ' . $connection->getServerVersion();
        } catch (Throwable) {
            return 'Unknown';
        }
    }
}
