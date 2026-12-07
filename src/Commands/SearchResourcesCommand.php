<?php

declare(strict_types=1);

namespace Fga\Laravel\Commands;

use Fga;
use Fga\Laravel\Facades\Fga as FgaFacade;
use Illuminate\Console\Command;
use InvalidArgumentException;
use Override;

use function is_numeric;
use function is_string;

/**
 * Search the resources a subject can access.
 */
final class SearchResourcesCommand extends Command
{
    #[Override]
    protected $signature = 'fga:search-resources
        {subject : type:id}
        {action}
        {type : resource type}
        {--limit= : page size}
        {--cursor= : cursor}';

    #[Override]
    protected $description = 'Search the resources a subject can access';

    public function handle(): int
    {
        $subjectArgument = $this->argument('subject');

        if (!is_string($subjectArgument)) {
            return self::FAILURE;
        }

        try {
            $subject = Fga\Subject\parse($subjectArgument);
        } catch (InvalidArgumentException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $action = $this->argument('action');
        $type = $this->argument('type');

        if (!is_string($action) || !is_string($type)) {
            return self::FAILURE;
        }

        $limit = $this->option('limit');
        $cursor = $this->option('cursor');

        $result = FgaFacade::searchResources(
            $subject,
            $action,
            $type,
            page: Fga\Page\request(
                cursor: is_string($cursor) && $cursor !== '' ? $cursor : null,
                limit: is_numeric($limit) ? (int) $limit : null,
            ),
        );

        foreach ($result->results as $resource) {
            $this->line($resource->id);
        }

        $next = $result->page?->nextCursor;
        if ($next !== null && $next !== '') {
            $this->line('next_cursor: ' . $next);
        }

        return self::SUCCESS;
    }
}
