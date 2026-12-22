<?php

namespace Hgabka\PagePartBundle\Helper\FormWidgets;

use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Exception\ORMException;
use Doctrine\ORM\ORMInvalidArgumentException;
use Hgabka\PagePartBundle\Helper\HasPagePartsInterface;
use Hgabka\PagePartBundle\PagePartAdmin\PagePartAdmin;
use Hgabka\PagePartBundle\PagePartAdmin\PagePartAdminConfiguratorInterface;
use Hgabka\PagePartBundle\PagePartAdmin\PagePartAdminFactory;
use Hgabka\UtilsBundle\Helper\FormWidgets\FormWidget;
use Hgabka\UtilsBundle\Helper\RequestHelper;
use InvalidArgumentException;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\HttpFoundation\Exception\BadRequestException;
use Symfony\Component\HttpFoundation\Request;

class PagePartWidget extends FormWidget
{
    protected ?PagePartAdmin $pagePartAdmin = null;

    /**
     * @param EntityManagerInterface $em The entity manager
     *
     * @throws InvalidArgumentException
     */
    public function __construct(
        protected HasPagePartsInterface $page,
        protected Request $request,
        protected EntityManagerInterface $em,
        protected PagePartAdminConfiguratorInterface $pagePartAdminConfigurator,
        protected PagePartAdminFactory $pagePartAdminFactory,
    ) {
        parent::__construct();

        $this->pagePartAdmin = $pagePartAdminFactory->createList($pagePartAdminConfigurator, $em, $page, null);
        $this->setTemplate('@HgabkaPagePart/FormWidgets/PagePartWidget/widget.html.twig');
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
        parent::buildForm($builder);

        $this->pagePartAdmin->preBindRequest($this->request);
        $this->pagePartAdmin->adaptForm($builder);
    }

    public function bindRequest(Request $request): void
    {
        parent::bindRequest($request);

        $this->pagePartAdmin->bindRequest($request);
    }

    /**
     * @param EntityManager $em The entity manager
     *
     * @throws ORMException
     * @throws UniqueConstraintViolationException
     * @throws ORMInvalidArgumentException
     * @throws BadRequestException
     */
    public function persist(EntityManager $em): void
    {
        parent::persist($em);

        $this->pagePartAdmin->persist($this->request);
    }

    /**
     * @return array<string, mixed>
     */
    public function getFormErrors(FormView $formView): array
    {
        $errors = parent::getFormErrors($formView);

        $formHelper = $this->getFormHelper();

        if (isset($formView['pagepartadmin_' . $this->pagePartAdmin->getContext()])) {
            $errors = array_merge($errors, $formHelper->getRecursiveErrorMessages($formView['pagepartadmin_' . $this->pagePartAdmin->getContext()]));
        }

        return $errors;
    }

    public function getPagePartAdmin(): ?PagePartAdmin
    {
        return $this->pagePartAdmin;
    }

    /**
     * @throws BadRequestException
     *
     * @return array<string, mixed>
     */
    public function getExtraParams(Request $request): array
    {
        $params = [];
        $editPagePart = RequestHelper::get($request, 'edit');
        if (isset($editPagePart)) {
            $params['editpagepart'] = $editPagePart;
        }

        return $params;
    }

    public function getPagePartAdminConfigurator(): PagePartAdminConfiguratorInterface
    {
        return $this->pagePartAdminConfigurator;
    }
}
