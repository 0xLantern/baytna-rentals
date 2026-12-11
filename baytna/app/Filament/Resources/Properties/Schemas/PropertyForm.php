<?php

namespace App\Filament\Resources\Properties\Schemas;

use App\Filament\Support\CurrentAccount;
use App\Models\Property;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PropertyForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('Property'))->columnSpanFull()->columns(2)->schema([
                TextInput::make('name')->required()->placeholder(__('Marina Heights Tower')),
                Select::make('type')->options(fn () => array_map('__', Property::TYPES))->required()->native(false),
                Select::make('owner_id')->label('Owner (optional)')
                    ->relationship('owner', 'name', CurrentAccount::scope())->searchable()->preload()
                    ->helperText(__('For management companies: who owns this property.'))
                    ->createOptionForm([
                        TextInput::make('name')->required(),
                        TextInput::make('phone')->tel(),
                        TextInput::make('commission_percent')->numeric()->suffix('%')->default(0),
                    ])
                    ->createOptionUsing(fn (array $data) => CurrentAccount::get()->owners()->create($data)->getKey()),
            ]),
            Section::make(__('Location'))->columnSpanFull()->columns(2)->schema([
                TextInput::make('community')->placeholder(__('Dubai Marina')),
                Select::make('emirate')->options(fn () => array_combine(Property::EMIRATES, array_map('__', Property::EMIRATES)))->default('Dubai')->required(),
                TextInput::make('makani')->label('Makani number'),
                TextInput::make('plot_number'),
                TextInput::make('dewa_premise')->label('DEWA premise number'),
            ]),
            Textarea::make('notes')->columnSpanFull(),
        ]);
    }
}
