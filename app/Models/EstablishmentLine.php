<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A warrant post line of BKJ-BOR-AHK 2 (e.g. "Jururawat U5/U6/U7"), filled by one or more grades.
 */
class EstablishmentLine extends Model
{
    /**
     * Staff categories of BKJ-BOR-AHK 3.
     *
     * @var array<string, string>
     */
    public const CATEGORIES = [
        'jururawat' => 'Jururawat',
        'jm' => 'Jururawat Masyarakat',
        'pj' => 'Penolong Jururawat',
        'bidan' => 'Bidan Terlatih',
        'kontrak' => 'Jururawat Kontrak',
        'lain' => 'Lain-lain',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function grades(): BelongsToMany
    {
        return $this->belongsToMany(Grade::class)->withTimestamps();
    }

    public function establishments(): HasMany
    {
        return $this->hasMany(Establishment::class);
    }
}
