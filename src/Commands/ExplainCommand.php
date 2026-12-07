<?php

declare(strict_types=1);

namespace Fga\Laravel\Commands;

use Fga;
use Fga\Laravel\Facades\Fga as FgaFacade;
use Fga\Laravel\Presentation;
use Illuminate\Console\Command;
use InvalidArgumentException;
use Override;

use function is_numeric;
use function is_string;

/**
 * Explain a permission decision.
 */
final class ExplainCommand extends Command
{
    #[Override]
    protected $signature = 'fga:explain
        {subject : type:id}
        {action}
        {resource : type:id}
        {--max-nodes= : cap the trace nodes}
        {--json : print the raw wire-format trace}';

    #[Override]
    protected $description = 'Explain an FGA permission decision';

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

        $maxNodes = $this->option('max-nodes');
        $trace = FgaFacade::explain($subject, $action, $resource, is_numeric($maxNodes) ? (int) $maxNodes : null);

        $this->line($this->option('json') ? Presentation\json($trace) : Presentation\render($trace));

        return self::SUCCESS;
    }
}
