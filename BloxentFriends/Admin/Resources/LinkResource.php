<?php

namespace Paymenter\Extensions\Others\BloxentFriends\Admin\Resources;

use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Paymenter\Extensions\Others\BloxentFriends\Friends;
use Paymenter\Extensions\Others\BloxentFriends\Models\Earning;
use Paymenter\Extensions\Others\BloxentFriends\Models\Link;

class LinkResource extends Resource
{
    protected static ?string $model = Link::class;

    protected static string|\BackedEnum|null $navigationIcon = 'ri-user-add-line';

    protected static string|\UnitEnum|null $navigationGroup = 'Friends';

    protected static ?string $navigationLabel = 'Links and partners';

    protected static ?string $modelLabel = 'link';

    protected static ?string $slug = 'bloxent-friends-links';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Select::make('user_id')->label('Customer')->required()->unique(ignoreRecord: true)->disabledOn('edit')->searchable()->validationMessages(['unique' => 'This customer has a link already.'])
                ->getSearchResultsUsing(fn (string $search): array => User::where('email', 'like', "%$search%")->limit(20)->pluck('email', 'id')->all())->getOptionLabelUsing(fn ($value): ?string => User::find($value)?->email),
            TextInput::make('code')->label('End of the link')->required()->default(fn (): string => Friends::code())->regex('/^[a-z0-9-]{3,30}$/')->validationMessages(['regex' => '3 to 30 small letters, numbers and dashes.'])->unique(ignoreRecord: true)->helperText('Links with the old end stop working when you change it.'),
            TextInput::make('name')->label('Name friends see')->maxLength(40)->helperText('Empty: "A friend invites you".'),
            TextInput::make('percent')->label('Percent')->numeric()->minValue(0)->maxValue(100)->placeholder((string) Friends::$set['percent'])->helperText('Empty: as in the settings. Counts for bills from now on.'),
            TextInput::make('bills')->label('For how many bills of a friend')->integer()->minValue(0)->maxValue(1000)->placeholder((string) Friends::$set['bills'])->helperText('Empty: as in the settings. 0: all of them.'),
            Toggle::make('is_partner')->label('Partner')->helperText('Can ask for money instead of credit, when the settings allow payouts.'),
            Toggle::make('is_on')->label('On')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        $sum = fn (Link $link): string => Earning::where('side', 'inviter')->whereNotIn('state', ['back', 'refused'])->whereIn('person_id', $link->people()->select('id'))->selectRaw('currency_code, sum(amount) as amount')->groupBy('currency_code')->pluck('amount', 'currency_code')
            ->map(fn ($amount, string $code): string => number_format((float) $amount, 2)." $code")->join(', ') ?: 'Nothing yet';

        return $table->defaultSort('people_count', 'desc')->modifyQueryUsing(fn ($query) => $query->with('user')->withCount('people'))->emptyStateHeading('Nobody has a link yet')->emptyStateDescription('A customer gets one when they open "Invite friends" in their account.')
            ->columns([
                TextColumn::make('user.email')->label('Customer')->placeholder('Deleted')->searchable()->description(fn (Link $record): ?string => $record->is_partner ? 'Partner' : null),
                TextColumn::make('code')->label('Link')->searchable()->copyable()->copyableState(fn (Link $record): string => route('bxfriends.invited', $record->code)),
                TextColumn::make('visits')->label('Visits')->sortable(),
                TextColumn::make('people_count')->label('Accounts')->sortable(),
                TextColumn::make('brought')->label('Earned')->state($sum),
                TextColumn::make('terms')->label('Terms')->state(fn (Link $record): string => Friends::percent($record).' %, '.(($bills = Friends::bills($record)) ? "bills: $bills" : 'all bills')),
                TextColumn::make('is_on')->label('State')->formatStateUsing(fn (bool $state): string => $state ? 'On' : 'Off'),
            ])
            ->filters([TernaryFilter::make('is_partner')->label('Partner')])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => LinkResource\Pages\ManageLinks::route('/')];
    }
}
