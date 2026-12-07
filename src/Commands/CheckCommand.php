<?php

declare(strict_types=1);

namespace Fga\Laravel\Commands;

use Fga;
use Fga\Laravel\Facades\Fga as FgaFacade;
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
    protected $signature = 'fga:check {subject : type:id} {action} {resource : type:id}';

    #[Override]
    protected $description = 'Check an FGA permission';

    public function handle(): int
    {
        $subjectArgument = $this->argument('subject');
        $resourceArgument = $this->argument('resource');

        if (!is_string($subjectArgument) || !is_string($resourceArgument)) {
            return self::FAILURE;
        }

        try {
            $subject = Fga\Subject\parse($subjectArgument);
            $resource = Fga\Resource\parse($resourceArgument);
        } catch (InvalidArgumentException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $action = $this->argument('action');
        if (!is_string($action)) {
            return self::FAILURE;
        }

        $allowed = FgaFacade::allows($subject, $action, $resource);

        $this->line(sprintf('%s %s %s %s', $allowed ? '✓' : '✗', (string) $subject, $action, (string) $resource));

        return $allowed ? self::SUCCESS : self::FAILURE;
    }
}
