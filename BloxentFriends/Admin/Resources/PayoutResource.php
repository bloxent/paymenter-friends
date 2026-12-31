<?php

namespace Paymenter\Extensions\Others\BloxentFriends\Admin\Resources;

use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Paymenter\Extensions\Others\BloxentFriends\Book;
use Paymenter\Extensions\Others\BloxentFriends\Friends;
use Paymenter\Extensions\Others\BloxentFriends\Models\Payout;

class PayoutResource extends Resource
{
    public const array STATES = ['asked' => 'To pay', 'paid' => 'Paid', 'refused' => 'Not paid'];

    protected static ?string $model = Payout::class;

    protected static string|\BackedEnum|null $navigationIcon = 'ri-bank-card-line';

    protected static string|\UnitEnum|null $navigationGroup = 'Friends';

    protected static ?string $modelLabel = 'payout';

    protected static ?string $slug = 'bloxent-friends-payouts';

    protected static ?int $navigationSort = 3;

    public static function shouldRegisterNavigation(): bool
    {
        return Friends::$set['least'] > 0 || Payout::exists();
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) (Payout::where('state', 'asked')->count() ?: '') ?: null;
    }

    public static function table(Table $table): Table
    {
        $open = fn (Payout $record): bool => $record->state === 'asked';

        return $table->defaultSort('id', 'desc')->modifyQueryUsing(fn ($query) => $query->with('user'))->emptyStateHeading('Nobody asked for money')
            ->columns([
                TextColumn::make('user.email')->label('Partner')->placeholder('Deleted')->searchable(),
                TextColumn::make('amount')->label('Amount')->formatStateUsing(fn (Payout $record): string => number_format($record->amount, 2)." $record->currency_code"),
                TextColumn::make('where')->label('Where to')->placeholder('Deleted after it was settled')->wrap()->visible(fn (): bool => (bool) auth()->user()?->hasPermission('admin.bxfriends.pay')),
                TextColumn::make('state')->label('State')->formatStateUsing(fn (string $state): string => self::STATES[$state] ?? $state)->description(fn (Payout $record): ?string => $record->note),
                TextColumn::make('created_at')->label('Asked')->since()->sortable(),
            ])
            ->filters([SelectFilter::make('state')->label('State')->options(self::STATES)])
            ->recordActions([
                Action::make('paid')->label('I sent the money')->color('success')->authorize('update')->visible($open)->requiresConfirmation()->modalDescription('We send nothing. Send it first, then press here.')
                    ->schema([TextInput::make('note')->label('Note for the partner')->maxLength(200)])->action(fn (Payout $record, array $data) => Book::settle($record, true, $data['note'] ?? null)),
                Action::make('refuse')->label('Do not pay')->color('danger')->authorize('update')->visible($open)->modalDescription('The partner keeps it and can choose again.')
                    ->schema([TextInput::make('note')->label('Why, for the partner')->required()->maxLength(200)])->action(fn (Payout $record, array $data) => Book::settle($record, false, $data['note'])),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => PayoutResource\Pages\ManagePayouts::route('/')];
    }
}
