<?php

namespace App\Console\Commands;

use App\Services\FixtureImporter;
use Illuminate\Console\Command;

class ImportFixtures extends Command
{
    protected $signature = 'fixtures:import';

    protected $description = 'Import the current Bundesliga season fixtures';

    public function handle(FixtureImporter $importer): int
    {
        $this->info('Importing Bundesliga fixtures...');

        $count = $importer->importCurrentSeason();

        $this->info("Imported {$count} fixtures.");

        return self::SUCCESS;
    }
}
