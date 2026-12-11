<?php

namespace App\Filament\Support;

use App\Models\RentPayment;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;

/** Cheque lifecycle actions and columns, shared by the payments list and the lease page. */
class PaymentActions
{
    public static function columns(bool $withLease = true): array
    {
        return array_values(array_filter([
            TextColumn::make('due_date')->date('d M Y')->sortable()
                ->color(fn (RentPayment $r) => in_array($r->status, ['pending', 'deposited', 'bounced']) && $r->due_date->lt(today()) ? 'danger' : null),
            $withLease ? TextColumn::make('lease.tenant.name')->label('Tenant')->searchable()
                ->description(fn (RentPayment $r) => $r->lease?->number) : null,
            TextColumn::make('sequence')->label('#')->formatStateUsing(fn (RentPayment $r) => __(':n of :total', ['n' => $r->sequence, 'total' => $r->lease?->cheque_count])),
            TextColumn::make('amount')->money('AED', locale: fn () => \App\Support\Money::locale())
                ->description(fn (RentPayment $r) => (float) $r->vat_amount > 0 ? __('+ AED :amount VAT', ['amount' => number_format((float) $r->vat_amount, 2)]) : null),
            TextColumn::make('method')->formatStateUsing(fn ($state) => __(RentPayment::METHODS[$state] ?? $state)),
            TextColumn::make('cheque_number')->label('Cheque no.')->placeholder(__('—'))->searchable()
                ->description(fn (RentPayment $r) => $r->bank),
            TextColumn::make('status')->badge()
                ->formatStateUsing(fn ($state) => __(RentPayment::STATUSES[$state] ?? $state))
                ->color(fn ($state) => RentPayment::STATUS_COLORS[$state] ?? 'gray'),
            TextColumn::make('paid_on')->date('d M Y')->placeholder(__('—'))->toggleable(),
        ]));
    }

    public static function group(): ActionGroup
    {
        return ActionGroup::make([
            Action::make('details')->label('Cheque details')->icon('heroicon-o-pencil-square')
                ->visible(fn (RentPayment $r) => in_array($r->status, ['pending', 'deposited']))
                ->fillForm(fn (RentPayment $r) => $r->only(['method', 'cheque_number', 'bank', 'due_date']))
                ->schema(self::chequeFields())
                ->action(fn (RentPayment $r, array $data) => $r->update($data)),

            Action::make('deposit')->label('Mark deposited')->icon('heroicon-o-building-library')->color('info')
                ->visible(fn (RentPayment $r) => $r->status === 'pending' && $r->method === 'cheque')
                ->action(fn (RentPayment $r) => $r->markDeposited()),

            Action::make('clear')->label('Mark cleared / received')->icon('heroicon-o-check-circle')->color('success')
                ->visible(fn (RentPayment $r) => in_array($r->status, ['pending', 'deposited']))
                ->schema([DatePicker::make('paid_on')->label('Received on')->default(today())->required()])
                ->action(fn (RentPayment $r, array $data) => $r->markCleared($data['paid_on'])),

            Action::make('bounce')->label('Mark bounced')->icon('heroicon-o-x-circle')->color('danger')
                ->visible(fn (RentPayment $r) => in_array($r->status, ['pending', 'deposited']) && $r->method === 'cheque')
                ->schema([TextInput::make('note')->label('Bank reason (optional)')])
                ->requiresConfirmation()
                ->action(fn (RentPayment $r, array $data) => $r->markBounced($data['note'] ?? null)),

            Action::make('replace')->label('Replace with new payment')->icon('heroicon-o-arrow-path')->color('warning')
                ->visible(fn (RentPayment $r) => in_array($r->status, ['pending', 'bounced']))
                ->fillForm(fn (RentPayment $r) => ['method' => 'cheque', 'due_date' => $r->due_date])
                ->schema(self::chequeFields())
                ->modalDescription(__('The original stays on record as "Replaced".'))
                ->action(fn (RentPayment $r, array $data) => $r->replaceWith($data)),
        ]);
    }

    private static function chequeFields(): array
    {
        return [
            Select::make('method')->options(fn () => array_map('__', RentPayment::METHODS))->required(),
            TextInput::make('cheque_number')->label('Cheque number'),
            TextInput::make('bank'),
            DatePicker::make('due_date')->label('Cheque date / due date')->required(),
        ];
    }
}
