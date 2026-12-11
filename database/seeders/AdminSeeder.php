<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Empresa;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $email = env('LICITIX_ADMIN_EMAIL');
        $password = env('LICITIX_ADMIN_PASSWORD');
        $cnpj = env('LICITIX_ADMIN_CNPJ');

        if (! $email || ! $password || ! $cnpj) {
            throw new \RuntimeException('Defina LICITIX_ADMIN_EMAIL, LICITIX_ADMIN_PASSWORD e LICITIX_ADMIN_CNPJ para criar o administrador.');
        }

        $empresa = Empresa::firstOrCreate(['cnpj' => $cnpj], [
            'razao_social' => env('LICITIX_ADMIN_RAZAO_SOCIAL', 'Licitix'),
            'nome_fantasia' => env('LICITIX_ADMIN_NOME_FANTASIA', 'Licitix'),
            'cnpj' => $cnpj,
            'plano' => 'enterprise',
            'status' => 'ativa',
        ]);

        User::firstOrCreate(['email' => $email], [
            'nome' => env('LICITIX_ADMIN_NOME', 'Administrador'),
            'email' => $email,
            'password' => $password,
            'empresa_id' => $empresa->id,
            'role' => 'admin_empresa',
            'ativo' => true,
        ]);
    }
}
