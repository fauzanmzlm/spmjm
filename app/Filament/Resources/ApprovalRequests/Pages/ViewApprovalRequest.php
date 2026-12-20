<?php

namespace App\Filament\Resources\ApprovalRequests\Pages;

use App\Filament\Resources\ApprovalRequests\ApprovalRequestResource;
use App\Models\ApprovalRequest;
use App\Support\AccessScope;
use App\Support\ApprovalRequestReview;
use App\Support\ApprovalService;
use App\Support\Labels;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use RuntimeException;

class ViewApprovalRequest extends ViewRecord
{
    protected static string $resource = ApprovalRequestResource::class;

    public function content(Schema $schema): Schema
    {
        /** @var ApprovalRequest $record */
        $record = $this->getRecord();

        return $schema
            ->components([
                View::make('filament.approval-requests.review')
                    ->viewData(fn (): array => [
                        'review' => ApprovalRequestReview::present($record, auth()->user()),
                    ]),
            ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('lulus')
                ->label('Lulus')
                ->icon(Heroicon::OutlinedCheckCircle)
                ->color('success')
                ->visible(fn (): bool => AccessScope::canApprove(auth()->user()) && $this->getRecord()->status === 'pending')
                ->schema([
                    Textarea::make('remarks')->label(Labels::titleCase('Catatan'))->required(),
                ])
                ->action(fn (array $data) => $this->decide('approved', $data['remarks'])),
            Action::make('tolak')
                ->label('Tolak')
                ->icon(Heroicon::OutlinedXCircle)
                ->color('danger')
                ->visible(fn (): bool => AccessScope::canApprove(auth()->user()) && $this->getRecord()->status === 'pending')
                ->schema([
                    Textarea::make('remarks')->label(Labels::titleCase('Catatan'))->required(),
                ])
                ->action(fn (array $data) => $this->decide('rejected', $data['remarks'])),
        ];
    }

    private function decide(string $decision, string $remarks): void
    {
        try {
            /** @var ApprovalRequest $record */
            $record = $this->getRecord();
            ApprovalService::decide($record, auth()->user(), $decision, $remarks);
            Notification::make()->title('Keputusan disimpan.')->success()->send();
            $this->redirect(ApprovalRequestResource::getUrl('view', ['record' => $record]));
        } catch (RuntimeException $exception) {
            Notification::make()->title($exception->getMessage())->danger()->send();
        }
    }
}
