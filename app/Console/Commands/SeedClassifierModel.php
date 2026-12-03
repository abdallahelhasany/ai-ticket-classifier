<?php

namespace App\Console\Commands;

use App\Classification\ModelTrainer;
use App\Models\Correction;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('classifier:seed {--force : Rebuild even though human corrections exist (they stop having any effect)}')]
#[Description('Rebuild the local classifier model from the seed corpus')]
class SeedClassifierModel extends Command
{
    public function handle(ModelTrainer $trainer): int
    {
        if (Correction::query()->exists() && ! $this->option('force')) {
            $this->error('Human corrections exist and a rebuild discards what they taught the model. Use --force to rebuild anyway.');

            return self::FAILURE;
        }

        $corpus = require database_path('data/training_corpus.php');
        $trainer->seed($corpus);

        $this->info(count($corpus).' seed tickets loaded into the local model.');

        return self::SUCCESS;
    }
}
