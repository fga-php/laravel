<?php

declare(strict_types=1);

namespace Fga\Laravel\Tests\Unit;

use Fga\Laravel\Presentation;
use Fga\Trace\Trace;
use Fga\Trace\TraceNode;
use PHPUnit\Framework\TestCase;

final class PresentationTest extends TestCase
{
    public function testItRendersATraceAsATree(): void
    {
        $trace = new Trace(
            'document:doc-1',
            'can_read',
            'user:alice',
            true,
            new TraceNode('direct', 'direct grant', [], [], [], true),
            false,
            1,
        );

        $rendered = Presentation\render($trace);

        self::assertStringContainsString('✓ user:alice has can_read on document:doc-1', $rendered);
        self::assertStringContainsString('direct grant', $rendered);
    }

    public function testItRendersATraceAsJson(): void
    {
        $trace = new Trace('document:doc-1', 'can_read', 'user:alice', true);

        $json = Presentation\json($trace);

        self::assertStringContainsString('"object": "document:doc-1"', $json);
        self::assertStringContainsString('"relation": "can_read"', $json);
    }
}
