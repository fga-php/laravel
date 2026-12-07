<?php

declare(strict_types=1);

return [
    /*
     | The default FGA driver. Driver packages register themselves with
     | `Fga::extend()` and add their defaults under `drivers`.
     */
    'default' => env('FGA_DRIVER', 'melange'),

    /*
     | Named driver configurations. Each entry selects a driver and passes
     | the rest of its values to that driver's factory.
     */
    'drivers' => [],

    /*
     | Gate abilities mapped to FGA relations. For example:
     | 'can_read' => 'can_read' makes `@can('can_read', $document)` work.
     */
    'gates' => [],

    /*
     | The subject type used for authenticated users that do not use the
     | HasFgaIdentity trait.
     */
    'subject_type' => 'user',
];
