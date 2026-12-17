<?php

namespace App\Filament\Resources\ShareLinks\Pages;

use App\Filament\Resources\ShareLinks\ShareLinkResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageShareLinks extends ManageRecords
{
    protected static string $resource = ShareLinkResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
