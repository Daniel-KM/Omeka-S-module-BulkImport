<?php declare(strict_types=1);

namespace BulkImportTest\Mvc\Controller\Plugin;

use CommonTest\AbstractHttpControllerTestCase;

/**
 * The text of the subtitles is extracted to the property of the mapping.
 */
class ExtractMediaMetadataSubtitlesTest extends AbstractHttpControllerTestCase
{
    protected $filepaths = [];

    public function tearDown(): void
    {
        foreach ($this->filepaths as $filepath) {
            @unlink($filepath);
        }
        parent::tearDown();
    }

    public function subtitleProvider(): array
    {
        return [
            'webvtt' => ['text/vtt', 'vtt', "WEBVTT\n\n1\n00:00:01.000 --> 00:00:02.000\n<v Jean>Bonjour <i>à</i> tous\n\n2\n00:00:03.000 --> 00:00:04.000\nSuite\n"],
            'subrip' => ['application/x-subrip', 'srt', "1\r\n00:00:01,000 --> 00:00:02,000\r\nBonjour à tous\r\n\r\n2\r\n00:00:03,000 --> 00:00:04,000\r\n<i>Suite</i>\r\n"],
        ];
    }

    /**
     * @dataProvider subtitleProvider
     */
    public function testExtractTextOfSubtitles(string $mediaType, string $extension, string $content): void
    {
        $services = $this->getApplicationServiceLocator();
        $config = $services->get('Config');
        $basePath = $config['file_store']['local']['base_path'] ?: (OMEKA_PATH . '/files');
        $storageId = 'bulkimport_test_' . bin2hex(random_bytes(8));
        $filepath = $basePath . '/original/' . $storageId . '.' . $extension;
        $this->filepaths[] = $filepath;
        file_put_contents($filepath, $content);

        $media = new \Omeka\Entity\Media();
        $media->setMediaType($mediaType);
        $media->setStorageId($storageId);
        $media->setExtension($extension);

        $result = $services->get('ControllerPluginManager')->get('extractMediaMetadata')->__invoke($media);

        $this->assertIsArray($result);
        $this->assertSame("Bonjour à tous\nSuite", $result['bibo:content'][0]['@value'] ?? null);
    }
}
