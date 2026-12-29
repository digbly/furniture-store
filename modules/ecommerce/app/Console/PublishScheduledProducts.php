<?php

namespace Modules\Ecommerce\Console;

use Illuminate\Console\Command;
use Modules\Ecommerce\Services\CatalogPublicationService;

class PublishScheduledProducts extends Command
{
    protected $signature = 'ecommerce:publish-scheduled-products';

    protected $description = 'Publish draft products whose scheduled publish time has arrived';

    public function handle(CatalogPublicationService $publication): int
    {
        $published = $publication->publishDue();

        $this->info("Published {$published} product(s).");

        return self::SUCCESS;
    }
}
