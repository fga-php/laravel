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
     | Intercept Laravel gate checks that no policy or explicit gate handles
     | and delegate them to FGA. The ability name is used as the FGA action.
     */
    'gate_interception' => true,

    /*
     | The subject type used for authenticated users that do not use the
     | HasFgaIdentity trait, and for guests (evaluated as `type:*`).
     */
    'subject_type' => 'user',
];
