<?php

namespace Hgabka\PagePartBundle\Controller;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use Exception;
use Hgabka\PagePartBundle\Helper\HasPagePartsInterface;
use Hgabka\PagePartBundle\Helper\PagePartInterface;
use Hgabka\PagePartBundle\PagePartAdmin\PagePartAdmin;
use Hgabka\PagePartBundle\PagePartConfigurationReader\PagePartConfigurationReader;
use Hgabka\UtilsBundle\Helper\RequestHelper;
use InvalidArgumentException;
use LogicException;
use RuntimeException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormTypeInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * Controller for the pagepart administration.
 */
class PagePartAdminController extends AbstractController
{
    protected ?PagePartConfigurationReader $pagepartConfigurationReader = null;

    public function __construct(
        PagePartConfigurationReader $pagePartConfigurationReader,
        protected FormFactoryInterface $formFactory,
        protected EventDispatcherInterface $eventDispatcher,
        protected ManagerRegistry $doctrine,
        protected bool $extended,
    ) {
        $this->pagepartConfigurationReader = $pagePartConfigurationReader;
    }

    /**
     * @throws Exception
     * @throws InvalidArgumentException
     * @throws InvalidOptionsException
     * @throws LogicException
     * @throws RuntimeException
     */
    #[Route('/newPagePart', name: 'HgabkaPagePartBundle_admin_newpagepart')]
    public function newPagePartAction(Request $request): Response
    {
        $entityManager = $this->doctrine->getManager();
        if (!$entityManager instanceof EntityManagerInterface) {
            throw new LogicException('The pagepart admin needs the ORM entity manager');
        }

        $pageId = RequestHelper::get($request, 'pageid');
        $pageClassName = RequestHelper::get($request, 'pageclassname');
        $context = RequestHelper::get($request, 'context');
        $pagePartClass = RequestHelper::get($request, 'type');

        if (!is_string($pageClassName) || !class_exists($pageClassName)) {
            throw new RuntimeException('The class of the page is unknown');
        }
        $page = $entityManager->getRepository($pageClassName)->find($pageId);

        if (!$page instanceof HasPagePartsInterface) {
            throw new RuntimeException(sprintf('Given page (%s:%d) has no pageparts', $pageClassName, $pageId));
        }

        $pagePartConfigurationReader = $this->pagepartConfigurationReader;
        $pagePartAdminConfigurators = $pagePartConfigurationReader->getPagePartAdminConfigurators($page);

        $pagePartAdminConfigurator = null;
        foreach ($pagePartAdminConfigurators as $ppac) {
            if ($context === $ppac->getContext()) {
                $pagePartAdminConfigurator = $ppac;
            }
        }

        if (null === $pagePartAdminConfigurator) {
            throw new RuntimeException(sprintf('No page part admin configurator found for context "%s".', $context));
        }

        $pagePartAdmin = new PagePartAdmin($pagePartAdminConfigurator, $entityManager, $page, $context, $this->eventDispatcher);

        // the class name comes from the request: nothing is instantiated before it is known to be a pagepart
        if (!is_a($pagePartClass, PagePartInterface::class, true)) {
            throw new RuntimeException(sprintf('Given pagepart expected to implement PagePartInterface, %s given', $pagePartClass));
        }

        $pagePart = new $pagePartClass();

        $formFactory = $this->formFactory;
        $formBuilder = $formFactory->createBuilder(FormType::class);
        $pagePartAdmin->adaptForm($formBuilder);
        $id = 'newpp_' . time();

        $data = $formBuilder->getData();
        $data['pagepartadmin_' . $id] = $pagePart;

        /** @var class-string<FormTypeInterface> $adminType */
        $adminType = $pagePart->getDefaultAdminType();
        $formBuilder->add('pagepartadmin_' . $id, $adminType, ['config' => $pagePartAdmin->getConfig()]);
        $formBuilder->setData($data);
        $form = $formBuilder->getForm();
        $formview = $form->createView();
        $extended = $this->extended;

        return $this->render('@HgabkaPagePart/PagePartAdminTwigExtension/pagepart.html.twig', [
            'id' => $id,
            'form' => $formview,
            'pagepart' => $pagePart,
            'pagepartadmin' => $pagePartAdmin,
            'page' => $pagePartAdmin->getPage(),
            'editmode' => true,
            'extended' => $extended,
        ]);
    }
}
