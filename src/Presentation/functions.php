<?php

declare(strict_types=1);

namespace Fga\Laravel\Presentation;

use Fga;
use Fga\Trace\Trace;
use Fga\Trace\TraceNode;
use JsonException;
use Psl\Type;

use function count;
use function implode;
use function json_encode;
use function sprintf;

use const JSON_PRETTY_PRINT;
use const JSON_THROW_ON_ERROR;
use const JSON_UNESCAPED_SLASHES;

/**
 * Render an explain trace as an indented text tree.
 *
 * @return non-empty-string
 *
 * @api
 */
function render(Trace $trace): string
{
    $lines = [sprintf(
        '%s %s has %s on %s',
        $trace->result === true ? '✓' : '✗',
        $trace->subject ?? 'unknown subject',
        $trace->relation,
        $trace->object,
    )];

    if ($trace->root instanceof TraceNode) {
        namespace\node($trace->root, '', '', '', $lines);
    }

    return Type\non_empty_string()->assert(implode("\n", $lines));
}

/**
 * Render an explain trace as pretty JSON.
 *
 * @return non-empty-string
 *
 * @api
 */
function json(Trace $trace): string
{
    try {
        return Type\non_empty_string()->assert(json_encode(
            Fga\Trace\to_array($trace),
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
        ));
    } catch (JsonException $exception) {
        return Type\non_empty_string()->assert('{"error":"' . $exception->getMessage() . '"}');
    }
}

/**
 * @internal
 *
 * @param list<string> $lines
 */
function node(TraceNode $node, string $prefix, string $branch, string $childPrefix, array &$lines): void
{
    $marker = $node->result === false ? '✗' : '✓';
    $label = $node->type;

    if ($node->label !== null && $node->label !== '') {
        $label .= ': ' . $node->label;
    }

    $lines[] = $prefix . $branch . $marker . ' ' . $label;

    $count = count($node->children);

    foreach ($node->children as $index => $child) {
        $last = $index === ($count - 1);
        namespace\node($child, $prefix . $childPrefix, $last ? '└── ' : '├── ', $last ? '    ' : '│   ', $lines);
    }
}
