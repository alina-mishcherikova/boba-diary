<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use App\Controller\Admin\UserCrudController;
use App\Controller\Admin\ReportCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use Symfony\Component\HttpFoundation\Response;

#[AdminDashboard(routePath: '/admin', routeName: 'admin')]
class DashboardController extends AbstractDashboardController
{
    public function index(): Response
    {
        return $this->render('admin/dashboard.html.twig');
    }

    public function configureDashboard(): Dashboard
    {
       return Dashboard::new()->setTitle('Boba Diary administration');
    }

    public function configureMenuItems(): iterable
    {
        yield MenuItem::linkToDashboard('Dashboard', 'fa fa-home');
        yield MenuItem::section('Accounts');
        yield MenuItem::linkTo(
            UserCrudController::class,
            'Users',
            'fa fa-users'
        );
         yield MenuItem::section('Stores');
         yield MenuItem::linkTo(
            StoreCrudController::class,
            'Stores',
            'fa fa-store'
        );
        yield MenuItem::linkTo(CurrencyCrudController::class, 'Currencies', 'fa fa-coins');
        yield MenuItem::section('Bubble Tea');
         yield MenuItem::linkTo(
            BubbleTeaCrudController::class,
            'Bubble Teas',
            'fa fa-glass'
        );
        yield MenuItem::section('Moderation');
        yield MenuItem::linkTo(ReportCrudController::class, 'Reports', 'fa fa-flag');
    }
}
