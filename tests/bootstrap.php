<?php declare(strict_types=1);

require dirname(__DIR__, 3) . '/modules/Common/tests/Bootstrap.php';

\CommonTest\Bootstrap::bootstrap(
    [
        'Common',
        'Log',
        'Mapper',
        'BulkImport',
        // Optional: import of digital objects.
        '?DigitalObject',
        // Optional: import of concepts.
        '?Thesaurus',
        // Optional: import of map markers.
        '?Mapping',
        // Optional: import of the files of a directory.
        '?FileSideload',
    ],
    'BulkImportTest',
    __DIR__ . '/BulkImportTest'
);
