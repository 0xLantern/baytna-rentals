<?php

namespace App\Filament\Resources\Leases\Schemas;

use App\Models\Lease;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class LeaseInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('Agreement'))->columns(4)->columnSpanFull()->schema([
                TextEntry::make('tenant.name')->label('Tenant'),
                TextEntry::make('tenant.phone')->label('Phone'),
                TextEntry::make('unit.label')->label('Unit')->columnSpan(2),
                TextEntry::make('start_date')->date('d M Y'),
                TextEntry::make('end_date')->date('d M Y'),
                TextEntry::make('status')->badge()->formatStateUsing(fn ($state) => __(Lease::STATUSES[$state] ?? $state)),
                TextEntry::make('ejari_number')->label('Ejari')->placeholder(__('Not registered')),
                TextEntry::make('annual_rent')->money('AED', locale: fn () => \App\Support\Money::locale()),
                TextEntry::make('cheque_count')->label('Cheques'),
                TextEntry::make('security_deposit')->money('AED', locale: fn () => \App\Support\Money::locale()),
                IconEntry::make('vat_applicable')->label('5% VAT')->boolean(),
                TextEntry::make('ended_on')->date('d M Y')->visible(fn (Lease $r) => $r->status === 'ended'),
                TextEntry::make('end_reason')->visible(fn (Lease $r) => $r->status === 'ended')->columnSpan(3),
                TextEntry::make('notes')->placeholder(__('—'))->columnSpanFull(),
            ]),
        ]);
    }
}
