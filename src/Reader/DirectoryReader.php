<?php declare(strict_types=1);

namespace BulkImport\Reader;

use ArrayIterator;
use BulkImport\Form\Reader\DirectoryReaderParamsForm;
use Common\Stdlib\PsrMessage;

/**
 * List the files of a directory of the sideload directory, filtered by media
 * types or extensions, to attach each of them to the item named like it.
 *
 * Each entry is already a media: "o:item" is the base name of the file, used as
 * identifier, and "ingest_filename" is its path.
 */
class DirectoryReader extends AbstractReader
{
    protected $label = 'Directory'; // @translate
    protected $configFormClass = null;
    protected $paramsFormClass = DirectoryReaderParamsForm::class;

    protected $paramsKeys = [
        'directory',
        'media_types',
        'recursive',
    ];

    public function isValid(): bool
    {
        $this->lastErrorMessage = null;
        if (!$this->getServiceLocator()->get('Omeka\Media\Ingester\Manager')->has('sideload')) {
            $this->lastErrorMessage = new PsrMessage(
                'The module File Sideload is required to import the files of a directory.' // @translate
            );
            return false;
        }
        $directory = trim((string) $this->getParam('directory'));
        if ($directory === '') {
            $this->lastErrorMessage = new PsrMessage('The directory is not set.'); // @translate
            return false;
        }
        if ($this->bulkFile->listFilesOfDirectory($directory) === null) {
            $this->lastErrorMessage = new PsrMessage(
                'The directory "{directory}" is not readable or not inside the directory of the module File Sideload.', // @translate
                ['directory' => $directory]
            );
            return false;
        }
        return true;
    }

    public function getAvailableFields(): array
    {
        return ['o:item', 'o:ingester', 'ingest_filename'];
    }

    protected function initializeReader(): self
    {
        $directory = trim((string) $this->getParam('directory'));
        $files = $this->bulkFile->listFilesOfDirectory($directory, (bool) $this->getParam('recursive')) ?? [];

        // A media type ("text/vtt") or an extension ("vtt").
        $filters = array_filter(array_map('strtolower', array_map('trim', (array) $this->getParam('media_types'))), 'strlen');
        $sideloadPath = $this->bulkFile->getSideloadPath();
        $specifyMediaType = $this->getServiceLocator()->get('ControllerPluginManager')->get('specifyMediaType');

        $entries = [];
        foreach ($files as $file) {
            if ($filters) {
                $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
                $mediaType = in_array($extension, $filters, true)
                    ? null
                    : strtolower((string) $specifyMediaType($sideloadPath . DIRECTORY_SEPARATOR . $file));
                if ($mediaType !== null && !in_array($mediaType, $filters, true)) {
                    continue;
                }
            }
            $entries[] = [pathinfo($file, PATHINFO_FILENAME), 'sideload', $file];
        }

        $this->availableFields = $this->getAvailableFields();
        $this->iterator = new ArrayIterator($entries);
        return $this;
    }
}
