<?php

namespace App\Console\Commands;

use App\Models\Empresa;
use App\Models\User;
use Illuminate\Console\Command;

class CreateAdminCommand extends Command
{
    protected $signature = 'app:create-admin
        {--email= : E-mail do administrador}
        {--name= : Nome do administrador}
        {--password= : Senha; se omitida, será solicitada sem eco}
        {--cnpj= : CNPJ da empresa}
        {--razao-social= : Razão social da empresa}
        {--nome-fantasia= : Nome fantasia da empresa}';

    protected $description = 'Cria ou registra um administrador sem credenciais padrão';

    public function handle(): int
    {
        $email = $this->option('email') ?: $this->ask('E-mail do administrador');
        $name = $this->option('name') ?: $this->ask('Nome do administrador', 'Administrador');
        $password = $this->option('password') ?: $this->secret('Senha do administrador');
        $cnpj = $this->option('cnpj') ?: $this->ask('CNPJ da empresa');
        $razaoSocial = $this->option('razao-social') ?: $this->ask('Razão social', 'Licitix');
        $nomeFantasia = $this->option('nome-fantasia') ?: $this->ask('Nome fantasia', 'Licitix');

        if (! $email || ! $password || ! $cnpj) {
            $this->error('E-mail, senha e CNPJ são obrigatórios.');
            return self::FAILURE;
        }

        if (User::where('email', $email)->exists()) {
            $this->error('Já existe um usuário com este e-mail.');
            return self::FAILURE;
        }

        $empresa = Empresa::firstOrCreate(['cnpj' => $cnpj], [
            'razao_social' => $razaoSocial,
            'nome_fantasia' => $nomeFantasia,
            'plano' => 'basico',
            'status' => 'ativa',
        ]);

        User::create([
            'empresa_id' => $empresa->id,
            'nome' => $name,
            'email' => $email,
            'password' => $password,
            'role' => 'admin_empresa',
            'ativo' => true,
            'email_verified_at' => now(),
        ]);

        $this->info('Administrador criado com sucesso.');
        return self::SUCCESS;
    }
}
