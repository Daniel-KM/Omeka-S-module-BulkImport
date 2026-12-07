<?php declare(strict_types=1);

namespace BulkImportTest\Mvc\Controller\Plugin;

use BulkImport\Mvc\Controller\Plugin\BulkFile;
use CommonTest\AbstractHttpControllerTestCase;
use Omeka\Stdlib\ErrorStore;

/**
 * Check of files in the sideload directory.
 *
 * @see https://gitlab.com/Daniel-KM/Omeka-S-module-BulkImport/-/work_items/19
 */
class BulkFileSideloadTest extends AbstractHttpControllerTestCase
{
    protected $tempDir;

    public function setUp(): void
    {
        parent::setUp();
        $this->tempDir = sys_get_temp_dir() . '/bulkimport_sideload_' . bin2hex(random_bytes(4));
        mkdir($this->tempDir . '/real/sub', 0775, true);
        file_put_contents($this->tempDir . '/real/sub/file.txt', 'text');
        mkdir($this->tempDir . '/real_other', 0775, true);
        file_put_contents($this->tempDir . '/real_other/file.txt', 'text');
        symlink($this->tempDir . '/real', $this->tempDir . '/link');
    }

    public function tearDown(): void
    {
        @unlink($this->tempDir . '/link');
        @unlink($this->tempDir . '/real/sub/file.txt');
        @unlink($this->tempDir . '/real_other/file.txt');
        @rmdir($this->tempDir . '/real/sub');
        @rmdir($this->tempDir . '/real');
        @rmdir($this->tempDir . '/real_other');
        @rmdir($this->tempDir);
        parent::tearDown();
    }

    protected function bulkFile(string $sideloadPath): BulkFile
    {
        $services = $this->getApplicationServiceLocator();
        $plugins = $services->get('ControllerPluginManager');
        return new BulkFile(
            $plugins->get('bulk'),
            $plugins->get('bulkFileUploaded'),
            $services->get('Omeka\Logger'),
            $services->get('Omeka\File\TempFileFactory'),
            $services->get('Omeka\File\Store'),
            OMEKA_PATH . '/files',
            sys_get_temp_dir(),
            true,
            true,
            [],
            [],
            [],
            [],
            false,
            $sideloadPath,
            false
        );
    }

    public function testSideloadDirectoryBehindSymlink(): void
    {
        $bulkFile = $this->bulkFile($this->tempDir . '/link');
        $errorStore = new ErrorStore();
        $this->assertTrue($bulkFile->checkFile('sub/file.txt', $errorStore), json_encode($errorStore->getErrors()));
        $this->assertTrue($bulkFile->checkFile($this->tempDir . '/link/sub/file.txt'));
        // A path starting with a slash may be relative to the directory.
        $this->assertTrue($bulkFile->checkFile('/sub/file.txt'));
    }

    public function testFileOutsideSideloadDirectory(): void
    {
        $bulkFile = $this->bulkFile($this->tempDir . '/real');
        // A sibling directory sharing the same prefix is not inside.
        $this->assertFalse($bulkFile->checkFile('../real_other/file.txt'));
        $this->assertFalse($bulkFile->checkFile($this->tempDir . '/real_other/file.txt'));
    }

    public function testListFilesOfDirectory(): void
    {
        file_put_contents($this->tempDir . '/real/root.vtt', 'WEBVTT');
        $bulkFile = $this->bulkFile($this->tempDir . '/link');
        $files = $bulkFile->listFilesOfDirectory('/');
        @unlink($this->tempDir . '/real/root.vtt');
        $this->assertSame(['root.vtt'], $files);
        $this->assertSame(['sub/file.txt'], $bulkFile->listFilesOfDirectory('sub'));
        $this->assertNull($bulkFile->listFilesOfDirectory('../real_other'));
    }

    public function testListDirectories(): void
    {
        mkdir($this->tempDir . '/real/sub/deep');
        mkdir($this->tempDir . '/real/Other');
        try {
            $bulkFile = $this->bulkFile($this->tempDir . '/link');
            $this->assertSame(['Other', 'sub', 'sub/deep'], $bulkFile->listDirectories());
            $this->assertCount(2, $bulkFile->listDirectories(2));
        } finally {
            @rmdir($this->tempDir . '/real/sub/deep');
            @rmdir($this->tempDir . '/real/Other');
        }
    }

    public function testDirectoryReaderParamsFormListsDirectories(): void
    {
        $services = $this->getApplicationServiceLocator();
        $plugins = $services->get('ControllerPluginManager');
        $plugins->setAllowOverride(true);
        $plugins->setService('bulkFile', $this->bulkFile($this->tempDir . '/real'));
        $plugins->setAllowOverride(false);
        $form = $services->get('FormElementManager')->get(\BulkImport\Form\Reader\DirectoryReaderParamsForm::class);
        $element = $form->get('directory');
        $this->assertInstanceOf(\Laminas\Form\Element\Select::class, $element);
        $this->assertSame(['/' => '/', 'sub' => 'sub'], $element->getValueOptions());
    }

    public function testDirectoryReader(): void
    {
        mkdir($this->tempDir . '/real/videos');
        $files = ['ms-1_fr.vtt' => 'WEBVTT', 'ms-1.srt' => "1\n00:00:01,000 --> 00:00:02,000\nText\n", 'ms-1.mp4' => 'x'];
        foreach ($files as $file => $content) {
            file_put_contents($this->tempDir . '/real/videos/' . $file, $content);
        }
        try {
            $reader = new \BulkImport\Reader\DirectoryReader($this->getApplicationServiceLocator());
            $property = new \ReflectionProperty($reader, 'bulkFile');
            $property->setAccessible(true);
            $property->setValue($reader, $this->bulkFile($this->tempDir . '/real'));
            $reader->setParams(['directory' => 'videos', 'media_types' => ['text/vtt', 'srt']]);
            if (!$this->getApplicationServiceLocator()->get('Omeka\Media\Ingester\Manager')->has('sideload')) {
                $this->assertFalse($reader->isValid());
                $this->assertStringContainsString('File Sideload', (string) $reader->getLastErrorMessage());
                return;
            }
            $this->assertTrue($reader->isValid());
            $entries = array_map(fn ($entry) => $entry->getArrayCopy(), iterator_to_array($reader, false));
            usort($entries, fn ($a, $b) => strcmp($a['ingest_filename'][0], $b['ingest_filename'][0]));
            $this->assertSame([
                ['o:item' => ['ms-1'], 'o:ingester' => ['sideload'], 'ingest_filename' => ['videos/ms-1.srt']],
                ['o:item' => ['ms-1_fr'], 'o:ingester' => ['sideload'], 'ingest_filename' => ['videos/ms-1_fr.vtt']],
            ], $entries);

            $reader->setParams(['directory' => '../real_other']);
            $this->assertFalse($reader->isValid());
        } finally {
            foreach (array_keys($files) as $file) {
                @unlink($this->tempDir . '/real/videos/' . $file);
            }
            @rmdir($this->tempDir . '/real/videos');
        }
    }
}
