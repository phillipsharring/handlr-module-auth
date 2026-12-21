<?php

declare(strict_types=1);

namespace Tests;

use Psr\Log\AbstractLogger;
use Stringable;

/** Keeps what was logged, so a test can read the mail the log transport wrote. */
final class MemoryLogger extends AbstractLogger
{
    /** @var list<array{level: string, message: string, context: array}> */
    public array $records = [];

    public function log($level, string|Stringable $message, array $context = []): void
    {
        $this->records[] = ['level' => (string) $level, 'message' => (string) $message, 'context' => $context];
    }

    /** Everything logged, as one string, for "was this link mailed" checks. */
    public function text(): string
    {
        return implode("\n", array_map(
            static fn(array $r): string => $r['message'] . ' ' . json_encode($r['context'], JSON_UNESCAPED_SLASHES),
            $this->records,
        ));
    }
}
