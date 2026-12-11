<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            $this->command?->warn('Seeders de demonstração desabilitados fora dos ambientes local e de testes.');
            return;
        }

        if (! env('LICITIX_ADMIN_EMAIL') || ! env('LICITIX_ADMIN_PASSWORD') || ! env('LICITIX_ADMIN_CNPJ')) {
            $this->command?->warn('Admin não criado: defina LICITIX_ADMIN_EMAIL, LICITIX_ADMIN_PASSWORD e LICITIX_ADMIN_CNPJ.');
            return;
        }

        $this->call(AdminSeeder::class);
    }
}
