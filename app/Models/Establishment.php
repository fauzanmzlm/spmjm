<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Number of warrant posts (jawatan) a facility holds on one post line.
 */
class Establishment extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['posts' => 'integer'];
    }

    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class);
    }

    public function line(): BelongsTo
    {
        return $this->belongsTo(EstablishmentLine::class, 'establishment_line_id');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
