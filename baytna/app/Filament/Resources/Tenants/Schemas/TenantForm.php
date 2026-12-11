<?php

namespace App\Filament\Resources\Tenants\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class TenantForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('Tenant'))->columnSpanFull()->columns(2)->schema([
                Select::make('kind')->options(fn () => ['individual' => __('Individual'), 'company' => __('Company')])
                    ->default('individual')->required()->live(),
                TextInput::make('name')->required()
                    ->label(fn (Get $get) => $get('kind') === 'company' ? __('Company name') : __('Full name (as on Emirates ID)')),
                TextInput::make('phone')->tel()->required()->placeholder(__('+971 50 123 4567')),
                TextInput::make('email')->email(),
                TextInput::make('nationality'),
            ]),
            Section::make(__('Documents'))->columnSpanFull()->columns(2)->schema([
                TextInput::make('emirates_id')->label('Emirates ID')->placeholder(__('784-XXXX-XXXXXXX-X')),
                DatePicker::make('emirates_id_expiry')->label('Emirates ID expiry'),
                TextInput::make('passport_number'),
                TextInput::make('trade_license')->label('Trade licence')
                    ->visible(fn (Get $get) => $get('kind') === 'company'),
            ]),
            Textarea::make('notes')->columnSpanFull(),
        ]);
    }
}
