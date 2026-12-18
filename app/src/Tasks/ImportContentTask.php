<?php

declare(strict_types=1);

namespace App\Tasks;

use App\Content\ContentImporter;
use SilverStripe\Control\Director;
use SilverStripe\Dev\BuildTask;
use SilverStripe\PolyExecution\PolyOutput;
use SilverStripe\Versioned\Versioned;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Throwable;

/**
 * Imports content JSON files (destination, resort, article) – e.g. produced with the Content-Ingest skill.
 * Default: changes stay in draft for review in the CMS; --publish publishes them.
 *
 * Run: vendor/bin/sake tasks:import-content --file=app/content/inbox/algarve.json
 *      vendor/bin/sake tasks:import-content --dir=app/content/inbox --publish
 */
class ImportContentTask extends BuildTask
{
    protected static string $commandName = 'import-content';

    protected string $title = 'Hole in One: Inhalte importieren (JSON)';

    protected static string $description = 'Importiert Destinationen, Resortprofile und Magazinartikel aus JSON-Dateien (Format: docs/content-format.md). Standard: als Entwurf.';

    public function getOptions(): array
    {
        return [
            new InputOption('file', null, InputOption::VALUE_REQUIRED, 'Eine JSON-Datei (Pfad relativ zum Projekt oder absolut)'),
            new InputOption('dir', null, InputOption::VALUE_REQUIRED, 'Alle *.json eines Ordners'),
            new InputOption('publish', null, InputOption::VALUE_NONE, 'Direkt veröffentlichen statt als Entwurf speichern'),
        ];
    }

    protected function execute(InputInterface $input, PolyOutput $output): int
    {
        $files = [];
        if ($input->getOption('file')) {
            $files[] = $this->path((string) $input->getOption('file'));
        }
        if ($input->getOption('dir')) {
            $files = array_merge($files, glob(rtrim($this->path((string) $input->getOption('dir')), '/') . '/*.json') ?: []);
        }
        if (!$files) {
            $output->writeln('<error>Bitte --file=… oder --dir=… angeben.</error>');

            return Command::INVALID;
        }

        $importer = ContentImporter::create((bool) $input->getOption('publish'));
        $failed = 0;
        Versioned::withVersionedMode(function () use ($files, $importer, $output, &$failed): void {
            Versioned::set_stage(Versioned::DRAFT);
            // Destinations before resorts and articles (they reference destinations).
            usort($files, static fn (string $a, string $b): int => self::rank($a) <=> self::rank($b));
            foreach ($files as $file) {
                try {
                    $output->writeln($importer->importFile($file));
                } catch (Throwable $e) {
                    $failed++;
                    $output->writeln('<error>' . basename($file) . ': ' . $e->getMessage() . '</error>');
                }
            }
        });

        foreach ($importer->getMissingImages() as $file => $title) {
            $output->writeln('<comment>Bild fehlt: ' . $file . ' (' . $title . ') – in app/content/images ablegen und erneut importieren.</comment>');
        }

        return $failed > 0 ? Command::FAILURE : Command::SUCCESS;
    }

    private function path(string $path): string
    {
        return str_starts_with($path, '/') ? $path : Director::baseFolder() . '/' . $path;
    }

    private static function rank(string $file): int
    {
        $data = json_decode((string) @file_get_contents($file), true);

        return match (is_array($data) ? ($data['type'] ?? '') : '') {
            'destination' => 0,
            'resort' => 1,
            default => 2,
        };
    }
}
