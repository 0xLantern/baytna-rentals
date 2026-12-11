<?php

namespace App\Filament\Resources\Owners\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class OwnerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->required(),
            TextInput::make('phone')->tel(),
            TextInput::make('email')->email(),
            TextInput::make('emirates_id')->label('Emirates ID'),
            TextInput::make('commission_percent')->label('Management commission')->numeric()->suffix('%')
                ->default(0)->minValue(0)->maxValue(100)->required(),
            Textarea::make('notes')->columnSpanFull(),
        ]);
    }
}
