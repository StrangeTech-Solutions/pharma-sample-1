<?php

namespace App\Providers;

use App\Policies\EntryPolicy;
use App\Services\Setup;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        if ($this->app->environment('testing')) {
            return;
        }
        config(['session.driver' => 'file', 'cache.default' => 'file', 'queue.default' => 'sync', 'app.debug' => false, 'session.encrypt' => true]);
        // The cache builder exports runtime config to a PHP file. Keep the
        // installer-managed key, database values and installed flag out of it.
        if ($this->app->runningInConsole() && in_array((new \Symfony\Component\Console\Input\ArgvInput)->getFirstArgument(), ['config:cache', 'optimize'], true)) {
            return;
        }
        if (! config('app.key') && is_file(Setup::path()) && ! is_file(Setup::path('key'))) {
            throw new \RuntimeException('Restore the installation key.');
        }
        if (! config('app.key')) {
            config(['app.key' => 'base64:'.Setup::secret('key')]);
        }
        if (is_file(Setup::path())) {
            Setup::connect(decrypt(file_get_contents(Setup::path())));
            config(['installed' => true]);
        }
    }

    public function boot(): void
    {
        Paginator::useTailwind();
        Gate::define('manage', [EntryPolicy::class, 'manage']);
    }
}
