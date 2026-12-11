<?php

namespace App\Filament\Resources\PaymentSubmissions\Tables;

use App\Models\PaymentSubmission;
use App\Support\Money;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PaymentSubmissionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['tenant', 'rentPayment.lease', 'reviewer']))
            ->columns([
                TextColumn::make('created_at')->label('Sent')->dateTime('d M Y H:i')->sortable(),
                TextColumn::make('tenant.name')->label('Tenant')->searchable()
                    ->description(fn (PaymentSubmission $r) => $r->rentPayment?->lease?->number),
                TextColumn::make('rentPayment.due_date')->label('For payment due')->date('d M Y')
                    ->description(fn (PaymentSubmission $r) => $r->rentPayment ? Money::format($r->rentPayment->total).' · '.__(\App\Models\RentPayment::STATUSES[$r->rentPayment->status] ?? '') : null),
                TextColumn::make('amount')->label('Amount sent')->money('AED', locale: fn () => Money::locale())
                    ->color(fn (PaymentSubmission $r) => $r->rentPayment && abs((float) $r->amount - $r->rentPayment->total) > 0.009 ? 'warning' : null),
                TextColumn::make('method')->formatStateUsing(fn ($state) => __(PaymentSubmission::METHODS[$state] ?? $state))
                    ->description(fn (PaymentSubmission $r) => $r->reference),
                TextColumn::make('paid_on')->label('Paid on')->date('d M Y'),
                TextColumn::make('status')->badge()
                    ->formatStateUsing(fn ($state) => __(PaymentSubmission::STATUSES[$state] ?? $state))
                    ->color(fn ($state) => ['pending' => 'warning', 'approved' => 'success', 'rejected' => 'danger'][$state] ?? 'gray')
                    ->description(fn (PaymentSubmission $r) => $r->review_note),
            ])
            ->filters([
                SelectFilter::make('status')->options(fn () => array_map('__', PaymentSubmission::STATUSES))->default('pending'),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([
                Action::make('file')->label('View proof')->icon('heroicon-o-paper-clip')
                    ->url(fn (PaymentSubmission $r) => route('landlord.proof', $r), shouldOpenInNewTab: true),
                Action::make('approve')->label('Approve')->icon('heroicon-o-check-circle')->color('success')
                    ->visible(fn (PaymentSubmission $r) => $r->status === 'pending')
                    ->requiresConfirmation()
                    ->modalDescription(__('The payment is marked as received on the date the tenant gave. A bounced cheque is replaced first, so its history stays.'))
                    ->action(function (PaymentSubmission $r) {
                        $r->approve(auth()->user());
                        Notification::make()->title(__('Payment marked as received'))->success()->send();
                    }),
                Action::make('reject')->label('Reject')->icon('heroicon-o-x-circle')->color('danger')
                    ->visible(fn (PaymentSubmission $r) => $r->status === 'pending')
                    ->schema([Textarea::make('note')->label('Reason the tenant will see')->required()->maxLength(300)])
                    ->action(fn (PaymentSubmission $r, array $data) => $r->reject(auth()->user(), $data['note'])),
            ]);
    }
}
