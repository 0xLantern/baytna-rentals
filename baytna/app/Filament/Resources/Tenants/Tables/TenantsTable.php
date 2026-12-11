<?php

namespace App\Filament\Resources\Tenants\Tables;

use App\Models\Tenant;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class TenantsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable()->weight('medium')
                    ->description(fn (Tenant $r) => $r->nationality),
                TextColumn::make('kind')->badge()->color('gray')->formatStateUsing(fn ($state) => __(ucfirst($state))),
                TextColumn::make('phone')->searchable(),
                TextColumn::make('emirates_id')->label('Emirates ID')->searchable()->toggleable(),
                TextColumn::make('emirates_id_expiry')->label('EID expiry')->date()->sortable()
                    ->color(fn (Tenant $r) => $r->emirates_id_expiry?->isBefore(now()->addDays(30)) ? 'danger' : null),
                TextColumn::make('portal')->label('Portal')->badge()
                    ->state(fn (Tenant $r) => $r->hasPortalAccess() ? __('Active') : ($r->invite_expires_at?->isFuture() ? __('Invited') : null))
                    ->color(fn (Tenant $r) => $r->hasPortalAccess() ? 'success' : 'gray')->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('kind')->options(fn () => ['individual' => __('Individual'), 'company' => __('Company')]),
                Filter::make('eid_expiring')->label('Emirates ID expiring in 30 days')
                    ->query(fn ($query) => $query->whereDate('emirates_id_expiry', '<=', now()->addDays(30))),
            ])
            ->recordActions([EditAction::make()]);
    }
}
