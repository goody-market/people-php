<?php

declare(strict_types=1);

namespace Oki\People\Relationships;

/**
 * What somebody says to a tie claimed about them.
 *
 * Whoever claimed a tie can only take it back; everybody else can only agree or
 * deny. People refuses the other way round.
 */
enum Answer: string
{
    /** The tie holds. */
    case Confirmed = 'confirmed';

    /** The tie is not so. */
    case Denied = 'denied';

    /** The claimant takes their claim back. */
    case Retracted = 'retracted';
}
