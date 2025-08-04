<?php

namespace App\Filament\Resources\MandatoryResearchTrackingResource\Pages;

use App\Filament\Resources\MandatoryResearchTrackingResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListMandatoryResearchTrackings extends ListRecords
{
    protected static string $resource = MandatoryResearchTrackingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
