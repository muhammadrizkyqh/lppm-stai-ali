<?php

namespace App\Filament\Resources\CommunityServiceResource\Pages;

use App\Filament\Resources\CommunityServiceResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListCommunityServices extends ListRecords
{
    protected static string $resource = CommunityServiceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
