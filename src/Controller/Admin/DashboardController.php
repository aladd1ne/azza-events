<?php

namespace App\Controller\Admin;

use App\Security\Voter\AdminUserVoter;
use App\Security\Voter\ContactVoter;
use App\Security\Voter\EventVoter;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Symfony\Component\HttpFoundation\Response;

#[AdminDashboard(routePath: '/admin', routeName: 'admin')]
final class DashboardController extends AbstractDashboardController
{
    public function __construct(private readonly AdminUrlGenerator $adminUrlGenerator)
    {
    }

    public function index(): Response
    {
        return $this->redirect($this->adminUrlGenerator->setController(ContactCrudController::class)->generateUrl());
    }

    public function configureDashboard(): Dashboard
    {
        return Dashboard::new()->setTitle('Azza Événements');
    }

    public function configureCrud(): Crud
    {
        return Crud::new()->setTimezone('Africa/Tunis');
    }

    public function configureMenuItems(): iterable
    {
        yield MenuItem::linkTo(ContactCrudController::class, 'Contacts', 'fa fa-address-book')->setPermission(ContactVoter::VIEW);
        yield MenuItem::linkTo(EventCrudController::class, 'Événements', 'fa fa-calendar-days')->setPermission(EventVoter::MANAGE);
        yield MenuItem::linkToRoute('QR code', 'fa fa-qrcode', 'admin_qr_code');
        yield MenuItem::linkTo(AdminUserCrudController::class, 'Administrateurs', 'fa fa-user-shield')->setPermission(AdminUserVoter::MANAGE);
        yield MenuItem::linkToRoute('Voir le site', 'fa fa-arrow-up-right-from-square', 'app_home')->setLinkTarget('_blank');
    }
}
