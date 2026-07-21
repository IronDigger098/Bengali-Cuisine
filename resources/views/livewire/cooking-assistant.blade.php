<div x-data="{ open: false }" class="fixed bottom-5 right-5 z-50">
    <style>[x-cloak]{display:none!important}</style>
    {{-- Floating toggle button --}}
    <button type="button" x-show="!open" @click="open = true; $dispatch('chat-scroll')"
        class="flex items-center gap-2 rounded-full bg-brand-600 px-5 py-3 text-sm font-semibold text-white shadow-lg transition hover:bg-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2"
        aria-label="Open cooking assistant">
        <span aria-hidden="true" class="text-lg">&#128105;&#8205;&#127859;</span>
        Cooking Assistant
    </button>

    {{-- Chat panel --}}
    <div x-show="open" x-cloak x-transition.origin.bottom.right
        class="flex h-[70vh] w-[min(24rem,calc(100vw-2.5rem))] flex-col overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-2xl dark:border-gray-700 dark:bg-gray-800">

        {{-- Header --}}
        <div class="flex items-center justify-between border-b border-gray-200 bg-brand-600 px-4 py-3 dark:border-gray-700">
            <div class="min-w-0">
                <p class="text-sm font-bold text-white">&#128105;&#8205;&#127859; Cooking Assistant</p>
                <p class="truncate text-xs text-brand-100">{{ $dish->name }}</p>
            </div>
            <div class="flex items-center gap-1">
                <button type="button" wire:click="resetConversation"
                    wire:confirm="Start a fresh conversation? Your chat history for this recipe will be cleared."
                    class="rounded-lg p-1.5 text-brand-100 transition hover:bg-brand-700 hover:text-white"
                    title="Reset conversation" aria-label="Reset conversation">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" />
                    </svg>
                </button>
                <button type="button" @click="open = false"
                    class="rounded-lg p-1.5 text-brand-100 transition hover:bg-brand-700 hover:text-white"
                    aria-label="Close chat">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>

        {{-- Cooking mode --}}
        @if ($currentStep !== null && count($steps))
            <div class="border-b border-gray-200 bg-brand-50 px-4 py-3 dark:border-gray-700 dark:bg-brand-900/20">
                <div class="mb-1.5 flex items-center justify-between">
                    <p class="text-xs font-bold uppercase tracking-wide text-brand-700 dark:text-brand-300">
                        Step {{ $currentStep }} of {{ count($steps) }}
                    </p>
                    <button type="button" wire:click="stopCooking"
                        class="text-xs text-gray-500 hover:text-gray-700 hover:underline dark:text-gray-400 dark:hover:text-gray-200">
                        Exit
                    </button>
                </div>
                <p class="text-sm text-gray-800 dark:text-gray-100">{{ $steps[$currentStep - 1] ?? '' }}</p>
                <div class="mt-2.5 flex items-center gap-2">
                    <button type="button" wire:click="prevStep" @disabled($currentStep <= 1)
                        class="btn-secondary !px-2.5 !py-1 text-xs disabled:cursor-not-allowed disabled:opacity-40">&larr; Back</button>
                    <button type="button" wire:click="nextStep" @disabled($currentStep >= count($steps))
                        class="btn-primary !px-2.5 !py-1 text-xs disabled:cursor-not-allowed disabled:opacity-40">Next &rarr;</button>
                    <button type="button" wire:click="explainStep" @disabled($thinking)
                        class="ml-auto rounded-full border border-brand-300 px-2.5 py-1 text-xs text-brand-700 transition hover:bg-brand-100 dark:border-brand-700 dark:text-brand-300 dark:hover:bg-brand-900/40">
                        Explain simply
                    </button>
                </div>
            </div>
        @elseif (count($steps))
            <button type="button" wire:click="startCooking"
                class="border-b border-gray-200 bg-brand-50 px-4 py-2 text-left text-xs font-semibold text-brand-700 transition hover:bg-brand-100 dark:border-gray-700 dark:bg-brand-900/20 dark:text-brand-300 dark:hover:bg-brand-900/40">
                &#9654; Cook step-by-step with me
            </button>
        @endif

        {{-- Constraint chips: what the assistant remembers about this session --}}
        @if (count($constraints))
            <div class="flex flex-wrap gap-1.5 border-b border-gray-200 px-4 py-2 dark:border-gray-700">
                @foreach ($constraints as $i => $constraint)
                    <span class="flex items-center gap-1 rounded-full bg-amber-100 py-0.5 pl-2.5 pr-1 text-xs text-amber-800 dark:bg-amber-900/40 dark:text-amber-200">
                        {{ $constraint }}
                        <button type="button" wire:click="removeConstraint({{ $i }})"
                            class="rounded-full px-1 font-bold hover:bg-amber-200 dark:hover:bg-amber-800"
                            title="Forget this" aria-label="Forget: {{ $constraint }}">&times;</button>
                    </span>
                @endforeach
            </div>
        @endif

        {{-- Messages --}}
        <div id="ai-chat-scroll" class="flex-1 space-y-3 overflow-y-auto p-4">
            @if (empty($chat))
                <div class="rounded-xl bg-gray-100 p-3 text-sm text-gray-700 dark:bg-gray-700 dark:text-gray-200">
                    I'm here while you cook <strong>{{ $dish->name }}</strong> &mdash; ask me anything!
                    Bangla, English, or Banglish, all fine. &#128522;
                </div>
                <div class="flex flex-wrap gap-2">
                    @foreach (['What can I substitute?', 'Eta koto jhal hobe?', 'Explain the first step simply'] as $suggestion)
                        <button type="button" wire:click="$set('message', '{{ $suggestion }}')"
                            class="rounded-full border border-brand-300 px-3 py-1 text-xs text-brand-700 transition hover:bg-brand-50 dark:border-brand-700 dark:text-brand-300 dark:hover:bg-brand-900/30">
                            {{ $suggestion }}
                        </button>
                    @endforeach
                </div>
            @endif

            @foreach ($chat as $entry)
                @if ($entry['role'] === 'user')
                    <div class="flex justify-end">
                        <div class="max-w-[85%] whitespace-pre-line rounded-2xl rounded-br-sm bg-brand-600 px-3.5 py-2 text-sm text-white">
                            {{ $entry['content'] }}
                        </div>
                    </div>
                @else
                    <div class="flex justify-start">
                        <div class="max-w-[85%] whitespace-pre-line rounded-2xl rounded-bl-sm bg-gray-100 px-3.5 py-2 text-sm text-gray-800 dark:bg-gray-700 dark:text-gray-100">
                            {{ $entry['content'] }}
                        </div>
                    </div>
                @endif
            @endforeach

            @if ($thinking)
                <div class="flex justify-start" wire:key="typing">
                    <div class="flex items-center gap-1 rounded-2xl rounded-bl-sm bg-gray-100 px-4 py-3 dark:bg-gray-700">
                        <span class="h-1.5 w-1.5 animate-bounce rounded-full bg-gray-400 [animation-delay:-0.3s]"></span>
                        <span class="h-1.5 w-1.5 animate-bounce rounded-full bg-gray-400 [animation-delay:-0.15s]"></span>
                        <span class="h-1.5 w-1.5 animate-bounce rounded-full bg-gray-400"></span>
                    </div>
                </div>
            @endif

            @if ($error)
                <div class="rounded-xl border border-red-200 bg-red-50 p-3 text-xs text-red-700 dark:border-red-800 dark:bg-red-900/30 dark:text-red-300">
                    {{ $error }}
                </div>
            @endif
        </div>

        {{-- Serving calculator --}}
        <div class="flex items-center gap-2 border-t border-gray-200 px-3 py-2 dark:border-gray-700">
            <span class="text-xs text-gray-500 dark:text-gray-400">Cooking for</span>
            <button type="button" wire:click="$set('targetServings', {{ max(1, $targetServings - 1) }})"
                class="h-6 w-6 rounded-full bg-gray-100 text-sm font-bold text-gray-600 transition hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-300 dark:hover:bg-gray-600"
                aria-label="Fewer servings">&minus;</button>
            <span class="w-6 text-center text-sm font-semibold">{{ $targetServings }}</span>
            <button type="button" wire:click="$set('targetServings', {{ min(50, $targetServings + 1) }})"
                class="h-6 w-6 rounded-full bg-gray-100 text-sm font-bold text-gray-600 transition hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-300 dark:hover:bg-gray-600"
                aria-label="More servings">+</button>
            <span class="text-xs text-gray-500 dark:text-gray-400">people</span>
            <button type="button" wire:click="rescale" @disabled($thinking)
                class="ml-auto rounded-full border border-brand-300 px-3 py-1 text-xs font-semibold text-brand-700 transition hover:bg-brand-50 disabled:opacity-50 dark:border-brand-700 dark:text-brand-300 dark:hover:bg-brand-900/30">
                Scale recipe
            </button>
        </div>

        {{-- Input --}}
        <form wire:submit="send" class="flex items-center gap-2 border-t border-gray-200 p-3 dark:border-gray-700">
            <input type="text" wire:model="message" @disabled($thinking)
                placeholder="Ask about this recipe..." autocomplete="off" maxlength="1000"
                class="form-input-base flex-1 !py-2 text-sm" />
            <button type="submit" @disabled($thinking)
                class="btn-primary !px-3 !py-2 disabled:cursor-not-allowed disabled:opacity-50"
                aria-label="Send message">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5" />
                </svg>
            </button>
        </form>
    </div>

    @script
    <script>
        $wire.on('chat-scroll', () => {
            requestAnimationFrame(() => {
                const el = document.getElementById('ai-chat-scroll');
                if (el) el.scrollTop = el.scrollHeight;
            });
        });
    </script>
    @endscript
</div>
