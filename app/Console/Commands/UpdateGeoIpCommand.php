<?php

namespace App\Console\Commands;

use App\Models\Visitor;
use App\Services\GeoIpService;
use Illuminate\Console\Command;
use Throwable;

class UpdateGeoIpCommand extends Command
{
    protected $signature = 'geoip:update';

    protected $description = 'Download the free DB-IP databases that turn visitor IPs into a location and internet provider';

    public function handle(GeoIpService $geo): int
    {
        foreach (['asn', 'city'] as $database) {
            $this->line("Downloading the {$database} database...");

            try {
                $this->info('Installed '.$geo->download($database).'.');
            } catch (Throwable $e) {
                report($e);
                $this->error("The {$database} database was not updated: ".$e->getMessage());

                return self::FAILURE;
            }
        }

        $located = 0;

        // Visitors logged before the database was installed
        Visitor::whereNull('country_code')->whereNotNull('ip')->chunkById(500, function ($visitors) use ($geo, &$located) {
            foreach ($visitors as $visitor) {
                $location = $geo->lookup($visitor->ip);

                if ($location['country_code']) {
                    $visitor->update($location);
                    $located++;
                }
            }
        });

        $this->info("Added a location to {$located} earlier visitors.");

        return self::SUCCESS;
    }
}
