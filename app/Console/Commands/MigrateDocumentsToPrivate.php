<?php

namespace App\Console\Commands;

use App\Models\Documento;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class MigrateDocumentsToPrivate extends Command
{
    protected $signature = 'documents:migrate-private {--dry-run : Apenas lista os arquivos que seriam movidos}';

    protected $description = 'Move certidões do disco público para o armazenamento privado';

    public function handle(): int
    {
        $public = Storage::disk('public');
        $private = Storage::disk('local');
        $dryRun = (bool) $this->option('dry-run');
        $migrated = 0;
        $skipped = 0;

        Documento::withoutGlobalScopes()->orderBy('id')->chunkById(100, function ($documentos) use ($public, $private, $dryRun, &$migrated, &$skipped): void {
            foreach ($documentos as $documento) {
                $path = ltrim($documento->caminho_arquivo, '/');

                if (! $public->exists($path)) {
                    if ($private->exists($path)) {
                        $skipped++;
                    } else {
                        $this->warn("Arquivo não encontrado: {$path}");
                    }
                    continue;
                }

                if ($dryRun) {
                    $this->line("Moveria: {$path}");
                    continue;
                }

                $stream = $public->readStream($path);
                if ($stream === false || ! $private->put($path, $stream)) {
                    if (is_resource($stream)) {
                        fclose($stream);
                    }

                    $this->error("Não foi possível copiar: {$path}");
                    continue;
                }

                if (is_resource($stream)) {
                    fclose($stream);
                }

                if (! $private->exists($path)) {
                    $this->error("Cópia não confirmada: {$path}");
                    continue;
                }

                $public->delete($path);
                $migrated++;
            }
        });

        $this->info("Arquivos migrados: {$migrated}; já privados: {$skipped}.");
        return self::SUCCESS;
    }
}
