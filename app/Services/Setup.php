<?php

namespace App\Services;

use App\Models\Entry;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

class Setup
{
    const RECOVERY = 'Setup is running or was interrupted. Wait for active requests to finish. Preserve the database and private storage. Follow the recovery steps in SHARED-HOSTING.md before retrying.';

    public static function path($file = 'installed')
    {
        return config('setup_root', storage_path('app/private')).'/'.$file;
    }

    public static function locked(): bool
    {
        clearstatcache();

        return config('installed') || file_exists(self::path()) || is_link(self::path());
    }

    // The only approval name comes from the encrypted, server-side session.
    public static function approved(?string $name, int $expires): bool
    {
        if (! $name || ! preg_match('/\Aapprove-[a-f0-9]{32}\z/', $name) || $expires <= time()) {
            return false;
        }

        clearstatcache();
        $file = self::path($name);
        if (! is_file($file) || is_link($file) || filesize($file) !== 0) {
            return false;
        }

        // Ambiguous approval fails closed, including abandoned approvals.
        foreach (new \DirectoryIterator(dirname($file)) as $entry) {
            if (str_starts_with($entry->getFilename(), 'approve-') && $entry->getFilename() !== $name) {
                return false;
            }
        }

        return true;
    }

    private static function privateFile(string $name, string $mode)
    {
        $path = self::path($name);
        if (is_link($path)) {
            throw new \RuntimeException('Invalid setup storage.');
        }
        $mask = umask(0077);
        try {
            $file = fopen($path, $mode);
            if (! $file) {
                throw new \RuntimeException('Setup storage unavailable.');
            }

            return $file;
        } finally {
            umask($mask);
        }
    }

    private static function write($file, string $value): void
    {
        if (fwrite($file, $value) !== strlen($value) || ! fflush($file)) {
            throw new \RuntimeException('Setup write failed.');
        }
    }

    public static function secret($name)
    {
        $file = self::privateFile($name, 'c+');
        try {
            if (! flock($file, LOCK_EX)) {
                throw new \RuntimeException('Setup storage locked.');
            }
            $secret = stream_get_contents($file);
            if ($secret === '' && ! self::locked() && ! self::interrupted()) {
                $secret = base64_encode(random_bytes(32));
                self::write($file, $secret);
            }
            if (! $secret || strlen((string) base64_decode($secret, true)) !== 32) {
                throw new \RuntimeException('Restore the installation key.');
            }

            return $secret;
        } finally {
            fclose($file);
        }
    }

    public static function checks()
    {
        $c = ['PHP 8.2+' => PHP_VERSION_ID >= 80200, 'Uploads enabled (4 MB recommended)' => ini_get('file_uploads') && ini_parse_quantity(ini_get('upload_max_filesize')) >= 2097152, 'Production mode' => ! config('app.debug')];
        foreach (explode(' ', 'pdo_mysql gd mbstring openssl fileinfo curl xml dom tokenizer session ctype filter hash') as $ext) {
            $c["Enable $ext"] = extension_loaded($ext);
        }
        foreach (['storage', 'storage/app/private', 'storage/framework/sessions', 'bootstrap/cache'] as $dir) {
            $c["Writable $dir"] = is_writable(base_path($dir));
        }

        return $c;
    }

    public static function connect($db)
    {
        config(['database.default' => 'mysql', 'database.connections.mysql' => array_replace(config('database.connections.mysql'), ['url' => null, 'unix_socket' => config('database.connections.mysql.unix_socket')], $db)]);
        DB::purge('mysql');
    }

    public static function interrupted(): bool
    {
        clearstatcache();

        foreach (['pending', 'installing'] as $marker) {
            if (file_exists(self::path($marker)) || is_link(self::path($marker))) {
                return true;
            }
        }

        return false;
    }

    public static function databaseState($db): string
    {
        self::connect($db);
        $tables = array_map(fn ($row) => strtolower(array_values((array) $row)[0]), DB::select('SHOW TABLES'));
        if (! $tables) {
            return 'empty';
        }
        $required = ['migrations', 'users', ...array_keys(Entry::FIELDS)];
        if (! array_diff($required, $tables) && DB::table('users')->exists() && DB::table('profile')->exists()) {
            return 'existing';
        }

        return array_intersect($required, $tables) ? 'partial' : 'occupied';
    }

    public static function finish(array $data, string $approval, int $expires)
    {
        $f = self::privateFile('mutex', 'c+');
        try {
            if (! flock($f, LOCK_EX | LOCK_NB)) {
                throw new InstallationBlocked('Another installation is running. Wait for it to finish before refreshing.');
            }
            clearstatcache();
            if (self::locked()) {
                throw new InstallationBlocked('Already installed. Open the sign-in page.');
            }
            if (! self::approved($approval, $expires)) {
                throw new InstallationBlocked('Browser approval expired or was removed.');
            }
            if (self::interrupted()) {
                throw new InstallationBlocked(self::RECOVERY);
            }
            if (self::databaseState($data['db']) !== 'empty') {
                throw new InstallationBlocked('The database is no longer empty. No tables were changed. Preserve it and use a fresh database in a new session.');
            }
            $marker = self::privateFile('installing', 'x');
            self::write($marker, 'migration');
            fclose($marker);
            if (Artisan::call('migrate', ['--force' => true, '--seed' => true]) !== 0) {
                throw new \RuntimeException;
            }
            $marker = self::privateFile('installing', 'w');
            self::write($marker, 'records');
            fclose($marker);
            DB::transaction(function () use ($data) {
                User::create($data['admin']);
                Entry::rows('profile')->create($data['profile']);
                Entry::rows('licences')->create($data['licence']);
                Entry::rows('website')->create(['name' => $data['profile']['name'], 'availability' => true]);
                Entry::rows('system')->create(['public_url' => request()->root(), 'threshold' => 10, 'timezone' => 'Asia/Kolkata']);
                if (! User::find(1) || ! Entry::rows('theme')->exists()) {
                    throw new \RuntimeException;
                }
            });
            $tmp = self::path('pending');
            $encrypted = encrypt($data['db']);
            $pending = self::privateFile('pending', 'x');
            try {
                self::write($pending, $encrypted);
            } finally {
                fclose($pending);
            }
            if (self::locked() || ! rename($tmp, self::path())) {
                throw new \RuntimeException;
            }
            // Publication is the commit point. A cleanup failure must not imply a retry.
            @unlink(self::path('installing'));
            @unlink(self::path($approval));
        } finally {
            fclose($f);
        }
    }
}
