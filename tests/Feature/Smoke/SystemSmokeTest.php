<?php

namespace Tests\Feature\Smoke;

use Tests\TestCase;
use App\Models\User;
use App\Models\Empresa;
use App\Models\Licitacao;
use App\Models\Proposta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

class SystemSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_fluxo_completo_do_sistema()
    {
        // Check if ZipArchive is available (required for PHPWord)
        if (!class_exists('ZipArchive')) {
            $this->markTestSkipped('ZipArchive class not found, skipping DOCX generation test.');
        }

        // Forçar uso do banco de dados local (desativar integrações externas para o teste)
        config(['licitix.integracoes_ativas' => false]);
        config(['licitix.dados_simulados' => false]);

        // 1. Setup Tenant (Empresa & User)
        $empresa = Empresa::factory()->create([
            'nome_fantasia' => 'Empresa Teste Smoke',
            'razao_social' => 'Empresa Teste Smoke Ltda',
            'cnpj' => '00.000.000/0001-99'
        ]);

        $user = User::factory()->create([
            'email' => 'smoke@licitix.com.br',
            'password' => bcrypt('password'),
            'empresa_id' => $empresa->id
        ]);

        // 2. Login
        $response = $this->post('/login', [
            'email' => 'smoke@licitix.com.br',
            'password' => 'password',
        ]);
        $response->assertRedirect('/painel');
        $this->assertAuthenticatedAs($user);

        // 3. Simular Radar (Criar Licitação via Factory simulando busca)
        $licitacao = Licitacao::factory()->create([
            'empresa_id' => $empresa->id,
            'numero_edital' => '123/2026',
            'objeto' => 'Aquisição de suprimentos de informática',
            'status' => 'aberta'
        ]);

        // Verificar se aparece no Radar
        $response = $this->get('/radar-licitacoes');
        $response->assertStatus(200);
        $response->assertSee('123/2026'); // Validar pelo edital que é único

        // 4. Criar Proposta
        $response = $this->post(route('propostas.store'), [
            'licitacao_id' => $licitacao->id,
            'valor_total' => 10000.00,
            'status' => 'em_analise',
            'itens' => [
                [
                    'descricao' => 'Notebook Gamer',
                    'quantidade' => 2,
                    'valor_unitario' => 5000.00
                ]
            ]
        ]);
        $response->assertRedirect(route('propostas.index'));

        $proposta = Proposta::where('licitacao_id', $licitacao->id)->first();
        $this->assertNotNull($proposta);
        $this->assertEquals(10000.00, $proposta->valor_total);

        // 5. Gerar DOCX (Verificar se rota responde e arquivo é gerado)
        // Mock Storage para evitar sujeira
        Storage::fake('local');

        $response = $this->get(route('propostas.gerar-docx', $proposta->id));
        $response->assertStatus(200);
        // Verifica cabeçalho de download
        $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');

        // 6. Marcar como Ganha (Fluxo CRM)
        $response = $this->post(route('propostas.ganhar', $proposta->id));
        $response->assertSessionHas('success');

        $proposta->refresh();
        $this->assertEquals('ganhou', $proposta->status);

        // Verificar atualização na Licitação
        $licitacao->refresh();
        $this->assertEquals('concluida', $licitacao->status);
        $this->assertEquals('resultado', $licitacao->etapa_crm);

        // 7. Verificar Painel (Dashboard)
        $response = $this->get('/painel');
        $response->assertStatus(200);
        // Deve ter contadores ou infos
        // $response->assertSee('Propostas Ganhas'); // Exemplo hipotético
    }
}
