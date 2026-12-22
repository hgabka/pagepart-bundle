<?php

namespace Hgabka\PagePartBundle\PagePartConfigurationReader;

use Exception;
use Hgabka\PagePartBundle\PagePartAdmin\PagePartAdminConfigurator;
use Hgabka\PagePartBundle\PagePartAdmin\PagePartAdminConfiguratorInterface;
use Hgabka\UtilsBundle\Helper\HgabkaUtils;
use InvalidArgumentException;
use RuntimeException;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\Yaml\Yaml;

use function array_key_exists;
use function count;
use function in_array;

class PagePartConfigurationParser implements PagePartConfigurationParserInterface
{
    /**
     * Preview images of the pageparts shipped with the bundle, used when the config gives no `preview`.
     *
     * @var array<string, string>
     */
    private const array DEFAULT_PREVIEWS = [
        'Hgabka\\PagePartBundle\\Entity\\AudioPagePart' => 'bundles/hgabkapagepart/images/pageparts/audio.svg',
        'Hgabka\\PagePartBundle\\Entity\\ButtonPagePart' => 'bundles/hgabkapagepart/images/pageparts/button.svg',
        'Hgabka\\PagePartBundle\\Entity\\DownloadPagePart' => 'bundles/hgabkapagepart/images/pageparts/download.svg',
        'Hgabka\\PagePartBundle\\Entity\\HeaderPagePart' => 'bundles/hgabkapagepart/images/pageparts/header.svg',
        'Hgabka\\PagePartBundle\\Entity\\ImagePagePart' => 'bundles/hgabkapagepart/images/pageparts/image.svg',
        'Hgabka\\PagePartBundle\\Entity\\IntroTextPagePart' => 'bundles/hgabkapagepart/images/pageparts/intro.svg',
        'Hgabka\\PagePartBundle\\Entity\\LinePagePart' => 'bundles/hgabkapagepart/images/pageparts/line.svg',
        'Hgabka\\PagePartBundle\\Entity\\LinkPagePart' => 'bundles/hgabkapagepart/images/pageparts/link.svg',
        'Hgabka\\PagePartBundle\\Entity\\RawHTMLPagePart' => 'bundles/hgabkapagepart/images/pageparts/rawhtml.svg',
        'Hgabka\\PagePartBundle\\Entity\\TextPagePart' => 'bundles/hgabkapagepart/images/pageparts/text.svg',
        'Hgabka\\PagePartBundle\\Entity\\ToTopPagePart' => 'bundles/hgabkapagepart/images/pageparts/totop.svg',
        'Hgabka\\PagePartBundle\\Entity\\VideoPagePart' => 'bundles/hgabkapagepart/images/pageparts/video.svg',
    ];

    /**
     * Translation keys of the descriptions of the pageparts shipped with the bundle, used when the config gives no `description`.
     */
    private const array DEFAULT_DESCRIPTIONS = [
        'Hgabka\\PagePartBundle\\Entity\\AudioPagePart' => 'hg_pagepart.type_description.audio',
        'Hgabka\\PagePartBundle\\Entity\\ButtonPagePart' => 'hg_pagepart.type_description.button',
        'Hgabka\\PagePartBundle\\Entity\\DownloadPagePart' => 'hg_pagepart.type_description.download',
        'Hgabka\\PagePartBundle\\Entity\\HeaderPagePart' => 'hg_pagepart.type_description.header',
        'Hgabka\\PagePartBundle\\Entity\\ImagePagePart' => 'hg_pagepart.type_description.image',
        'Hgabka\\PagePartBundle\\Entity\\IntroTextPagePart' => 'hg_pagepart.type_description.intro_text',
        'Hgabka\\PagePartBundle\\Entity\\LinePagePart' => 'hg_pagepart.type_description.line',
        'Hgabka\\PagePartBundle\\Entity\\LinkPagePart' => 'hg_pagepart.type_description.link',
        'Hgabka\\PagePartBundle\\Entity\\RawHTMLPagePart' => 'hg_pagepart.type_description.raw_html',
        'Hgabka\\PagePartBundle\\Entity\\TextPagePart' => 'hg_pagepart.type_description.text',
        'Hgabka\\PagePartBundle\\Entity\\ToTopPagePart' => 'hg_pagepart.type_description.to_top',
        'Hgabka\\PagePartBundle\\Entity\\TocPagePart' => 'hg_pagepart.type_description.toc',
        'Hgabka\\PagePartBundle\\Entity\\VideoPagePart' => 'hg_pagepart.type_description.video',
    ];

