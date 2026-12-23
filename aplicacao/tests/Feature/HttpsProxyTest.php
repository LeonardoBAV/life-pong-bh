<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HttpsProxyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_home_gera_links_https_quando_o_proxy_informa_https(): void
    {
        config(['app.url' => 'https://lpbhrachao.com.br']);

        $this->withServerVariables([
            'HTTP_HOST' => 'lpbhrachao.com.br',
            'HTTPS' => 'off',
        ])->withHeaders([
            'X-Forwarded-Proto' => 'https',
            'X-Forwarded-Host' => 'lpbhrachao.com.br',
            'X-Forwarded-Port' => '443',
        ])->get('http://lpbhrachao.com.br/')
            ->assertOk()
            ->assertSee('href="https://lpbhrachao.com.br/admin"', false)
            ->assertSee('href="https://lpbhrachao.com.br/jogador"', false)
            ->assertDontSee('href="http://lpbhrachao.com.br/admin"', false);
    }

    public function test_login_do_admin_gera_formulario_https_atras_do_proxy(): void
    {
        config(['app.url' => 'https://lpbhrachao.com.br']);

        $this->withServerVariables([
            'HTTP_HOST' => 'lpbhrachao.com.br',
            'HTTPS' => 'off',
        ])->withHeaders([
            'X-Forwarded-Proto' => 'https',
            'X-Forwarded-Host' => 'lpbhrachao.com.br',
            'X-Forwarded-Port' => '443',
        ])->get('http://lpbhrachao.com.br/admin/login')
            ->assertOk()
            ->assertSee('https://lpbhrachao.com.br', false)
            ->assertSee('https://lpbhrachao.com.br/favicon.png', false)
            ->assertSee('https://lpbhrachao.com.br/images/logo-life-pong.png', false)
            ->assertDontSee('http://lpbhrachao.com.br/admin', false)
            ->assertDontSee('http://lpbhrachao.com.br/favicon.png', false)
            ->assertDontSee('http://lpbhrachao.com.br/images/logo-life-pong.png', false);

        $this->withServerVariables([
            'HTTP_HOST' => 'lpbhrachao.com.br',
            'HTTPS' => 'off',
        ])->withHeaders([
            'X-Forwarded-Proto' => 'https',
            'X-Forwarded-Host' => 'lpbhrachao.com.br',
            'X-Forwarded-Port' => '443',
        ])->get('http://lpbhrachao.com.br/jogador/login')
            ->assertOk()
            ->assertSee('https://lpbhrachao.com.br/favicon.png', false)
            ->assertSee('https://lpbhrachao.com.br/images/logo-life-pong.png', false)
            ->assertDontSee('http://lpbhrachao.com.br/favicon.png', false)
            ->assertDontSee('http://lpbhrachao.com.br/images/logo-life-pong.png', false);
    }

    public function test_home_mantem_http_quando_o_acesso_nao_passa_pelo_proxy(): void
    {
        $this->get('http://localhost/')
            ->assertOk()
            ->assertSee('href="http://localhost/admin"', false)
            ->assertDontSee('href="https://localhost/admin"', false);
    }
}
