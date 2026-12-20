<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../src/controllers/updatetrack.php';

class BuildTrackUpdateDataTest extends TestCase
{
    public function testPayloadOnlyContainsFormFieldPredicates(): void
    {
        // A save never sends predicates without a form field, so the API (which only
        // replaces predicates it is given) leaves them untouched.
        $data = buildTrackUpdateData(['title' => 'Song']);
        $this->assertSame(getTagKeys(), array_keys($data['tags']));
        foreach (['added', 'weighting', 'lastSuccessfulPlay', 'someUnknownPredicate'] as $key) {
            $this->assertArrayNotHasKey($key, $data['tags']);
        }
    }

    public function testAssociatedWithRoundTripsThroughTheForm(): void
    {
        $uri = 'https://eolas.l42.eu/metadata/festival/1/';
        $data = buildTrackUpdateData(['associatedWith' => [['uri' => $uri, 'name' => 'Christmas']]]);
        $this->assertSame([['name' => 'Christmas', 'uri' => $uri]], $data['tags']['associatedWith']);
    }
}
