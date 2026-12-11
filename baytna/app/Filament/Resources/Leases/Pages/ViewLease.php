<?php

namespace App\Filament\Resources\Leases\Pages;

use App\Filament\Resources\Leases\LeaseResource;
use App\Models\Lease;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewLease extends ViewRecord
{
    protected static string $resource = LeaseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('activate')->label('Activate and schedule cheques')->color('success')
                ->visible(fn (Lease $record) => $record->status === 'draft')
                ->requiresConfirmation()
                ->action(function (Lease $record) {
                    $record->update(['status' => 'active']);
                    $this->redirect(LeaseResource::getUrl('view', ['record' => $record]));
                }),
            Action::make('end')->label('End lease')->color('danger')
                ->visible(fn (Lease $record) => $record->status === 'active')
                ->schema([
                    DatePicker::make('ended_on')->label('Move-out date')->default(today())->required(),
                    TextInput::make('reason')->required()->placeholder(__('Lease expired, early termination…')),
                ])
                ->modalDescription(__('Pending cheques dated after move-out are cancelled. Cleared payments stay on record.'))
                ->action(function (Lease $record, array $data) {
                    $record->end($data['ended_on'], $data['reason']);
                    Notification::make()->title(__('Lease ended'))->success()->send();
                    $this->redirect(LeaseResource::getUrl('view', ['record' => $record]));
                }),
            EditAction::make(),
        ];
    }
}
