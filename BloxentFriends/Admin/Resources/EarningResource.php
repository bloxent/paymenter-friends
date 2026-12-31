<?php

namespace Paymenter\Extensions\Others\BloxentFriends\Admin\Resources;

use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Paymenter\Extensions\Others\BloxentFriends\Book;
use Paymenter\Extensions\Others\BloxentFriends\Models\Earning;
use Paymenter\Extensions\Others\BloxentFriends\Models\Person;

class EarningResource extends Resource
{
    public const array STATES = ['waiting' => 'Waits for its day', 'look' => 'Please look', 'ready' => 'Partner can choose', 'asked' => 'In a payout', 'given' => 'Given as credit', 'paid' => 'Paid out', 'back' => 'Refunded', 'refused' => 'Not given'];

    protected static ?string $model = Earning::class;

    protected static string|\BackedEnum|null $navigationIcon = 'ri-coins-line';

    protected static string|\UnitEnum|null $navigationGroup = 'Friends';

    protected static ?string $navigationLabel = 'What it brought';

    protected static ?string $modelLabel = 'entry';

    protected static ?string $pluralModelLabel = 'what it brought';

    protected static ?string $slug = 'bloxent-friends-earnings';

    protected static ?int $navigationSort = 2;

    public static function getNavigationBadge(): ?string
    {
        return (string) (Earning::where('state', 'look')->count() ?: '') ?: null;
    }

    public static function sum(): string
    {
        return 'Last 30 days: '.Person::where('created_at', '>', now()->subDays(30))->count().' came through a link, '.Earning::where('side', 'inviter')->where('created_at', '>', now()->subDays(30))->where('state', '!=', 'back')->distinct()->count('person_id').' of all who came paid a bill.';
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->modifyQueryUsing(fn ($query) => $query->with(['user', 'person.user', 'person.link.user', 'invoice']))->emptyStateHeading('Nothing yet')
            ->columns([
                TextColumn::make('user.email')->label('For')->placeholder('Deleted')->searchable()->description(fn (Earning $record): string => $record->side === 'inviter' ? 'Invited '.($record->person->user?->email ?? 'somebody who is gone') : 'Was invited by '.($record->person->link->user?->email ?? 'somebody who is gone')),
                TextColumn::make('amount')->label('Amount')->formatStateUsing(fn (Earning $record): string => number_format($record->amount, 2)." $record->currency_code")->description(fn (Earning $record): string => "$record->percent % of bill ".($record->invoice?->number ?: '#'.($record->invoice_id ?? '?'))),
                TextColumn::make('state')->label('State')->formatStateUsing(fn (string $state): string => self::STATES[$state] ?? $state)->wrap()
                    ->description(fn (Earning $record): ?string => match ($record->state) { 'look' => 'Both used the same internet connection. A family, or one person twice?', 'waiting' => 'Until '.$record->due_at->toFormattedDateString(), default => null }),
                TextColumn::make('created_at')->label('When')->since()->sortable(),
            ])
            ->filters([SelectFilter::make('state')->label('State')->options(self::STATES)])
            ->recordActions([
                Action::make('give')->label('Two people: give it')->color('success')->authorize('update')->visible(fn (Earning $record): bool => $record->state === 'look')->requiresConfirmation()->modalDescription('Holds for both sides and for all later bills of this friend.')->action(fn (Earning $record) => Book::clear($record)),
                Action::make('refuse')->label('Do not give')->color('danger')->authorize('update')->visible(fn (Earning $record): bool => in_array($record->state, ['look', 'waiting'], true))->requiresConfirmation()->action(fn (Earning $record) => Earning::whereKey($record->id)->whereIn('state', ['look', 'waiting'])->update(['state' => 'refused'])),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => EarningResource\Pages\ManageEarnings::route('/')];
    }
}
