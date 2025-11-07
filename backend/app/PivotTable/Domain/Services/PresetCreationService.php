<?php

namespace App\PivotTable\Domain\Services;

use App\PivotTable\Application\Mappers\PresetMapper;
use App\PivotTable\Domain\Model\Preset;
use App\PivotTable\Domain\Model\ValueObjects\Preset\Columns;
use App\PivotTable\Domain\Model\ValueObjects\Preset\Description;
use App\PivotTable\Domain\Model\ValueObjects\Preset\Keys;
use App\PivotTable\Domain\Model\ValueObjects\Preset\Name;
use App\PivotTable\Domain\Model\ValueObjects\Preset\Table;
use Illuminate\Contracts\Container\BindingResolutionException;

final class PresetCreationService
{
    private string $filePath;
    private string $fileExtension;

    public function __construct(
        string $filePath = 'app/PivotTable/Infrastructure/Presets/',
        string $fileExtension = 'xml'
    ) {
        $this->filePath = $filePath;
        $this->fileExtension = $fileExtension;
    }

    /**
     * @throws BindingResolutionException
     * @throws \Exception
     */
    public function createFromXML(string $name): Preset
    {
        $preset = $this->getPresetDataByXML($this->getXMLFileByName($name));

        return new Preset(
            name: new Name($name),
            description: new Description((string) $preset['description']),
            table: new Table((string) $preset->table['name']),
            columns: new Columns(PresetMapper::columnDataFromXML($preset->fields->field)),
            keys: new Keys(),
        );
    }

    /**
     * @throws \Exception
     */
    private function getXMLFileByName(string $name): \SimpleXMLElement
    {
        $file = $this->filePath.$name.'.'.$this->fileExtension;

        if (file_exists(base_path($file))) {
            return new \SimpleXMLElement(file_get_contents(base_path($file)));
        } else {
            throw new \DomainException('Preset file not found');
        }
    }

    private function getPresetDataByXML(\SimpleXMLElement $xml): \SimpleXMLElement
    {
        $preset = $xml->xpath('//preset')[0] ?? null;

        if (!$preset) {
            throw new \DomainException('Preset data not found in the XML');
        }

        return $preset;
    }
}
