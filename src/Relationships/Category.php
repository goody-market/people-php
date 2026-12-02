<?php

declare(strict_types=1);

namespace Oki\People\Relationships;

/** What kind of tie a relationship type is; a read walks by it. */
enum Category: string
{
    /** Related by blood or by marriage. */
    case Family = 'family';

    /** Living under one roof without being family. */
    case Household = 'household';

    /** A tie a court or a document made: a guardian, an executor. */
    case Legal = 'legal';

    /** Known through work or trade. */
    case Professional = 'professional';
}
