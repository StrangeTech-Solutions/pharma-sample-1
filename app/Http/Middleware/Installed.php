<?php

namespace App\Http\Middleware;

use App\Models\Entry;

class Installed
{
    public function handle($request, $next)
    {
        if (! config('installed')) {
            return redirect('/install');
        }
        $settings = Entry::rows('system')->firstOrFail();
        date_default_timezone_set($settings->timezone);
        view()->share('settings', $settings);

        return $next($request);
    }
}
