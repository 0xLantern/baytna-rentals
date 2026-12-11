<?php

namespace App\Filament\Resources\Leases\Schemas;

use App\Filament\Support\CurrentAccount;
use App\Models\Lease;
use App\Models\Unit;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Carbon;

class LeaseForm
{
    public const CHEQUE_COUNTS = [1 => '1 cheque', 2 => '2 cheques', 3 => '3 cheques', 4 => '4 cheques', 6 => '6 cheques', 12 => '12 cheques (monthly)'];

    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('Who and where'))->columnSpanFull()->columns(2)->schema([
                Select::make('tenant_id')->label('Tenant')
                    ->relationship('tenant', 'name', CurrentAccount::scope())
                    ->searchable()->preload()->required()
                    ->createOptionForm([
                        TextInput::make('name')->required(),
                        TextInput::make('phone')->tel()->required(),
                        TextInput::make('emirates_id')->label('Emirates ID'),
                    ])
                    ->createOptionUsing(fn (array $data) => CurrentAccount::get()->tenants()->create($data)->getKey()),
                Select::make('unit_id')->label('Unit, room or bed')
                    ->relationship('unit', 'code', CurrentAccount::scope())
                    ->getOptionLabelFromRecordUsing(fn (Unit $r) => $r->label)
                    ->searchable(['code', 'name'])->preload()->required()->live()
                    ->afterStateUpdated(function ($state, Set $set) {
                        if ($unit = Unit::find($state)) {
                            $set('annual_rent', $unit->annual_rent);
                        }
                    }),
            ]),
            Section::make(__('Term'))->columnSpanFull()->columns(3)->schema([
                DatePicker::make('start_date')->required()->default(today())->live()
                    ->afterStateUpdated(fn ($state, Set $set) => $state
                        ? $set('end_date', Carbon::parse($state)->addYear()->subDay()->toDateString())
                        : null),
                DatePicker::make('end_date')->required()->default(today()->addYear()->subDay())->after('start_date'),
                Select::make('status')->options(fn () => ['active' => __('Active now'), 'draft' => __('Draft (no cheques yet)')])
                    ->default('active')->required()->hiddenOn('edit'),
                Select::make('status')->options(fn () => array_map('__', Lease::STATUSES))->required()->visibleOn('edit')
                    ->disabled(fn (?Lease $record) => $record?->status === 'ended'),
            ]),
            Section::make(__('Rent and cheques'))->columnSpanFull()->columns(3)->schema([
                TextInput::make('annual_rent')->numeric()->prefix('AED')->required()->minValue(0),
                Select::make('cheque_count')->label('Paid in')->options(fn () => array_map('__', self::CHEQUE_COUNTS))->default(4)->required()
                    ->helperText(__('Cheques are scheduled when the lease becomes active.'))
                    ->disabled(fn (?Lease $record) => $record?->payments()->exists()),
                TextInput::make('security_deposit')->numeric()->prefix('AED')->default(0)
                    ->helperText(__('Usually 5% (unfurnished) or 10% (furnished).')),
                Toggle::make('vat_applicable')->label('Commercial lease: add 5% VAT')->inline(false),
                TextInput::make('ejari_number')->label('Ejari number'),
            ]),
            Textarea::make('notes')->columnSpanFull(),
        ]);
    }
}
