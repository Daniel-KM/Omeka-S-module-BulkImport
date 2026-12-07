<?php declare(strict_types=1);

namespace BulkImport\Form\Reader;

use BulkImport\Traits\ServiceLocatorAwareTrait;
use Laminas\Form\Element;
use Laminas\Form\Form;
use Omeka\Form\Element as OmekaElement;

class DirectoryReaderParamsForm extends Form
{
    use ServiceLocatorAwareTrait;

    public function init(): void
    {
        $directories = $this->getServiceLocator()->get('ControllerPluginManager')->get('bulkFile')->listDirectories();
        $this
            ->setAttribute('id', 'bulk-importer-form')
            ->add([
                'name' => 'directory',
                'type' => Element\Select::class,
                'options' => [
                    'label' => 'Directory', // @translate
                    'info' => 'Directory of the files, inside the directory of the module File Sideload (first 1000 directories). Each file is attached to the item with the identifier of the same name, without extension, page number or language code, for example "abc_0012.xml" or "abc_fr.vtt" for the item "abc".', // @translate
                    'value_options' => ['/' => '/'] + array_combine($directories, $directories),
                    'empty_option' => '',
                ],
                'attributes' => [
                    'id' => 'directory',
                    'required' => true,
                    'class' => 'chosen-select',
                    'data-placeholder' => 'Select a directory…', // @translate
                ],
            ])
            ->add([
                'name' => 'media_types',
                'type' => OmekaElement\ArrayTextarea::class,
                'options' => [
                    'label' => 'Media types or extensions', // @translate
                    'info' => 'One by line, for example "text/vtt", "application/tei+xml" or "xml". Leave empty to import all files.', // @translate
                ],
                'attributes' => [
                    'id' => 'media_types',
                    'required' => false,
                    'placeholder' => "text/vtt\napplication/tei+xml",
                ],
            ])
            ->add([
                'name' => 'recursive',
                'type' => Element\Checkbox::class,
                'options' => [
                    'label' => 'Include sub-directories', // @translate
                ],
                'attributes' => [
                    'id' => 'recursive',
                ],
            ])
        ;
    }
}
