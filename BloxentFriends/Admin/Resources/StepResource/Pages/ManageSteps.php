<?php

namespace Paymenter\Extensions\Others\BloxentFriends\Admin\Resources\StepResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Paymenter\Extensions\Others\BloxentFriends\Admin\Resources\StepResource;

class ManageSteps extends ManageRecords
{
    protected static string $resource = StepResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('New step')];
    }
}
