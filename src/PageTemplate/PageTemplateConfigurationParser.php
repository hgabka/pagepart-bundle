<?php

namespace Hgabka\PagePartBundle\PageTemplate;

use Exception;
use Hgabka\UtilsBundle\Helper\HgabkaUtils;
use RuntimeException;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\Yaml\Yaml;

readonly class PageTemplateConfigurationParser implements PageTemplateConfigurationParserInterface
{
    /**
     * @param array<string, array<string, mixed>> $presets
     */
    public function __construct(
        private KernelInterface $kernel,
        private HgabkaUtils $utils,
        private array $presets = [],
    ) {
    }

    /**
     * This will read the $name file and parse it to the PageTemplate.
     *
     * @throws Exception
     */
    public function parse(string $name): PageTemplate
    {
        $rawData = $this->getRawData($name);

        $result = new PageTemplate();
        $result->setName($rawData['name']);

        $rows = [];
        foreach ($rawData['rows'] as $rawRow) {
            $regions = [];
            foreach ($rawRow['regions'] as $rawRegion) {
                $region = $this->buildRegion($rawRegion);
                $regions[] = $region;
            }
            $rows[] = new Row($regions);
        }

        $result->setRows($rows);
        $result->setTemplate($rawData['template']);

        return $result;
    }

    /**
     * This builds a Region out of the rawRegion from the Yaml.
     *
     * @param array<string, mixed> $rawRegion
     */
    private function buildRegion(array $rawRegion): Region
    {
        $children = [];
        $rows = [];
        $rawRegion = array_replace(['regions' => [], 'rows' => []], $rawRegion);

        foreach ($rawRegion['regions'] as $child) {
            $children[] = $this->buildRegion($child);
        }

        foreach ($rawRegion['rows'] as $row) {
            $rows[] = $this->buildRow($row);
        }

        $rawRegion = array_replace([
            'name' => null,
            'span' => 12,
            'template' => null,
        ], $rawRegion);

        return new Region($rawRegion['name'], $rawRegion['span'], $rawRegion['template'], $children, $rows);
    }

    /**
     * This builds a Row out of the rawRow from the Yaml.
     *
     * @param array<int|string, array<string, mixed>> $rawRow
     */
    private function buildRow(array $rawRow): Row
    {
        $regions = [];

        foreach ($rawRow as $region) {
            $regions[] = $this->buildRegion($region);
        }

        return new Row($regions);
    }

    /**
     * @throws Exception
     *
     * @return array<string, mixed>
     */
    private function getRawData(string $name): array
    {
        if (isset($this->presets[$name])) {
            return $this->presets[$name];
        }

        if (!str_contains($name, ':')) {
            $path = $this->kernel->getProjectDir() . '/config/pagetemplates/' . $name . '.yaml';
        } else {
            [$namespace, $name] = explode(':', $name, 2);
            $path = $this->kernel->locateResource('@' . $namespace . '/Resources/config/pagetemplates/' . $name . '.yaml');
        }
        $contents = @file_get_contents($path);

        if (false === $contents) {
            $path = $this->utils->replaceExtension($path, 'yml');
            $contents = file_get_contents($path);
        }
        if (false === $contents) {
            throw new RuntimeException(sprintf('The page template configuration "%s" cannot be read.', $path));
        }

        return Yaml::parse($contents);
    }
}
