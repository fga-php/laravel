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
 * Search the subjects that can access a resource.
 */
final class SearchSubjectsCommand extends Command
{
    #[Override]
    protected $signature = 'fga:search-subjects
        {resource : type:id}
        {action}
        {subject-type : subject type}
        {--limit= : page size}
        {--cursor= : cursor}';

    #[Override]
    protected $description = 'Search the subjects that can access a resource';

    public function handle(): int
    {
        $resourceArgument = $this->argument('resource');

        if (!is_string($resourceArgument)) {
            return self::FAILURE;
        }

        try {
            $resource = Fga\Resource\parse($resourceArgument);
        } catch (InvalidArgumentException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $action = $this->argument('action');
        $subjectType = $this->argument('subject-type');

        if (!is_string($action) || !is_string($subjectType)) {
            return self::FAILURE;
        }

        $limit = $this->option('limit');
        $cursor = $this->option('cursor');

        $result = FgaFacade::searchSubjects(
            $subjectType,
            $action,
            $resource,
            page: Fga\Page\request(
                cursor: is_string($cursor) && $cursor !== '' ? $cursor : null,
                limit: is_numeric($limit) ? (int) $limit : null,
            ),
        );

        foreach ($result->results as $subject) {
            $this->line($subject->id);
        }

        $next = $result->page?->nextCursor;
        if ($next !== null && $next !== '') {
            $this->line('next_cursor: ' . $next);
        }

        return self::SUCCESS;
    }
}
