<?php

namespace App\Console\Commands;

use App\Support\SyncJpnDeaths;
use Illuminate\Console\Command;

class SyncJpnDeathsCommand extends Command
{
    protected $signature = 'deaths:sync-jpn';

    protected $description = 'Semak data kematian JPN dan cipta calon menunggu pengesahan';

    public function handle(SyncJpnDeaths $sync): int
    {
        $run = $sync->handle();

        $this->info('Semakan JPN selesai. Calon baharu: '.$run->created_count);

        return self::SUCCESS;
    }
}
