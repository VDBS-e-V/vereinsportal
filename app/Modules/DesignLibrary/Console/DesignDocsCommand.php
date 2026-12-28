<?php

namespace App\Modules\DesignLibrary\Console;

use App\Modules\DesignLibrary\Support\DesignScaffolder;
use Illuminate\Console\Command;
use InvalidArgumentException;
use RuntimeException;

class DesignDocsCommand extends Command
{
    protected $signature = 'design:docs {package : Name des Pakets} {name : Name der Komponente, z. B. info-box} {--title= : Anzeigename} {--force : Vorhandenes überschreiben}';

    protected $description = 'Legt die Erklärseite einer vorhandenen Komponente an (Wofür, wann verwenden, Eigenschaften, Barrierefreiheit)';

    public function handle(): int
    {
        $scaffolder = new DesignScaffolder(base_path(), base_path('stubs/design'), false, (bool) $this->option('force'));

        try {
            $scaffolder->createDocs((string) $this->argument('package'), (string) $this->argument('name'), $this->option('title'));
        } catch (InvalidArgumentException|RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        foreach ($scaffolder->log() as $line) {
            $this->line($line);
        }

        $slug = DesignScaffolder::slug((string) $this->argument('package')).'-'.DesignScaffolder::slug((string) $this->argument('name'));
        $this->info('Erklärseite angelegt: '.url('/design/'.$slug.'-doku').' (nach npm run build)');

        return self::SUCCESS;
    }
}
