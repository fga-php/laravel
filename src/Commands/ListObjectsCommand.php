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
 * List the objects a subject can access.
 */
final class ListObjectsCommand extends Command
{
    #[Override]
    protected $signature = 'fga:list-objects
        {subject : type:id}
        {relation}
        {type : object type}
        {--limit= : page size}
        {--after= : cursor}';

    #[Override]
    protected $description = 'List the objects a subject can access';

    public function handle(): int
    {
        $subjectArgument = $this->argument('subject');

        if (!is_string($subjectArgument)) {
            return self::FAILURE;
        }

        try {
            $subject = ObjectRef\parse($subjectArgument);
        } catch (InvalidArgumentException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $relation = $this->argument('relation');
        $type = $this->argument('type');

        if (!is_string($relation) || !is_string($type)) {
            return self::FAILURE;
        }

        $limit = $this->option('limit');
        $after = $this->option('after');

        $result = Fga::listObjects(
            $subject,
            $relation,
            $type,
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
