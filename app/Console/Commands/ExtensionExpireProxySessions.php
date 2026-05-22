<?php

namespace App\Console\Commands;

use App\Services\Extension\ExtensionProxyAuthService;
use Illuminate\Console\Command;

class ExtensionExpireProxySessions extends Command
{
    protected $signature = 'extension:expire-proxy-sessions';

    protected $description = 'Revoke expired Chrome extension proxy sessions';

    public function handle(ExtensionProxyAuthService $service): int
    {
        $count = $service->expireStaleSessions();
        $this->info("Expired {$count} proxy session(s).");

        return self::SUCCESS;
    }
}
