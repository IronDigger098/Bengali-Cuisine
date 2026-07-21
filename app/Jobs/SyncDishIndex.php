<?php

namespace App\Jobs;

use App\Models\Dish;
use App\Services\AiAssistant;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Keeps the AI vector index in sync with a dish.
 *
 * Dispatched via dispatchAfterResponse() from DishObserver, so it runs
 * after the HTTP response is sent — recipe saves never wait on the AI
 * service, and no queue worker is required.
 */
class SyncDishIndex implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public function __construct(
        public int $dishId,
        public bool $delete = false,
    ) {
    }

    public function handle(AiAssistant $ai): void
    {
        try {
            if ($this->delete) {
                $ai->removeDish($this->dishId);

                return;
            }

            $dish = Dish::find($this->dishId);

            // Deleted between dispatch and execution: remove from index.
            if ($dish === null) {
                $ai->removeDish($this->dishId);

                return;
            }

            $ai->indexDish($dish);
        } catch (\Throwable $e) {
            // Indexing must never break the site; log and move on. The
            // ai:index-dishes command can always re-sync everything.
            Log::warning('Dish index sync failed', [
                'dish_id' => $this->dishId,
                'delete' => $this->delete,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
