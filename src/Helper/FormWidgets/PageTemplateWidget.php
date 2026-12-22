<?php

namespace Hgabka\PagePartBundle\Helper\FormWidgets;

use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Exception\ORMException;
use Doctrine\ORM\ORMInvalidArgumentException;
use Exception;
use Hgabka\PagePartBundle\Entity\PageTemplateConfiguration;
use Hgabka\PagePartBundle\Helper\HasPageTemplateInterface;
use Hgabka\PagePartBundle\PagePartAdmin\PagePartAdminConfiguratorInterface;
use Hgabka\PagePartBundle\PagePartAdmin\PagePartAdminFactory;
use Hgabka\PagePartBundle\PagePartConfigurationReader\PagePartConfigurationReaderInterface;
use Hgabka\PagePartBundle\PageTemplate\PageTemplateConfigurationReaderInterface;
use Hgabka\PagePartBundle\PageTemplate\PageTemplateConfigurationService;
use Hgabka\PagePartBundle\PageTemplate\PageTemplateInterface;
use Hgabka\PagePartBundle\PageTemplate\Region;
use Hgabka\UtilsBundle\Helper\FormWidgets\FormWidget;
use Hgabka\UtilsBundle\Helper\RequestHelper;
use InvalidArgumentException;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\HttpFoundation\Exception\BadRequestException;
use Symfony\Component\HttpFoundation\Request;

use function array_key_exists;
use function count;

/**
 * PageTemplateWidget.
 */
class PageTemplateWidget extends FormWidget
{
    protected ?PageTemplateConfiguration $pageTemplateConfiguration = null;

    /**
     * @var PagePartWidget[]
     */
    private array $widgets = [];

    /** @var array<int|string, PageTemplateInterface> */
    private array $pageTemplates = [];

    /**
     * @var PagePartAdminConfiguratorInterface[]
     */
    private array $pagePartAdminConfigurations = [];

    /**
     * @throws Exception
     */
    public function __construct(
        private readonly HasPageTemplateInterface $page,
        private readonly Request $request,
        private readonly EntityManagerInterface $em,
        private readonly PagePartAdminFactory $pagePartAdminFactory,
        PageTemplateConfigurationReaderInterface $templateReader,
        PagePartConfigurationReaderInterface $pagePartReader,
        PageTemplateConfigurationService $pageTemplateConfigurationService,
    ) {
        parent::__construct();

        $this->pageTemplates = $templateReader->getPageTemplates($page);
        $this->pagePartAdminConfigurations = $pagePartReader->getPagePartAdminConfigurators($page);
        $this->pageTemplateConfiguration = $pageTemplateConfigurationService->findOrCreateFor($page);

        foreach ($this->getPageTemplate()->getRows() as $row) {
            foreach ($row->getRegions() as $region) {
                $this->processRegion($region);
            }
        }
    }

    public function getPageTemplate(): PageTemplateInterface
    {
        return $this->pageTemplates[$this->pageTemplateConfiguration->getPageTemplate()];
    }

    /**
     * @return PageTemplateInterface[]
     */
    public function getPageTemplates(): array
    {
        return $this->pageTemplates;
    }

    public function getPage(): HasPageTemplateInterface
    {
        return $this->page;
    }

    /**
     * @param FormBuilderInterface $builder The form builder
     *
     * @throws BadRequestException
     * @throws ORMException
     * @throws UniqueConstraintViolationException
     */
    public function buildForm(FormBuilderInterface $builder): void
    {
        foreach ($this->widgets as $widget) {
            $widget->buildForm($builder);
        }
    }

    /**
     * @throws BadRequestException
     */
    public function bindRequest(Request $request): void
    {
        $configurationname = RequestHelper::get($request, 'pagetemplate_template');
        $this->pageTemplateConfiguration->setPageTemplate($configurationname);
        foreach ($this->widgets as $widget) {
            $widget->bindRequest($request);
        }
    }

    /**
     * @param EntityManager $em The entity manager
     *
     * @throws ORMException
     * @throws ORMInvalidArgumentException
     * @throws UniqueConstraintViolationException
     * @throws BadRequestException
     */
    public function persist(EntityManager $em): void
    {
        $em->persist($this->pageTemplateConfiguration);
        foreach ($this->widgets as $widget) {
            $widget->persist($em);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function getFormErrors(FormView $formView): array
    {
        $errors = [];

        foreach ($this->widgets as $widget) {
            $errors = array_merge($errors, $widget->getFormErrors($formView));
        }

        return $errors;
    }

    public function getTemplate(): string
    {
        return '@HgabkaPagePart/FormWidgets/PageTemplateWidget/widget.html.twig';
    }

    public function getFormWidget(string $name): ?PagePartWidget
    {
        if (array_key_exists($name, $this->widgets)) {
            return $this->widgets[$name];
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    public function getExtraParams(Request $request): array
    {
        return [];
    }

    /**
     * @throws InvalidArgumentException
     */
    private function processRegion(Region $region): void
    {
        if (count($region->getChildren())) {
            foreach ($region->getChildren() as $child) {
                $this->processRegion($child);
            }
        } else {
            $this->loadWidgets($region);
        }
    }

    /**
     * @throws InvalidArgumentException
     */
    private function loadWidgets(Region $region): void
    {
        $pagePartAdminConfiguration = null;
        foreach ($this->pagePartAdminConfigurations as $ppac) {
            if ($ppac->getContext() === $region->getName()) {
                $pagePartAdminConfiguration = $ppac;
            }
        }

        if (null !== $pagePartAdminConfiguration) {
            $pagePartWidget = new PagePartWidget($this->page, $this->request, $this->em, $pagePartAdminConfiguration, $this->pagePartAdminFactory);
            $this->widgets[$region->getName()] = $pagePartWidget;
        }
    }
}
