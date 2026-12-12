<?php

namespace App\Filament\Artisan\Resources\ServiceResource\Pages;

use App\Filament\Artisan\Resources\ServiceResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;

class CreateService extends CreateRecord
{
    protected static string $resource = ServiceResource::class;

    protected function getCreateFormAction(): Action
    {
        return parent::getCreateFormAction()->color('gray');
    }
}
