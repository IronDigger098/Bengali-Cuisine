<?php

namespace App\Services;

use App\Models\ChatMessage;
use App\Models\ChatSession;
use App\Models\Dish;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class AiAssistantException extends RuntimeException
{
}

class AiAssistant
{
    /** How many previous messages travel with each request. */
    private const HISTORY_LIMIT = 12;

    public function __construct(
        private readonly string $baseUrl,
        private readonly string $token,
        private readonly int $timeout,
    ) {
    }

    private function http(): PendingRequest
    {
        return Http::baseUrl($this->baseUrl)
            ->withHeaders(['X-Internal-Token' => $this->token])
            ->timeout($this->timeout)
            ->acceptJson();
    }

    // ---- health ---------------------------------------------------------

    public function healthy(): bool
    {
        // Cached briefly so page loads / widgets can't hammer the service.
        return \Illuminate\Support\Facades\Cache::remember('ai-service:healthy', 30, function () {
            try {
                return Http::baseUrl($this->baseUrl)->timeout(3)->get('/health')->ok();
            } catch (\Throwable) {
                return false;
            }
        });
    }

    // ---- chat -----------------------------------------------------------

    /**
     * Send a user message within a session; persists both sides of the
     * exchange only if the AI answers. Returns the assistant's message.
     *
     * @throws AiAssistantException
     */
    public function converse(ChatSession $session, string $userMessage): ChatMessage
    {
        $session->loadMissing('dish');

        $history = $session->messages()
            ->latest('id')
            ->take(self::HISTORY_LIMIT)
            ->get()
            ->reverse()
            ->map(fn (ChatMessage $m) => ['role' => $m->role, 'content' => $m->content])
            ->values()
            ->all();

        $response = $this->request('post', '/chat', [
            'message' => $userMessage,
            'session_id' => (string) $session->id,
            'dish' => $this->dishPayload($session->dish),
            'history' => $history,
            'constraints' => $session->constraints ?? [],
            'current_step' => $session->current_step,
            'total_steps' => $session->current_step !== null
                ? $this->countSteps($session->dish)
                : null,
        ]);

        return DB::transaction(function () use ($session, $userMessage, $response) {
            $session->messages()->create(['role' => 'user', 'content' => $userMessage]);

            $reply = $session->messages()->create([
                'role' => 'assistant',
                'content' => $response['reply'],
                'meta' => [
                    'language' => $response['language'] ?? null,
                    'retrieved' => $response['retrieved'] ?? null,
                    'normalized_query' => $response['normalized_query'] ?? null,
                ],
            ]);

            $session->mergeConstraints($response['new_constraints'] ?? []);
            $session->last_activity_at = now();
            $session->save();

            return $reply;
        });
    }

    // ---- indexing -------------------------------------------------------

    public function indexDish(Dish $dish): void
    {
        $this->request('post', '/index/dish', $this->dishPayload($dish));
    }

    public function removeDish(int $dishId): void
    {
        $this->request('delete', "/index/dish/{$dishId}");
    }

    // ---- internals ------------------------------------------------------

    public function dishPayload(Dish $dish): array
    {
        return [
            'id' => $dish->id,
            'name' => $dish->name,
            'slug' => $dish->slug ?? \Illuminate\Support\Str::slug($dish->name),
            'category' => $dish->category,
            'description' => $dish->description,
            'ingredients' => $dish->ingredients,
            'spices' => $dish->spices,
            'steps' => $dish->steps,
            'prep_time_minutes' => $dish->prep_time_minutes,
            'cook_time_minutes' => $dish->cook_time_minutes,
            'servings' => $dish->servings,
            'difficulty' => $dish->difficulty,
            'video_url' => $dish->video_url,
        ];
    }

    public function countSteps(Dish $dish): int
    {
        return collect(preg_split('/\r\n|\r|\n/', (string) $dish->steps))
            ->filter(fn ($line) => trim($line) !== '')
            ->count();
    }

    private function request(string $method, string $uri, array $payload = []): array
    {
        $started = microtime(true);

        try {
            $response = $this->http()->{$method}($uri, $payload);
        } catch (\Throwable $e) {
            Log::warning('AI service unreachable', ['uri' => $uri, 'error' => $e->getMessage()]);
            throw new AiAssistantException('The assistant is unavailable right now.', previous: $e);
        } finally {
            Log::info('ai-service call', [
                'uri' => $uri,
                'ms' => (int) ((microtime(true) - $started) * 1000),
            ]);
        }

        if ($response->failed()) {
            $detail = $response->json('detail');
            // FastAPI validation errors (422) return detail as an array.
            $message = match (true) {
                is_string($detail) => $detail,
                is_array($detail) => 'AI service rejected the request: '.json_encode($detail),
                default => 'The assistant is unavailable right now.',
            };
            Log::warning('AI service error', [
                'uri' => $uri,
                'status' => $response->status(),
                'detail' => $detail,
            ]);
            throw new AiAssistantException($message);
        }

        return $response->json() ?? [];
    }
}
