<?php declare(strict_types=1);

return [
    'o:owner' => null,
    'o:label' => 'Directory - Files of items', // @translate
    'o-bulk:reader' => \BulkImport\Reader\DirectoryReader::class,
    'o-bulk:mapper' => null,
    'o-bulk:processor' => \BulkImport\Processor\MediaFileProcessor::class,
    'o:config' => [
        'reader' => [
        ],
        'mapper' => [
        ],
        'processor' => [
            'processing' => 'continue_on_error',
            'entries_to_skip' => 0,
            'entries_max' => null,
            'o:resource_template' => '',
            'o:resource_class' => '',
            'o:owner' => 'current',
            'o:is_public' => null,
            'action' => 'create',
            'action_unidentified' => 'create',
            'identifier_name' => [
                'dcterms:identifier',
            ],
            'allow_duplicate_identifiers' => false,
            'resource_name' => '',
        ],
    ],
];
