<?php

namespace App\Http\Middleware;

use App\Services\SettingsService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckMaintenanceMode
{
    public function __construct(
        private SettingsService $settings,
    ) {
    }

    public function handle(Request $request, Closure $next): Response
    {
        if ($this->settings->get('maintenance_mode', false)) {
            abort(503, 'التطبيق في وضع الصيانة حاليًا. يرجى المحاولة لاحقًا.');
        }

        return $next($request);
    }
}
