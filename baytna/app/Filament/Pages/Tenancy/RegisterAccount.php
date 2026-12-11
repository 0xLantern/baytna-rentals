<?php

namespace App\Filament\Pages\Tenancy;

use App\Models\Account;
use Filament\Forms\Components\TextInput;
use Filament\Pages\Tenancy\RegisterTenant;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class RegisterAccount extends RegisterTenant
{
    public static function getLabel(): string
    {
        return __('Set up your business');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Business or landlord name')->required()->maxLength(120),
            TextInput::make('phone')->tel(),
            TextInput::make('trn')->label('VAT TRN (optional)')->maxLength(20),
        ]);
    }

    protected function handleRegistration(array $data): Model
    {
        $base = Str::slug($data['name']) ?: 'account';
        $slug = $base;
        for ($i = 2; Account::where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        $account = Account::create($data + ['slug' => $slug, 'email' => auth()->user()->email]);
        $account->users()->attach(auth()->user());

        return $account;
    }
}
