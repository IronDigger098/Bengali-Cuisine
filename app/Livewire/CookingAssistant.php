<?php

namespace App\Livewire;

use App\Models\ChatMessage;
use App\Models\ChatSession;
use App\Models\Dish;
use App\Services\AiAssistant;
use App\Services\AiAssistantException;
use App\Services\ServingScaler;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Lazy;
use Livewire\Component;

#[Lazy]
class CookingAssistant extends Component
{
    private const RATE_LIMIT = 8;        // messages...
    private const RATE_WINDOW = 60;      // ...per seconds, per user

    public Dish $dish;

    /** @var array<int, array{role: string, content: string}> */
    public array $chat = [];

    /** @var list<string> */
    public array $constraints = [];

    /** @var list<string> */
    public array $steps = [];

    public ?int $currentStep = null;

    public int $targetServings = 4;

    public string $message = '';

    public bool $thinking = false;

    public ?string $error = null;

    public function mount(Dish $dish): void
    {
        $this->dish = $dish;
        $this->steps = collect(preg_split('/\r\n|\r|\n/', (string) $dish->steps))
            ->map(fn ($l) => trim($l))
            ->filter()
            ->values()
            ->all();
        $this->targetServings = max(1, (int) ($dish->servings ?? 4));

        if ($session = $this->existingSession()) {
            $this->chat = $session->messages()
                ->latest('id')->take(30)->get()->reverse()
                ->map(fn (ChatMessage $m) => ['role' => $m->role, 'content' => $m->content])
                ->values()
                ->all();
            $this->constraints = $session->constraints ?? [];
            $this->currentStep = $session->current_step;
        }
    }

    // ---- chat -----------------------------------------------------------

    public function send(): void
    {
        $this->error = null;
        $text = trim($this->message);

        if ($text === '' || $this->thinking) {
            return;
        }

        $key = 'ai-chat:'.auth()->id();
        if (RateLimiter::tooManyAttempts($key, self::RATE_LIMIT)) {
            $this->error = 'A little too fast! Give the pot a stir and try again in a minute.';

            return;
        }
        RateLimiter::hit($key, self::RATE_WINDOW);

        $this->chat[] = ['role' => 'user', 'content' => $text];
        $this->message = '';
        $this->thinking = true;
        $this->dispatch('chat-scroll');

        // Render the user's bubble immediately, then fetch the reply.
        $this->js('$wire.ask('.json_encode($text).')');
    }

    public function ask(string $text): void
    {
        try {
            $session = ChatSession::findOrStartFor(auth()->user(), $this->dish);
            $reply = app(AiAssistant::class)->converse($session, $text);
            $this->chat[] = ['role' => 'assistant', 'content' => $reply->content];
            $this->constraints = $session->refresh()->constraints ?? [];
        } catch (AiAssistantException $e) {
            $this->error = $e->getMessage();
        } catch (\Throwable) {
            $this->error = 'The assistant is unavailable right now. Your recipe is unaffected.';
        } finally {
            $this->thinking = false;
            $this->dispatch('chat-scroll');
        }
    }

    // ---- serving calculator --------------------------------------------

    public function rescale(): void
    {
        $this->error = null;
        $target = max(1, min(50, $this->targetServings));
        $this->targetServings = $target;

        $session = ChatSession::findOrStartFor(auth()->user(), $this->dish);
        $scaled = app(ServingScaler::class)->scale($this->dish, $target);

        if ($scaled === null) {
            // Prose recipe or no servings count: let the AI do it.
            $this->message = "Please rescale the ingredients of this recipe for {$target} people.";
            $this->send();

            return;
        }

        $content = "Scaled for {$target} servings (recipe serves {$this->dish->servings}):\n"
            .collect($scaled)->map(fn ($l) => '• '.$l)->implode("\n")
            ."\n\nTaste as you go — salt and chili don't always scale in a straight line!";

        $session->messages()->create([
            'role' => 'assistant',
            'content' => $content,
            'meta' => ['source' => 'serving-calculator'],
        ]);
        $this->rememberServings($session, $target);

        $this->chat[] = ['role' => 'assistant', 'content' => $content];
        $this->dispatch('chat-scroll');
    }

    private function rememberServings(ChatSession $session, int $target): void
    {
        $session->constraints = collect($session->constraints ?? [])
            ->reject(fn ($c) => str_starts_with($c, 'cooking for '))
            ->push("cooking for {$target} people".($this->dish->servings ? " (recipe serves {$this->dish->servings})" : ''))
            ->values()
            ->all();
        $session->last_activity_at = now();
        $session->save();
        $this->constraints = $session->constraints;
    }

    // ---- cooking mode ---------------------------------------------------

    public function startCooking(): void
    {
        $this->setStep(1);
    }

    public function nextStep(): void
    {
        $this->setStep(min(count($this->steps), ($this->currentStep ?? 0) + 1));
    }

    public function prevStep(): void
    {
        $this->setStep(max(1, ($this->currentStep ?? 2) - 1));
    }

    public function stopCooking(): void
    {
        $this->setStep(null);
    }

    public function explainStep(): void
    {
        if ($this->currentStep === null) {
            return;
        }
        $this->message = "Explain step {$this->currentStep} in simple words for a beginner.";
        $this->send();
    }

    private function setStep(?int $step): void
    {
        $session = ChatSession::findOrStartFor(auth()->user(), $this->dish);
        $session->current_step = $step;
        $session->last_activity_at = now();
        $session->save();
        $this->currentStep = $step;
    }

    // ---- constraints ----------------------------------------------------

    public function removeConstraint(int $index): void
    {
        $session = $this->existingSession();
        if (! $session) {
            return;
        }
        $constraints = $session->constraints ?? [];
        unset($constraints[$index]);
        $session->constraints = array_values($constraints);
        $session->save();
        $this->constraints = $session->constraints;
    }

    // ---- housekeeping ---------------------------------------------------

    public function resetConversation(): void
    {
        $this->existingSession()?->delete();
        $this->chat = [];
        $this->constraints = [];
        $this->currentStep = null;
        $this->error = null;
    }

    public function placeholder(): string
    {
        return '<div></div>';
    }

    private function existingSession(): ?ChatSession
    {
        return ChatSession::where('user_id', auth()->id())
            ->where('dish_id', $this->dish->id)
            ->first();
    }

    public function render()
    {
        return view('livewire.cooking-assistant');
    }
}
