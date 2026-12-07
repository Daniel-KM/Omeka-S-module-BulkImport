<?php declare(strict_types=1);

namespace BulkImport\Processor;

use ArrayObject;
use BulkImport\Stdlib\MessageStore;

/**
 * Attach files to the items named like them, for example "abc_0012.xml" or
 * "abc_fr.vtt" to the item with the identifier "abc".
 *
 * The full base name is tried first, then without its last segments when they
 * are a page number or a language code.
 */
class MediaFileProcessor extends MediaProcessor
{
    protected $resourceLabel = 'Media files of items'; // @translate

    /**
     * Files already attached to their item, by path.
     *
     * @var bool[]
     */
    protected $skippedFiles = [];

    protected function fillResourceSpecific(ArrayObject $resource, array $data, ?string $mainResourceName = null): self
    {
        $name = $data['o:item'] ?? null;
        $name = is_array($name) ? reset($name) : $name;
        if (is_string($name) && $name !== '') {
            $countErrors = $this->countErrors($resource['messageStore']);
            $itemId = $this->findItemFromName($name, $resource['messageStore']);
            if ($this->countErrors($resource['messageStore']) > $countErrors) {
                // A duplicate identifier: the file is not attached.
                $data['o:item'] = null;
            } elseif ($itemId) {
                $resource['o:item'] = [
                    'o:id' => $itemId,
                    'checked_id' => true,
                    'source_identifier' => $name,
                    'resource_name' => 'items',
                ];
                $data['o:item'] = $resource['o:item'];
            }
            // Else the parent reports that the name is not an item.
        }
        return parent::fillResourceSpecific($resource, $data, $mainResourceName);
    }

    /**
     * Skip the file already attached to the item, so the import can be rerun.
     */
    public function fillResource(array $data, ?int $index = null): ?array
    {
        $resource = parent::fillResource($data, $index);
        $itemId = $resource['o:item']['o:id'] ?? null;
        $filename = $resource['ingest_filename'] ?? null;
        if (!$itemId || !is_string($filename) || $filename === '') {
            return $resource;
        }
        if (!isset($this->skippedFiles[$filename])) {
            $this->skippedFiles[$filename] = (bool) $this->getServiceLocator()->get('Omeka\Connection')->fetchOne(
                'SELECT `id` FROM `media` WHERE `item_id` = ? AND `source` IN (?, ?) LIMIT 1',
                [(int) $itemId, $filename, basename($filename)]
            );
            if ($this->skippedFiles[$filename]) {
                $this->logger->notice(
                    'The file "{filename}" is already attached to the item #{item_id}, so it is skipped.', // @translate
                    ['filename' => $filename, 'item_id' => $itemId]
                );
            }
        }
        return $this->skippedFiles[$filename] ? null : $resource;
    }

    /**
     * Get the item of the first candidate name.
     *
     * A duplicate identifier is logged as a warning, or as an error when not
     * allowed, and stops the search, so the file is never attached to the item
     * of a shorter name.
     */
    protected function findItemFromName(string $name, ?MessageStore $messageStore = null): ?int
    {
        $countErrors = $this->countErrors($messageStore);
        foreach ($this->nameCandidates($name) as $candidate) {
            $itemId = $this->bulkIdentifiers->findResourcesFromIdentifiers($candidate, $this->identifierNames, 'items', $messageStore);
            if (is_array($itemId)) {
                $itemId = reset($itemId) ?: null;
            }
            if ($itemId) {
                return (int) $itemId;
            }
            if ($this->countErrors($messageStore) > $countErrors) {
                return null;
            }
        }
        return null;
    }

    /**
     * Get the full name, then the name without its last segments when they are
     * a page number (with an optional folio side) or a language code.
     *
     * @return string[]
     */
    protected function nameCandidates(string $name): array
    {
        $candidates = [$name];
        while (preg_match('~^(.+?)[_.-]+(?:\d+[rv]?|[a-z]{2,3})$~i', $name, $matches)) {
            $name = $matches[1];
            $candidates[] = $name;
        }
        return $candidates;
    }

    protected function countErrors(?MessageStore $messageStore): int
    {
        return $messageStore ? count($messageStore->getErrors(), COUNT_RECURSIVE) : 0;
    }
}
