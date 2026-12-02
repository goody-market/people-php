<?php

declare(strict_types=1);

namespace Oki\People\Relationships;

/** Why somebody reads another person's relationships. People keeps it with the read. */
enum Purpose: string
{
    /** A benefit, a bereavement, a dependant's claim. */
    case Welfare = 'welfare';

    /** Somebody has to be reached, now. */
    case Emergency = 'emergency';

    /** A case is open. */
    case Investigation = 'investigation';

    /** Checking who on a panel already knows a candidate. */
    case Recruitment = 'recruitment';

    /** Helping the person themselves with their own record. */
    case Support = 'support';
}
