<?php

declare(strict_types=1);

namespace Oki\People\Regions;

use Oki\People\Exceptions\PeopleRefused;
use Oki\People\Exceptions\PeopleUnreachable;
use Oki\People\Http\Transport;
use Oki\People\Support\Payload;

/**
 * The region tree: countries, and what is inside each.
 *
 * On no credential at all. The names of places are the same answer for every
 * caller. Nothing is kept here: a picker asks often and the tree changes
 * rarely, so cache what comes back in the application.
 */
final readonly class Regions
{
    public function __construct(
        private string $issuer,
        private Transport $http,
    ) {}

    /**
     * The options at one rung — countries without a parent, what is inside it with one.
     *
     * A parent People does not know answers empty, never the countries.
     *
     * @param  string|null  $parent  A region id.
     * @param  string|null  $search  Narrows by name; what makes a list of hundreds usable.
     * @param  string|null  $type  Only regions of this kind, by slug.
     * @param  int|null  $limit  At most this many.
     * @return list<Region>
     *
     * @throws PeopleRefused|PeopleUnreachable
     */
    public function options(?string $parent = null, ?string $search = null, ?string $type = null, ?int $limit = null): array
    {
        $query = array_filter(
            ['parent' => $parent, 'search' => $search, 'type' => $type, 'limit' => $limit],
            fn (string|int|null $field): bool => $field !== null && $field !== '',
        );

        $rows = Payload::rows($this->http->get($this->issuer.'/v1/regions'.($query === [] ? '' : '?'.http_build_query($query))));
        $regions = [];

        foreach ($rows as $row) {
            $region = Region::from($row);

            if ($region !== null) {
                $regions[] = $region;
            }
        }

        return $regions;
    }

    /**
     * What a country asks its addresses for, in order.
     *
     * Name any region in the country; People finds the country itself. Empty
     * where People knows no such region.
     *
     * @return list<Level>
     *
     * @throws PeopleRefused|PeopleUnreachable
     */
    public function levels(string $region): array
    {
        try {
            $rows = Payload::rows($this->http->get($this->issuer.'/v1/regions/'.rawurlencode($region).'/levels'));
        } catch (PeopleRefused $refused) {
            if ($refused->status === 404) {
                return [];
            }

            throw $refused;
        }

        $levels = [];

        foreach ($rows as $row) {
            $level = Level::from($row);

            if ($level !== null) {
                $levels[] = $level;
            }
        }

        return $levels;
    }
}
