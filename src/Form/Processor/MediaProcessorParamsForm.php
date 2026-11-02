<?php declare(strict_types=1);

namespace BulkImport\Form\Processor;

class MediaProcessorParamsForm extends MediaProcessorConfigForm
{
    public function init(): void
    {
        $this
            ->setAttribute('id', 'bulk-importer-form')
            ->baseFieldset()
            ->addFieldsets()
            ->addFiles();

        $this
            ->baseInputFilter()
            ->addInputFilter()
            ->addFilesFilter();
    }
}
