<?php

namespace Paymenter\Extensions\Others\BloxentFriends\Admin\Resources;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Paymenter\Extensions\Others\BloxentFriends\Friends;
use Paymenter\Extensions\Others\BloxentFriends\Models\Step;

class StepResource extends Resource
{
    protected static ?string $model = Step::class;

    protected static string|\BackedEnum|null $navigationIcon = 'ri-bar-chart-line';

    protected static string|\UnitEnum|null $navigationGroup = 'Friends';

    protected static ?string $navigationLabel = 'Steps';

    protected static ?string $modelLabel = 'step';

    protected static ?string $slug = 'bloxent-friends-steps';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextInput::make('title')->required()->maxLength(60)->placeholder('Good friend'),
            TextInput::make('friends')->label('From how many friends')->integer()->required()->minValue(1)->maxValue(100000)->unique(ignoreRecord: true)->helperText('Friends who paid a bill and did not take the money back.'),
            TextInput::make('percent')->label('Part of every bill from then on')->numeric()->minValue(0)->maxValue(100)->suffix('%')->placeholder((string) Friends::$set['percent'])->helperText('Empty: as before.')->requiredWithout('gift')->validationMessages(['required_without' => 'A step needs a part, a gift, or both.']),
            TextInput::make('gift')->label('A gift once')->numeric()->minValue(0.01)->maxValue(100000)->suffix(config('settings.default_currency'))->helperText('As credit, when the step is reached.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('friends')->modifyQueryUsing(fn ($query) => $query->withCount(['reached' => fn ($q) => $q->where('is_back', false)]))->emptyStateHeading('No steps yet')->emptyStateDescription('The more friends somebody brings, the more they get: a higher part, or a gift on the way.')
            ->columns([
                TextColumn::make('title'),
                TextColumn::make('friends')->label('From friends')->sortable(),
                TextColumn::make('percent')->label('Part')->formatStateUsing(fn (float $state): string => "$state %")->placeholder('As before'),
                TextColumn::make('gift')->label('Gift')->formatStateUsing(fn (float $state): string => number_format($state, 2).' '.config('settings.default_currency'))->placeholder('None'),
                TextColumn::make('reached_count')->label('Reached by'),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()->modalDescription('Gifts that were given stay given.')]);
    }

    public static function getPages(): array
    {
        return ['index' => StepResource\Pages\ManageSteps::route('/')];
    }
}
