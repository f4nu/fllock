<?php

namespace F4nu\Fllock\Tests\Fixtures\Filament\Resources\Pages;

use F4nu\Fllock\Filament\Concerns\EagerLoadsRecordLocks;
use F4nu\Fllock\Filament\Concerns\LocksRecordsEditedInModals;
use F4nu\Fllock\Tests\Fixtures\Filament\Resources\UuidPostResource;
use Filament\Resources\Pages\ManageRecords;

class ManageUuidPosts extends ManageRecords {
    use EagerLoadsRecordLocks;
    use LocksRecordsEditedInModals;

    protected static string $resource = UuidPostResource::class;
}
