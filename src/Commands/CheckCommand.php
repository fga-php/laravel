<?php

declare(strict_types=1);

namespace Fga\Laravel\Commands;

use Fga\Laravel\Facades\Fga;
use Fga\ObjectRef;
use Illuminate\Console\Command;
use InvalidArgumentException;
use Override;

use function is_string;
use function sprintf;

/**
 * Check one permission from the terminal.
 */
final class CheckCommand extends Command
{
    #[Override]
    protected $signature = 'fga:check {subject : type:id} {relation} {object : type:id}';

    #[Override]
    protected $description = 'Check an FGA permission';

    public function handle(): int
    {
        $subjectArgument = $this->argument('subject');
        $objectArgument = $this->argument('object');

        if (!is_string($subjectArgument) || !is_string($objectArgument)) {
            return self::FAILURE;
        }

        try {
            $subject = ObjectRef\parse($subjectArgument);
            $object = ObjectRef\parse($objectArgument);
        } catch (InvalidArgumentException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $relation = $this->argument('relation');
        if (!is_string($relation)) {
            return self::FAILURE;
        }

        $allowed = Fga::check($subject, $relation, $object);

        $this->line(sprintf('%s %s %s %s', $allowed ? '✓' : '✗', (string) $subject, $relation, (string) $object));

        return $allowed ? self::SUCCESS : self::FAILURE;
    }
}
