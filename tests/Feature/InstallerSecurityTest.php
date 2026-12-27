<?php

namespace Tests\Feature;

use App\Services\InstallationBlocked;
use App\Services\Setup;
use Tests\PharmacyCase;

class InstallerSecurityTest extends PharmacyCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['installed' => false, 'app.debug' => false]);
    }

    public function test_welcome_and_admin_identity_cannot_authorize_a_browser(): void
    {
        $this->get('/')->assertRedirect('/install');
        $this->get('/install')->assertOk()->assertSee('Approve this browser')
            ->assertHeader('X-Frame-Options', 'DENY')->assertDontSee('Server requirements');
        $name = session('installer.file');
        $this->assertMatchesRegularExpression('/^approve-[a-f0-9]{32}$/D', $name);
        $this->post('/install', ['step' => 1, 'approval' => $name])->assertForbidden()->assertSessionMissing('step');
        $this->actingAs($this->admin)->post('/install', ['step' => 1])->assertForbidden();
        $this->get('/install?step=7')->assertBadRequest();
        $this->post('/install', ['step' => 7])->assertForbidden();
        $this->assertFileDoesNotExist(Setup::path());
    }

    public function test_approval_is_bound_to_one_session_and_revocable(): void
    {
        $first = $this->approveInstaller();
        $this->flushSession();
        $this->get('/install')->assertOk();
        $second = Setup::path(session('installer.file'));
        $this->assertNotSame($first, $second);
        $this->post('/install', ['step' => 1, 'installer' => ['file' => basename($first)]])->assertForbidden();
        touch($second);
        $this->post('/install', ['step' => 1])->assertForbidden();
        unlink($first);
        file_put_contents($second, 'not empty');
        $this->post('/install', ['step' => 1])->assertForbidden();
        unlink($second);
        touch($second);
        $id = session()->getId();
        $this->post('/install', ['step' => 1])->assertRedirect('/install')->assertSessionHas('step', 2);
        $this->assertNotSame($id, session()->getId());
        $this->post('/install', ['step' => '2bad'])->assertStatus(409);
        $this->post('/install', ['step' => 7])->assertStatus(409);
        unlink($second);
        $this->post('/install', ['step' => 2])->assertForbidden()->assertSessionMissing('step')->assertSessionMissing('setup');
    }

    public function test_expiry_discards_the_old_wizard_and_database_state(): void
    {
        $old = $this->approveInstaller();
        $this->withSession(['installer.expires' => time() - 1, 'setup.db' => ['password' => 'private'], 'step' => 7])
            ->post('/install', ['step' => 7])->assertForbidden()->assertSessionMissing('setup');
        $this->get('/install')->assertOk()->assertSee('Welcome')->assertDontSee(basename($old));
        $this->assertFileDoesNotExist(Setup::path());
    }

    public function test_invalid_connection_data_is_never_flashed(): void
    {
        $this->approveInstaller();
        $this->withSession(['step' => 3])->post('/install', [
            'step' => 3, 'host' => '', 'port' => 3306, 'username' => 'PrivateUser',
            'database' => 'PrivateDB', 'password' => 'SecretInput',
        ])->assertRedirect('/install')->assertSessionHasErrors('host')->assertSessionMissing('_old_input')
            ->assertSessionMissing('setup.db');
        $this->get('/install')->assertDontSee('PrivateUser')->assertDontSee('PrivateDB')->assertDontSee('SecretInput');
    }

    public function test_recovery_requires_approval_and_preserves_pending_state(): void
    {
        file_put_contents(Setup::path('pending'), 'private-marker');
        $this->get('/install')->assertStatus(409)->assertDontSee('private-marker')->assertDontSee('Last stage');
        $this->post('/install', ['step' => 7])->assertForbidden();
        touch(Setup::path(session('installer.file')));
        $this->post('/install', ['step' => 1])->assertStatus(409)->assertSee('installation lock');
        $this->assertFileDoesNotExist(Setup::path());
        $this->assertSame('private-marker', file_get_contents(Setup::path('pending')));
    }

    public function test_installed_marker_is_authoritative_across_methods_and_sessions(): void
    {
        $this->approveInstaller();
        file_put_contents(Setup::path(), 'fixed');
        $this->get('/install')->assertNotFound();
        $this->post('/install', ['step' => 7])->assertNotFound();
        $this->flushSession();
        $this->get('/install?step=1')->assertNotFound();
        $this->withUnencryptedCookie(config('session.cookie'), 'invalid')->get('/install')->assertNotFound();
        foreach (['PUT', 'PATCH', 'DELETE', 'HEAD'] as $method) {
            $this->assertContains($this->call($method, '/install')->status(), [404, 405]);
        }
        $this->actingAs($this->admin)->get('/install')->assertNotFound();
        $this->assertSame('fixed', file_get_contents(Setup::path()));
    }

    public function test_commit_rechecks_approval_inside_mutex_before_connecting(): void
    {
        $file = $this->approveInstaller();
        unlink($file);
        $this->expectException(InstallationBlocked::class);
        $this->expectExceptionMessage('Browser approval expired or was removed.');
        Setup::finish([], basename($file), time() + 30);
    }
}
