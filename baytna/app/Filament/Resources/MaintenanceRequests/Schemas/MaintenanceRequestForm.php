<?php

namespace App\Filament\Resources\MaintenanceRequests\Schemas;

use App\Filament\Support\CurrentAccount;
use App\Models\MaintenanceRequest;
use App\Models\Unit;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class MaintenanceRequestForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Select::make('unit_id')->label('Where')
                ->relationship('unit', 'code', CurrentAccount::scope())
                ->getOptionLabelFromRecordUsing(fn (Unit $r) => $r->label)
                ->searchable(['code', 'name'])->preload()->required(),
            TextInput::make('title')->label('Short description')->required(),
            Select::make('category')->options(fn () => array_map('__', MaintenanceRequest::CATEGORIES))->default('other')->required(),
            Select::make('priority')->options(fn () => array_map('__', MaintenanceRequest::PRIORITIES))->default('medium')->required(),
            Select::make('status')->options(fn () => array_map('__', MaintenanceRequest::STATUSES))->default('open')->required(),
            TextInput::make('cost')->numeric()->prefix('AED'),
            Textarea::make('description')->label('Details')->columnSpanFull(),
            \Filament\Infolists\Components\TextEntry::make('photos')->label('Photos from tenant')->columnSpanFull()
                ->visible(fn (?\App\Models\MaintenanceRequest $record) => filled($record?->photos))
                ->state(fn (\App\Models\MaintenanceRequest $record) => collect($record->photos)->keys()
                    ->map(fn ($i) => '<a href="'.e(route('landlord.repair-photo', [$record, $i])).'" target="_blank" rel="noopener"><img src="'.e(route('landlord.repair-photo', [$record, $i])).'" alt="" style="width:96px;height:96px;object-fit:cover;border-radius:8px;display:inline-block;margin:0 8px 8px 0"></a>')->implode(''))
                ->html(),
        ]);
    }
}
