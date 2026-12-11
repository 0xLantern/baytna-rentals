<?php

namespace App\Filament\Resources\Units\Schemas;

use App\Filament\Support\CurrentAccount;
use App\Models\Unit;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class UnitForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('Where'))->columnSpanFull()->columns(2)->schema([
                Select::make('property_id')->label('Property')
                    ->relationship('property', 'name', CurrentAccount::scope())
                    ->searchable()->preload()->required()->live(),
                Select::make('parent_id')->label('Inside (optional)')
                    ->helperText(__('For a room or partition inside a unit, or a bed inside a room.'))
                    ->relationship('parent', 'code', fn (Builder $query, Get $get) => CurrentAccount::scope()($query)
                        ->where('property_id', $get('property_id'))
                        ->whereIn('kind', ['unit', 'room', 'partition']))
                    ->getOptionLabelFromRecordUsing(fn (Unit $r) => trim(__(Unit::KINDS[$r->kind]).' '.($r->name ?: $r->code)))
                    ->searchable()->preload()
                    ->disabled(fn (Get $get) => blank($get('property_id'))),
            ]),
            Section::make(__('What'))->columnSpanFull()->columns(3)->schema([
                Select::make('kind')->options(fn () => array_map('__', Unit::KINDS))->default('unit')->required()->native(false),
                TextInput::make('code')->label('Number or code')->required()->placeholder(__('1204, R2, B-A')),
                TextInput::make('name')->placeholder(__('Optional')),
                TextInput::make('capacity')->label('People who can live here')->numeric()->minValue(1)->default(1)->required()
                    ->helperText(__('More than 1 allows several leases at once (shared room).')),
                TextInput::make('annual_rent')->label('Annual rent')->numeric()->prefix('AED')->default(0)->required(),
                Select::make('status')->options(fn () => array_map('__', Unit::STATUSES))->default('available')->required()
                    ->helperText(__('Occupied is worked out from active leases.')),
            ]),
            Textarea::make('notes')->columnSpanFull(),
        ]);
    }
}
