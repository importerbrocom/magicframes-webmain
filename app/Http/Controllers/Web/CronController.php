<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Scheduled jobs for hosts without a usable crontab (the mPanel website container).
 * A free external pinger (e.g. cron-job.org) opens /cron/run?key=CRON_KEY every few
 * minutes; each job runs in-process when its interval has passed (cache lock).
 * Same jobs as routes/console.php. Without CRON_KEY the address answers 404.
 */
class CronController extends Controller
{
    /** command => minimum seconds between runs */
    private function jobs(): array
    {
        $jobs = [
            'crm:push' => 600,
            'instagram:sync' => 3600,
            'reviews:sync' => 86400,
        ];
        if (config('backup.enabled')) {
            $jobs['site:backup'] = 86400;
        }

        return $jobs;
    }

    public function run(Request $request): Response
    {
        $key = (string) config('app.cron_key');
        abort_if($key === '' || ! hash_equals($key, (string) $request->query('key', '')), 404);

        @set_time_limit(300);
        $ran = [];
        foreach ($this->jobs() as $command => $every) {
            if (! Cache::add('cron:last:'.$command, now()->timestamp, $every - 30)) {
                continue;   // not due yet
            }
            try {
                Artisan::call($command);
                $ran[] = $command;
            } catch (Throwable $e) {
                Log::error("cron $command failed: ".$e->getMessage());
                $ran[] = "$command (failed)";
            }
        }

        return response('OK'.($ran ? ': '.implode(', ', $ran) : ': nothing due'), 200, [
            'Content-Type' => 'text/plain', 'Cache-Control' => 'no-store, private', 'X-Robots-Tag' => 'noindex',
        ]);
    }
}
