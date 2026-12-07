<?php declare(strict_types=1);

namespace BulkImport\Mvc\Controller\Plugin;

use Mapper\Stdlib\Mapper;
use Mapper\Stdlib\MappingPaths;
use JamesHeinrich\GetID3\GetID3;
use Laminas\Log\Logger;
use Laminas\Mvc\Controller\Plugin\AbstractPlugin;
use Omeka\Entity\Media;

/**
 * Extract metadata from a file.
 */
class ExtractMediaMetadata extends AbstractPlugin
{
    /**
     * @var \Laminas\Log\Logger
     */
    protected $logger;

    /**
     * @var \Mapper\Stdlib\Mapper
     */
    protected $mapper;

    /**
     * @var \Mapper\Stdlib\MappingPaths
     */
    protected $mappingPaths;

    /**
     * @var \BulkImport\Mvc\Controller\Plugin\ExtractDataFromPdf
     */
    protected $extractDataFromPdf;

    /**
     * @var string
     */
    protected $basePath;

    /**
     * @var bool
     */
    protected $logExtractedMetadata = false;

    /**
     * Data to remove from output for security.
     *
     * @var array
     */
    protected $ignoredKeys = [
        'GETID3_VERSION',
        // 'filesize',
        'filename',
        'filepath',
        'filenamepath',
        'avdataoffset',
        'avdataend',
        'fileformat',
        'encoding',
        // 'mime_type',
        // 'md5_data',
    ];

    public function __construct(
        Logger $logger,
        Mapper $mapper,
        MappingPaths $mappingPaths,
        ExtractDataFromPdf $extractDataFromPdf,
        string $basePath,
        bool $logExtractedMetadata
    ) {
        $this->logger = $logger;
        $this->mapper = $mapper;
        $this->mappingPaths = $mappingPaths;
        $this->extractDataFromPdf = $extractDataFromPdf;
        $this->basePath = $basePath;
        $this->logExtractedMetadata = $logExtractedMetadata;
    }

    /**
     * Extract medadata from a media according to a map by media type.
     *
     * @todo Manage cloud paths.
     */
    public function __invoke(Media $media): ?array
    {
        $mediaType = $media->getMediaType();
        if (!$mediaType) {
            return null;
        }

        $filename = $media->getFilename();
        if (!$filename) {
            return null;
        }

        $filepath = $this->basePath . '/original/' . $filename;
        if (!file_exists($filepath) || !is_readable($filepath)) {
            return null;
        }

        // Prepare meta config.
        // Adapted from AbstractResourceProcessor.
        // TODO Merge with AbstractResourceProcessor.
        // Here, the mapping reference is used as mapping name.
        $mappingReference = 'module:file/file.' . strtr($mediaType, ['/' => '_']) . '.jsdot.ini';
        // Most media types have no mapping, so nothing to extract.
        if (!$this->mappingPaths->resolve($mappingReference)) {
            return null;
        }
        $mapping = $this->mapper->__invoke($mediaType, $mappingReference)->getMapperConfig()->getMapping();
        if ($mapping === null) {
            return null;
        }

        if (!empty($mapping['has_error'])) {
            if ($mapping['has_error'] === true) {
                $this->logger->err(
                    'Error in the mapping config "{name}".', // @translate
                    ['name' => $mappingReference]
                );
            } else {
                $this->logger->err(
                    'Error in the mapping config: {message}', // @translate
                    ['message' => $mapping['has_error']]
                );
            }
            return null;
        }

        // Currently, three extractors: pdf, subtitles and media files.
        switch ($mediaType) {
            case 'application/pdf':
                $data = $this->extractDataFromPdf->__invoke($filepath);
                break;
            case 'text/vtt':
            case 'application/x-subrip':
                $data = ['text' => \BulkImport\Stdlib\SubtitleText::fromFile($filepath)];
                break;
            default:
                $getId3 = new GetID3();
                $data = $getId3->analyze($filepath);
                $data = array_diff_key($data, array_flip($this->ignoredKeys));
                break;
        }

        if ($this->logExtractedMetadata) {
            $this->logger->info(
                'Extracted metadata for media #{media_id} (item #{item_id}): {json}', // @translate
                // Use pretty print and JSON_INVALID_UTF8_SUBSTITUTE.
                [
                    'media_id' => $media->getId(),
                    'item_id' => $media->getItem()->getId(),
                    'json' => json_encode($data, 2097600),
                ]
            );
        }

        $resource = $this->mapper
            ->__invoke($mediaType, $mappingReference)
            ->convert($data);
        return $resource;
    }
}
