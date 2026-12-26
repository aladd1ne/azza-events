<?php

namespace App\Controller\Admin;

use App\Entity\Contact;
use App\Security\Voter\ContactVoter;
use App\Service\ContactExporter;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Collection\FieldCollection;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Factory\FilterFactory;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\EmailField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TelephoneField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** @extends AbstractCrudController<Contact> */
final class ContactCrudController extends AbstractCrudController
{
    public function __construct(
        private readonly ContactExporter $exporter,
        private readonly AdminUrlGenerator $adminUrlGenerator,
        private readonly RequestStack $requestStack,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return Contact::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('contact')
            ->setEntityLabelInPlural('Contacts')
            ->setSearchFields(['firstName', 'lastName', 'phone', 'email', 'city'])
            ->setDefaultSort(['createdAt' => 'DESC'])
            ->setPaginatorPageSize(50);
    }

    public function configureActions(Actions $actions): Actions
    {
        $export = Action::new('export', 'Exporter vers Excel', 'fa fa-file-excel')
            ->createAsGlobalAction()
            ->asSuccessAction()
            // Keeps the current search and filters, so the file matches the list on screen.
            ->linkToUrl(fn (): string => $this->adminUrlGenerator
                ->setAll($this->requestStack->getCurrentRequest()?->query->all() ?? [])
                ->setController(self::class)
                ->setAction('export')
                ->unset('page')
                ->generateUrl());

        return $actions
            ->disable(Action::NEW)
            ->setPermissions([
                Action::INDEX => ContactVoter::VIEW,
                Action::DETAIL => ContactVoter::VIEW,
                Action::EDIT => ContactVoter::EDIT,
                Action::DELETE => ContactVoter::DELETE,
                Action::BATCH_DELETE => ContactVoter::DELETE,
                'export' => ContactVoter::EXPORT,
            ])
            ->add(Crud::PAGE_INDEX, $export);
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters->add('event')->add('city')->add('createdAt');
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('firstName', 'Prénom');
        yield TextField::new('lastName', 'Nom');
        yield TelephoneField::new('phone', 'Téléphone');
        yield EmailField::new('email', 'E-mail');
        yield TextField::new('city', 'Ville');
        yield AssociationField::new('event', 'Événement');
        yield DateTimeField::new('createdAt', 'Inscription')->hideOnForm();
    }

    /** @param AdminContext<Contact> $context */
    #[AdminRoute(path: '/export', name: 'export', options: ['methods' => ['GET']])]
    public function export(AdminContext $context, FilterFactory $filterFactory): Response
    {
        $this->denyAccessUnlessGranted(ContactVoter::EXPORT);
        $crud = $context->getCrud() ?? throw new \LogicException('The export runs inside the CRUD controller.');
        $search = $context->getSearch() ?? throw new \LogicException('The export needs the search context.');
        $fields = new FieldCollection($this->configureFields(Crud::PAGE_INDEX));
        $filters = $filterFactory->create($crud->getFiltersConfig(), $fields, $context->getEntity());
        $query = $this->createIndexQueryBuilder($search, $context->getEntity(), $fields, $filters)->getQuery();

        return new StreamedResponse(
            fn () => $this->exporter->export($query->toIterable(), 'php://output'),
            headers: [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => \sprintf('attachment; filename="contacts-azza-%s.xlsx"', date('Y-m-d')),
                'Cache-Control' => 'private, no-store',
            ],
        );
    }
}
