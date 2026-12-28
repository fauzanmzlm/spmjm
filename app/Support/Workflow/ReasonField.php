<?php

namespace App\Support\Workflow;

use App\Support\Labels;
use Filament\Forms\Components\Textarea;

/**
 * The reason that must be given with a step that goes against an applicant or a colleague.
 */
class ReasonField
{
    public static function make(string $label, string $helperText): Textarea
    {
        return Textarea::make('reason')
            ->label(Labels::titleCase($label))
            ->helperText($helperText)
            ->rows(4)
            ->maxLength(2000)
            ->required()
            ->validationMessages(['required' => 'Nyatakan alasan.']);
    }
}
