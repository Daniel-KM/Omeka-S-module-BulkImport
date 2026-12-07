<?php declare(strict_types=1);

namespace BulkImportTest\Processor;

use BulkImport\Mvc\Controller\Plugin\BulkIdentifiers;
use BulkImport\Processor\MediaFileProcessor;
use PHPUnit\Framework\TestCase;

/**
 * The files are attached to the item named like them, without page number or
 * language code.
 */
class MediaFileProcessorTest extends TestCase
{
    /**
     * @dataProvider candidatesProvider
     */
    public function testNameCandidates(string $name, array $expected): void
    {
        $this->assertSame($expected, $this->invoke($this->processor(), 'nameCandidates', $name));
    }

    public function candidatesProvider(): array
    {
        return [
            'plain' => ['abc', ['abc']],
            'page' => ['abc_0012', ['abc_0012', 'abc']],
            'folio' => ['abc-12v', ['abc-12v', 'abc']],
            'language' => ['abc.fr', ['abc.fr', 'abc']],
            'page and language' => ['abc_001_fra', ['abc_001_fra', 'abc_001', 'abc']],
            'word kept' => ['abc_text', ['abc_text']],
            'number alone' => ['0012', ['0012']],
        ];
    }

    /**
     * @dataProvider findProvider
     */
    public function testFindItemFromName(string $name, ?int $expected): void
    {
        $identifiers = ['ms-12' => 5, 'ms-12_003' => null, 'video' => 7];
        $bulkIdentifiers = $this->createMock(BulkIdentifiers::class);
        $bulkIdentifiers->method('findResourcesFromIdentifiers')
            ->willReturnCallback(fn ($identifier) => $identifiers[$identifier] ?? null);
        $processor = $this->processor();
        $this->setProperty($processor, 'bulkIdentifiers', $bulkIdentifiers);
        $this->setProperty($processor, 'identifierNames', ['dcterms:identifier']);
        $this->assertSame($expected, $this->invoke($processor, 'findItemFromName', $name));
    }

    public function findProvider(): array
    {
        return [
            'exact' => ['ms-12', 5],
            'paginated' => ['ms-12_003', 5],
            'language' => ['video_fr', 7],
            'full name first' => ['video', 7],
            'none' => ['unknown_001', null],
        ];
    }

    protected function processor(): MediaFileProcessor
    {
        return (new \ReflectionClass(MediaFileProcessor::class))->newInstanceWithoutConstructor();
    }

    protected function invoke(object $object, string $method, ...$args)
    {
        $method = new \ReflectionMethod($object, $method);
        $method->setAccessible(true);
        return $method->invoke($object, ...$args);
    }

    protected function setProperty(object $object, string $property, $value): void
    {
        $property = new \ReflectionProperty($object, $property);
        $property->setAccessible(true);
        $property->setValue($object, $value);
    }
}
