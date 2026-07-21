<?php

namespace App\Console\Commands;

use App\Models\Dish;
use App\Services\AiAssistant;
use Illuminate\Console\Command;

class IndexAllDishes extends Command
{
    protected $signature = 'ai:index-dishes';

    protected $description = 'Index (or re-index) every dish into the AI service';

    public function handle(AiAssistant $ai): int
    {
        if (! $ai->healthy()) {
            $this->error('AI service is not reachable. Is the Docker container running?');

            return self::FAILURE;
        }

        $count = 0;
        Dish::query()->chunkById(50, function ($dishes) use ($ai, &$count) {
            foreach ($dishes as $dish) {
                try {
                    $ai->indexDish($dish);
                    $count++;
                    $this->line("  indexed: {$dish->slug}");
                } catch (\Throwable $e) {
                    $this->warn("  FAILED:  {$dish->slug} ({$e->getMessage()})");
                }
            }
        });

        $this->info("Done. {$count} dishes indexed.");

        return self::SUCCESS;
    }
}
