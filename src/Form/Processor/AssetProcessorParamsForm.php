<?php declare(strict_types=1);

namespace BulkImport\Form\Processor;

class AssetProcessorParamsForm extends AssetProcessorConfigForm
{
    public function init(): void
    {
        $this
            ->setAttribute('id', 'bulk-importer-form')
            ->baseFieldset();
        // TODO Files.

        $this
            ->baseInputFilter();
    }
}
