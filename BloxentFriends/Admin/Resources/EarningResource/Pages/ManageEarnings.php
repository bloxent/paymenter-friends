<?php

namespace Paymenter\Extensions\Others\BloxentFriends\Admin\Resources\EarningResource\Pages;

use Filament\Resources\Pages\ManageRecords;
use Paymenter\Extensions\Others\BloxentFriends\Admin\Resources\EarningResource;

class ManageEarnings extends ManageRecords
{
    protected static string $resource = EarningResource::class;

    public function getSubheading(): ?string
    {
        return EarningResource::sum();
    }
}
