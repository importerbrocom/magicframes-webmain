<?php

namespace App\Console\Commands;

use App\Services\GoogleReviews;
use Illuminate\Console\Command;

class ReviewsSync extends Command
{
    protected $signature = 'reviews:sync';

    protected $description = 'Fetch the latest Google reviews for the testimonials slider';

    public function handle(GoogleReviews $reviews): int
    {
        if (! $reviews->connected()) {
            $this->line('No Google API key saved - nothing to do.');

            return self::SUCCESS;
        }
        $r = $reviews->sync();
        $r['ok'] ? $this->info($r['message']) : $this->error($r['message']);

        return $r['ok'] ? self::SUCCESS : self::FAILURE;
    }
}
