<?php

namespace Tests\Feature;

use App\Http\Controllers\Pwa\PwaController;
use App\Models\Agent;
use App\Models\User;
use Illuminate\Http\Request;
use Tests\TestCase;

class PwaOfflineShellTest extends TestCase
{
    public function test_local_pwa_shells_do_not_require_a_server_session(): void
    {
        foreach ([
            '/pwa/login',
            '/pwa/pointage-shell',
            '/pwa/dashboard',
            '/pwa/carnet',
            '/pwa/clients',
            '/pwa/cycles-liste',
            '/pwa/collectes-liste',
            '/pwa/sync',
            '/pwa/security-pin',
            '/pwa/gains',
            '/pwa/stats',
        ] as $path) {
            $this->get($path)->assertOk();
        }
    }

    public function test_server_data_endpoints_remain_protected(): void
    {
        $this->getJson('/pwa/gains/rapport?month=2026-12')->assertUnauthorized();
        $this->getJson('/pwa/get-initial-data')->assertUnauthorized();
    }

    public function test_sync_permission_rejects_a_server_session_for_another_local_account(): void
    {
        $agent = new Agent();
        $agent->setRawAttributes([
            'id' => 7,
            'code_agent' => 'NEC-00007',
            'can_sync' => true,
        ], true);

        $user = new User();
        $user->setRelation('agent', $agent);

        $request = Request::create('/pwa/check-sync-permission', 'GET', [
            'matricule' => 'NEC-00001',
        ]);
        $request->setUserResolver(fn () => $user);

        $response = (new PwaController())->checkPermission($request);

        $this->assertSame(403, $response->getStatusCode());
        $this->assertSame('account_mismatch', $response->getData(true)['code']);
    }
}
