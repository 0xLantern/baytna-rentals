<?php

namespace App\Filament\Resources\MaintenanceRequests\Tables;

use App\Models\MaintenanceRequest;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class MaintenanceRequestsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['unit.property', 'unit.parent', 'tenant']))
            ->columns([
                TextColumn::make('created_at')->label('Reported')->date('d M Y')->sortable(),
                TextColumn::make('title')->searchable()->weight('medium')
                    ->description(fn (\App\Models\MaintenanceRequest $r) => $r->tenant ? __('From tenant :name', ['name' => $r->tenant->name]).($r->photos ? ' · '.trans_choice('{1} 1 photo|[2,*] :count photos', count($r->photos), ['count' => count($r->photos)]) : '') : null),
                TextColumn::make('unit.label')->label('Where'),
                TextColumn::make('category')->formatStateUsing(fn ($state) => __(MaintenanceRequest::CATEGORIES[$state] ?? $state)),
                TextColumn::make('priority')->badge()
                    ->formatStateUsing(fn ($state) => __(MaintenanceRequest::PRIORITIES[$state] ?? $state))
                    ->color(fn ($state) => ['urgent' => 'danger', 'high' => 'warning'][$state] ?? 'gray'),
                TextColumn::make('status')->badge()
                    ->formatStateUsing(fn ($state) => __(MaintenanceRequest::STATUSES[$state] ?? $state))
                    ->color(fn ($state) => ['done' => 'success', 'in_progress' => 'info'][$state] ?? 'warning'),
                TextColumn::make('cost')->money('AED', locale: fn () => \App\Support\Money::locale())->placeholder(__('—')),
            ])
            ->filters([
                SelectFilter::make('status')->options(fn () => array_map('__', MaintenanceRequest::STATUSES))->default('open'),
                SelectFilter::make('priority')->options(fn () => array_map('__', MaintenanceRequest::PRIORITIES)),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([EditAction::make()]);
    }
}
