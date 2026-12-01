<?php

namespace App\Filament\Resources\ServiceQueues\Pages;

use App\Filament\Resources\ServiceQueues\ServiceQueueResource;
use Filament\Resources\Pages\CreateRecord;

class CreateServiceQueue extends CreateRecord
{
    protected static string $resource = ServiceQueueResource::class;
}
