<p class="mb-3 text-sm text-gray-500 dark:text-gray-400">BKJ-BOR-AHK 6 · Senarai jururawat yang mempunyai sijil Pos Basik, Ijazah Sarjana Muda, Sarjana atau PhD.</p>

@livewire(\App\Livewire\Statistik\Ahk6Table::class, [
    'stateId' => $this->stateId,
    'sector' => $this->sector,
    'facilityId' => $this->facilityId,
], key('ahk6-table-'.($this->stateId ?? 'all').'-'.($this->sector ?? 'all').'-'.($this->facilityId ?? 'all')))
