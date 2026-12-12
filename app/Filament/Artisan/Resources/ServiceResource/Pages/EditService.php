<?php

namespace App\Filament\Artisan\Resources\ServiceResource\Pages;

use App\Filament\Artisan\Resources\ServiceResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditService extends EditRecord
{
    protected static string $resource = ServiceResource::class;

    protected function getSaveFormAction(): Action
    {
        return parent::getSaveFormAction()->color('gray');
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
