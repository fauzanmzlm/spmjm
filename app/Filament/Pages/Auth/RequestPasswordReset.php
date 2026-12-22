<?php

namespace App\Filament\Pages\Auth;

use Filament\Actions\Action;
use Filament\Auth\Pages\PasswordReset\RequestPasswordReset as BaseRequestPasswordReset;
use Filament\Support\Icons\Heroicon;

class RequestPasswordReset extends BaseRequestPasswordReset
{
    protected static bool $isDiscovered = false;

    public function hasLogo(): bool
    {
        return false;
    }

    protected function getRequestFormAction(): Action
    {
        return parent::getRequestFormAction()
            ->icon(Heroicon::OutlinedPaperAirplane);
    }
}