    /** @var list<string> */
    private array $stack = [];

    /**
     * @param array<string, array<string, mixed>> $presets
     */
    public function __construct(
        private readonly KernelInterface $kernel,
        private readonly HgabkaUtils $utils,
        private readonly array $presets = [],
    ) {
    }

    /**
     * This will read the $name file and parse it to the PageTemplate.
     *
     * @param PagePartAdminConfiguratorInterface[] $existing
     *
     * @throws Exception
     */
    public function parse(string $name, array $existing = []): PagePartAdminConfigurator
    {
        if (in_array($name, $this->stack, true)) {
            throw new RuntimeException(sprintf('Recursion detected when parsing %s -> %s', implode(' -> ', $this->stack), $name));
        }
        $this->stack[] = $name;

        $value = $this->getValue($name);

        if (!array_key_exists('types', $value)) {
            $value['types'] = [];
        }

        if (array_key_exists('extends', $value)) {
            $namespace = '';
            if (str_contains($name, ':')) {
                $namespace = substr($name, 0, strpos($name, ':') + 1);
            }

            foreach ((array) $value['extends'] as $extend) {
                if (!str_contains($extend, ':')) {
                    $extend = $namespace . $extend;
                }

                if (false === isset($existing[$extend])) {
                    $existing[$extend] = $this->parse($extend, $existing);
                }

                $value['types'] = array_merge($existing[$extend]->getPossiblePagePartTypes(), $value['types']);
            }
        }

        $types = [];
        foreach ($value['types'] as $type) {
            if ('' === (string) $type['class']) {
                unset($types[$type['name']]);

                continue;
            }

            $preview = array_key_exists('preview', $type) ? (string) $type['preview'] : '';
            if ('' === $preview) {
                $preview = self::DEFAULT_PREVIEWS[ltrim($type['class'], '\\')] ?? '';
            }

            $types[$type['name']] = ['name' => $type['name'], 'class' => $type['class'], 'preview' => $preview];
            $description = array_key_exists('description', $type) ? (string) $type['description'] : '';
            if ('' === $description) {
                $description = self::DEFAULT_DESCRIPTIONS[ltrim($type['class'], '\\')] ?? '';
            }
            if ('' !== $description) {
                $types[$type['name']]['description'] = $description;
            }
            if (isset($type['pagelimit'])) {
                $types[$type['name']]['pagelimit'] = $type['pagelimit'];
            }
        }

        $result = new PagePartAdminConfigurator();
        $result->setName($value['name']);
        $result->setInternalName($name);
        $result->setPossiblePagePartTypes(array_values($types));
        $result->setContext($value['context']);
        $result->setConfig($value['config'] ?? null);

        if (isset($value['widget_template'])) {
            $result->setWidgetTemplate($value['widget_template']);
        }

        array_pop($this->stack);

        return $result;
    }

    /**
     * @throws RuntimeException         when the configuration cannot be read
     * @throws InvalidArgumentException
     *
     * @return array<string, mixed>
     */
    private function getValue(string $name): array
    {
        if (isset($this->presets[$name])) {
            return $this->presets[$name];
        }

        $nameParts = explode(':', $name);
        if (2 !== count($nameParts)) {
            $path = $this->kernel->getProjectDir() . '/config/pageparts/' . $name . '.yaml';
        } else {
            [$namespace, $name] = $nameParts;
            $path = $this->kernel->locateResource('@' . $namespace . '/Resources/config/pageparts/' . $name . '.yaml');
        }

        $contents = @file_get_contents($path);

        if (false === $contents) {
            $path = $this->utils->replaceExtension($path, 'yml');
            $contents = file_get_contents($path);
        }
        if (false === $contents) {
            throw new RuntimeException(sprintf('The pagepart configuration "%s" cannot be read.', $path));
        }

        return Yaml::parse($contents);
    }
}
