<?php

namespace Hgabka\PagePartBundle\PagePartConfigurationReader;

use Exception;
use Hgabka\PagePartBundle\Helper\HasPagePartsInterface;
use Hgabka\PagePartBundle\PagePartAdmin\PagePartAdminConfiguratorInterface;

use function in_array;
use function is_string;

class PagePartConfigurationReader implements PagePartConfigurationReaderInterface
{
    /**
     * @var PagePartAdminConfiguratorInterface[]
     */
    protected array $configurators = [];

    public function __construct(protected PagePartConfigurationParserInterface $parser)
    {
    }

    /**
     * @throws Exception
     *
     * @return PagePartAdminConfiguratorInterface[]
     */
    public function getPagePartAdminConfigurators(HasPagePartsInterface $page): array
    {
        $pagePartAdminConfigurators = [];
        foreach ($page->getPagePartAdminConfigurations() as $value) {
            if ($value instanceof PagePartAdminConfiguratorInterface) {
                $pagePartAdminConfigurators[] = $value;
            } elseif (is_string($value) && isset($this->configurators[$value])) {
                $pagePartAdminConfigurators[] = $this->configurators[$value];
            } elseif (is_string($value)) {
                $this->configurators[$value] = $this->parser->parse($value, $this->configurators);
                $pagePartAdminConfigurators[] = $this->configurators[$value];
            } else {
                throw new Exception("don't know how to handle the pagePartAdminConfiguration " . get_debug_type($value));
            }
        }

        return $pagePartAdminConfigurators;
    }

    /**
     * @throws Exception
     *
     * @return string[]
     */
    public function getPagePartContexts(HasPagePartsInterface $page): array
    {
        $result = [];

        $pagePartAdminConfigurators = $this->getPagePartAdminConfigurators($page);
        foreach ($pagePartAdminConfigurators as $pagePartAdminConfigurator) {
            $context = $pagePartAdminConfigurator->getContext();
            if (!in_array($context, $result, true)) {
                $result[] = $context;
            }
        }

        return $result;
    }
}
