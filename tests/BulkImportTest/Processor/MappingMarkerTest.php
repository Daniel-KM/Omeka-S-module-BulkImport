<?php declare(strict_types=1);

namespace BulkImportTest\Processor;

use BulkImport\Processor\ResourceProcessor;
use PHPUnit\Framework\TestCase;

/**
 * The markers of the module Mapping are parsed without error, even invalid.
 */
class MappingMarkerTest extends TestCase
{
    /**
     * @dataProvider markerProvider
     */
    public function testParseMappingMarker($value, array $expected): void
    {
        $processor = (new \ReflectionClass(ResourceProcessor::class))->newInstanceWithoutConstructor();
        $method = new \ReflectionMethod(ResourceProcessor::class, 'parseMappingMarker');
        $method->setAccessible(true);
        $this->assertSame($expected, $method->invoke($processor, $value));
    }

    public function markerProvider(): array
    {
        return [
            'slash' => ['48.85/2.35', ['48.85', '2.35']],
            'slash with spaces' => [' 48.85 / -2.35 ', ['48.85', '-2.35']],
            'comma' => ['48.85, 2.35', ['48.85', '2.35']],
            'missing longitude' => ['48.85', [null, null]],
            'empty longitude' => ['48.85/', [null, null]],
            'not numeric' => ['Paris/2.35', [null, null]],
            'three parts' => ['48.85/2.35/10', [null, null]],
            'empty' => ['', [null, null]],
            'not a string' => [['48.85', '2.35'], [null, null]],
        ];
    }
}
