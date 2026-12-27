<?php

namespace App\Http\Controllers;

use App\Models\Entry;
use App\Services\InstallationBlocked;
use App\Services\Setup;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class Install
{
    public function __invoke(Request $r)
    {
        abort_if(Setup::locked(), 404);
        abort_unless(in_array($r->getRealMethod(), ['GET', 'POST'], true) && $r->getRealMethod() === $r->method(), 405);
        abort_if($r->query->count() > 0, 400);

        try {
            $response = $this->wizard($r);
        } catch (ValidationException $e) {
            // Never flash database inputs, even when validation fails before connection.
            $response = redirect('/install')->withErrors($e->errors());
        }
        $response->headers->set('Cache-Control', 'private, no-store');
        $response->headers->set('Referrer-Policy', 'no-referrer');
        $response->headers->set('X-Frame-Options', 'DENY');

        return $response;
    }

    private function wizard(Request $r)
    {
        $session = $r->session();
        $step = $session->get('step', 1);
        $approval = $session->get('installer.file');
        $expires = $session->get('installer.expires', 0);
        if (! $approval || $expires <= time()) {
            $session->forget(['setup', 'step', 'installer']);
            if (! $r->isMethod('get')) {
                abort(403);
            }
            $step = 1;
            $approval = 'approve-'.bin2hex(random_bytes(16));
            $expires = time() + 3600;
            $session->put('installer', ['file' => $approval, 'expires' => $expires]);
        }
        $approved = Setup::approved($approval, $expires);
        if (! $approved && ($step !== 1 || $r->isMethod('post'))) {
            $session->forget(['setup', 'step']);

            return response()->view('auth.recovery', ['reason' => 'Browser approval is missing. Check the empty approval file in private storage and remove other approvals. Return to Welcome to retry.'], 403);
        }
        if (Setup::interrupted()) {
            if (! $approved) {
                return response()->view('auth.recovery', ['reason' => 'Setup is unavailable. Contact the hosting administrator.'], 409);
            }
            $phase = 'schema and seed data';
            if (is_file(Setup::path('pending'))) {
                $phase = 'installation lock';
            } elseif (@file_get_contents(Setup::path('installing')) === 'records') {
                $phase = 'pharmacy records';
            }

            return response()->view('auth.recovery', ['reason' => Setup::RECOVERY.' Last stage: '.$phase.'.'], 409);
        }
        $checks = $step === 1 ? [] : Setup::checks();
        if ($r->isMethod('get')) {
            return response()->view('install', compact('step', 'checks', 'approval'));
        }
        abort_unless(in_array($r->input('step'), [$step, (string) $step], true), 409);
        if ($step === 1) {
            $session->forget('setup');
            $session->regenerate(true);
        }
        if ($step >= 2 && in_array(false, $checks, true)) {
            return redirect('/install')->withErrors('Resolve server requirements first.');
        }
        if ($step === 3) {
            $db = $r->validate(['host' => ['required', 'string', 'max:253', 'regex:/^[a-zA-Z0-9.-]+$/D'], 'port' => 'required|integer|between:1,65535', 'database' => 'required|string|alpha_dash:ascii|max:64', 'username' => 'required|string|max:80', 'password' => 'required|string|max:255']);
            try {
                $state = Setup::databaseState($db);
                if ($state !== 'empty') {
                    return redirect('/install')->withErrors(match ($state) {
                        'existing' => 'Existing pharmacy detected. Restore the matching installation lock and key from backup. Do not reinstall.',
                        'partial' => 'Possible partial installation. Preserve these tables and follow SHARED-HOSTING.md. Retry only with a new empty database.',
                        default => 'Database already contains tables. Choose a separate empty database.',
                    });
                }
            } catch (\Throwable) {
                $message = $db['host'] === 'localhost'
                    ? 'Local connection failed. Try 127.0.0.1 for TCP or check the host supplied by your provider.'
                    : 'Connection failed. Check host, user, password and database permissions.';

                return redirect('/install')->withErrors($message);
            }
            session(['setup.db' => $db]);
        }
        if ($step === 4) {
            $profile = Entry::validateData('profile', $r->only(['name', 'owner', 'logo', 'address', 'state', 'district', 'pin', 'phone', 'email']));
            $licence = Entry::validateData('licences', ['name' => $profile['owner'], 'number' => $r->number, 'type' => $r->type, 'expires' => $r->expires, 'status' => 'Unverified']);
            session(['setup.profile' => $profile, 'setup.licence' => $licence]);
        }
        if ($step === 5) {
            $admin = $r->validate(['name' => 'required|string|max:255', 'email' => 'required|email|max:255', 'password' => ['required', 'confirmed', Password::min(12)->mixedCase()->numbers()->symbols(), 'max:72']]);
            $admin['password'] = bcrypt($admin['password']);
            session(['setup.admin' => $admin]);
        }
        if ($step === 6) {
            $r->validate(['theme' => 'required|in:classic']);
        }
        if ($step === 7) {
            try {
                Setup::finish($session->get('setup'), $approval, $expires);
            } catch (InstallationBlocked $e) {
                return response()->view('auth.recovery', ['reason' => $e->getMessage()], 409);
            } catch (\Throwable) {
                return redirect('/install')->withErrors(Setup::interrupted() ? Setup::RECOVERY : 'Setup stopped before migration. Check database connectivity, permissions and writable storage.');
            }
            $r->session()->invalidate();

            return redirect('/login')->with('notice', 'Installation complete. Sign in to configure your site.');
        }
        session(['step' => $step + 1]);

        return redirect('/install');
    }
}
