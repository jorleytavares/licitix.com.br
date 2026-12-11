<?php

namespace Tests\Feature\Smoke;

use Tests\TestCase;
use App\Models\User;
use App\Models\Empresa;
use App\Models\Licitacao;
use App\Models\Proposta;
use App\Services\DocumentoService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Foundation\Testing\RefreshDatabase;

class SecureDocumentTest extends TestCase
{
    use RefreshDatabase;

    public function test_document_upload_is_secure_and_downloadable()
    {
        Storage::fake('local');
        Storage::fake('public');

        // 1. Setup Tenant & User
        $empresa = Empresa::factory()->create([
            'razao_social' => 'Empresa Segura Ltda',
            'cnpj' => '11.111.111/0001-11'
        ]);

        $user = User::factory()->create([
            'empresa_id' => $empresa->id
        ]);

        // 2. Create Proposta
        $licitacao = Licitacao::factory()->create(['empresa_id' => $empresa->id]);
        $proposta = Proposta::create([
            'empresa_id' => $empresa->id, // Explicitly set tenant
            'licitacao_id' => $licitacao->id,
            'status' => 'identificada',
            'valor_total' => 1000.00,
            'codigo' => 'TEST-SECURE-01'
        ]);

        // 3. Upload Document
        $file = UploadedFile::fake()->create('contrato_sigiloso.pdf', 100); // 100KB

        $response = $this->actingAs($user)
            ->post(route('propostas.documentos.store', $proposta->id), [
                'tipo' => 'Proposta Técnica',
                'arquivo' => $file
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        // 4. Verify Storage Location (MUST be in 'local' disk, NOT 'public')
        $documento = $proposta->documentos()->first();
        $this->assertNotNull($documento);

        // Check if file exists in 'local' disk
        Storage::disk('local')->assertExists($documento->caminho_arquivo);

        // Check if file DOES NOT exist in 'public' disk (it shouldn't be accessible via URL)
        Storage::disk('public')->assertMissing($documento->caminho_arquivo);

        // 5. Verify Download Route
        $downloadResponse = $this->actingAs($user)
            ->get(route('propostas.documentos.download', [
                'proposta' => $proposta->id,
                'documento' => $documento->id
            ]));

        $downloadResponse->assertOk();
        $downloadResponse->assertHeader('content-disposition', 'attachment; filename=contrato_sigiloso.pdf');
    }

    public function test_unauthorized_user_cannot_download_document()
    {
        Storage::fake('local');

        // Owner
        $empresa1 = Empresa::factory()->create(['razao_social' => 'Empresa 1']);
        $user1 = User::factory()->create(['empresa_id' => $empresa1->id]);
        $licitacao = Licitacao::factory()->create(['empresa_id' => $empresa1->id]);
        $proposta = Proposta::create([
            'empresa_id' => $empresa1->id,
            'licitacao_id' => $licitacao->id,
            'status' => 'aberta',
            'codigo' => 'P1'
        ]);

        $file = UploadedFile::fake()->create('segredo.pdf');
        $this->actingAs($user1)->post(route('propostas.documentos.store', $proposta->id), [
            'tipo' => 'Habilitação',
            'arquivo' => $file
        ]);
        $documento = $proposta->documentos()->first();

        // Attacker (Other Company)
        $empresa2 = Empresa::factory()->create(['razao_social' => 'Empresa 2']);
        $user2 = User::factory()->create(['empresa_id' => $empresa2->id]);

        $response = $this->actingAs($user2)
            ->get(route('propostas.documentos.download', [
                'proposta' => $proposta->id,
                'documento' => $documento->id
            ]));

        // Should return 404 because of Global Scope (EmpresaScope) filtering the Proposta/Documento query
        $response->assertNotFound();
    }

    public function test_unauthorized_user_cannot_delete_proposal_document()
    {
        Storage::fake('local');

        $empresa1 = Empresa::factory()->create(['razao_social' => 'Empresa 1']);
        $user1 = User::factory()->create(['empresa_id' => $empresa1->id]);
        $licitacao = Licitacao::factory()->create(['empresa_id' => $empresa1->id]);
        $proposta = Proposta::create([
            'empresa_id' => $empresa1->id,
            'licitacao_id' => $licitacao->id,
            'status' => 'aberta',
            'valor_total' => 1000,
            'codigo' => 'P-DELETE-01',
        ]);

        $this->actingAs($user1)->post(route('propostas.documentos.store', $proposta->id), [
            'tipo' => 'Habilitação',
            'arquivo' => UploadedFile::fake()->create('segredo.pdf'),
        ]);
        $documento = $proposta->documentos()->first();

        $empresa2 = Empresa::factory()->create(['razao_social' => 'Empresa 2']);
        $user2 = User::factory()->create(['empresa_id' => $empresa2->id]);

        $response = $this->actingAs($user2)->delete(route('propostas.documentos.destroy', [
            'proposta' => $proposta->id,
            'documento' => $documento->id,
        ]));

        $response->assertNotFound();
        $this->assertDatabaseHas('proposta_documentos', ['id' => $documento->id]);
    }

    public function test_certidao_is_private_and_downloadable()
    {
        Storage::fake('local');
        Storage::fake('public');

        $empresa = Empresa::factory()->create(['razao_social' => 'Empresa Certidões']);
        $user = User::factory()->create(['empresa_id' => $empresa->id]);
        $this->actingAs($user);

        $created = app(DocumentoService::class)->criarDocumento([
            'nome' => 'Certidão Negativa',
            'tipo' => 'Fiscal',
            'validade' => now()->addYear()->toDateString(),
        ], UploadedFile::fake()->create('certidao.pdf'));

        Storage::disk('local')->assertExists($created->caminho_arquivo);
        Storage::disk('public')->assertMissing($created->caminho_arquivo);

        $response = $this->actingAs($user)->get(route('documentos.download', $created));
        $response->assertOk();
        $this->assertStringContainsString('attachment', $response->headers->get('content-disposition'));
    }
}
