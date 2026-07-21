<?php

namespace Tests\Unit;

use App\Models\ChatSession;
use PHPUnit\Framework\TestCase;

class ChatSessionConstraintsTest extends TestCase
{
    public function test_merges_and_deduplicates(): void
    {
        $session = new ChatSession(['constraints' => ['no garlic']]);
        $session->mergeConstraints(['No Garlic', 'no yogurt']);

        $this->assertSame(['no garlic', 'no yogurt'], $session->constraints);
    }

    public function test_normalizes_case_and_whitespace(): void
    {
        $session = new ChatSession(['constraints' => []]);
        $session->mergeConstraints(['  Less Spicy  ', '']);

        $this->assertSame(['less spicy'], $session->constraints);
    }

    public function test_caps_at_maximum_keeping_newest(): void
    {
        $session = new ChatSession(['constraints' => []]);
        $session->mergeConstraints(
            collect(range(1, ChatSession::MAX_CONSTRAINTS + 5))
                ->map(fn ($i) => "constraint {$i}")
                ->all()
        );

        $this->assertCount(ChatSession::MAX_CONSTRAINTS, $session->constraints);
        $this->assertContains('constraint '.(ChatSession::MAX_CONSTRAINTS + 5), $session->constraints);
        $this->assertNotContains('constraint 1', $session->constraints);
    }
}
