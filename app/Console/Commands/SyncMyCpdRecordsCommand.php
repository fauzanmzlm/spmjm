<?php

namespace App\Console\Commands;

use App\Support\SyncMyCpdRecords;
use Illuminate\Console\Command;

class SyncMyCpdRecordsCommand extends Command
{
    protected $signature = 'cpd:sync-mycpd';

    protected $description = 'Semak rekod CPD daripada myCPD dan simpan salinan dalam SPMJM';

    public function handle(SyncMyCpdRecords $sync): int
    {
        $result = $sync->handle();

        $this->info('Semakan myCPD selesai. Rekod disimpan: '.$result['stored_count']);

        return self::SUCCESS;
    }
}
