<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use App\Services\TokocryptoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PortfolioBatasAsetKecilTest extends TestCase
{
    use RefreshDatabase;

    private function buatUser(): User
    {
        return User::factory()->create(['username' => fake()->unique()->userName(), 'role' => 'admin']);
    }

    public function test_batas_tersimpan_per_user_dan_dipakai_di_portofolio(): void
    {
        Http::fake();
        $this->withoutMiddleware(\App\Http\Middleware\CheckMenuAccess::class);
        $this->mock(TokocryptoService::class, function ($m) {
            $m->shouldIgnoreMissing();
            $m->shouldReceive('getPortfolio')->andReturn(['usdt_idr_rate' => 16000, 'is_live' => false, 'balances' => []]);
            $m->shouldReceive('getAllPrices')->andReturn([]);
        });
        $user = $this->buatUser();
        $lain = $this->buatUser();

        $this->actingAs($user)->get('/portfolio')->assertOk()->assertViewHas('batas_aset_kecil_usdt', 5.0);
        $this->post('/portfolio/batas-aset-kecil', ['batas_aset_kecil' => '10'])->assertRedirect('/portfolio');
        $this->get('/portfolio')->assertOk()->assertViewHas('batas_aset_kecil_usdt', 10.0)->assertSee('value="10"', false);

        $this->post('/portfolio/batas-aset-kecil', ['batas_aset_kecil' => '-1'])->assertSessionHasErrors('batas_aset_kecil');
        $this->assertSame(1, Setting::where('key', 'like', 'portfolio_batas%')->count());

        $this->actingAs($lain)->get('/portfolio')->assertViewHas('batas_aset_kecil_usdt', 5.0);
    }
}
