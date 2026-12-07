<?php

declare(strict_types=1);

namespace Fga\Laravel\Commands;

use Fga\Laravel\Facades\Fga;
use Fga\ObjectRef;
use Fga\Page;
use Illuminate\Console\Command;
use InvalidArgumentException;
use Override;

use function is_numeric;
use function is_string;

/**
 * List the subjects that can access an object.
 */
final class ListSubjectsCommand extends Command
{
    #[Override]
    protected $signature = 'fga:list-subjects
        {object : type:id}
        {relation}
        {subject-type : subject type}
        {--limit= : page size}
        {--after= : cursor}';

    #[Override]
    protected $description = 'List the subjects that can access an object';

    public function handle(): int
    {
        $objectArgument = $this->argument('object');

        if (!is_string($objectArgument)) {
            return self::FAILURE;
        }

        try {
            $object = ObjectRef\parse($objectArgument);
        } catch (InvalidArgumentException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $relation = $this->argument('relation');
        $subjectType = $this->argument('subject-type');

        if (!is_string($relation) || !is_string($subjectType)) {
            return self::FAILURE;
        }

        $limit = $this->option('limit');
        $after = $this->option('after');

        $result = Fga::listSubjects(
            $object,
            $relation,
            $subjectType,
            Page\of(is_numeric($limit) ? (int) $limit : null, is_string($after) && $after !== '' ? $after : null),
        );

        foreach ($result->ids as $id) {
            $this->line($id);
        }

        if ($result->nextCursor !== null) {
            $this->line('next_cursor: ' . $result->nextCursor);
        }

        return self::SUCCESS;
    }
}
