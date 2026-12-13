<?php

namespace App\Controller\Admin;

use App\Entity\Report;
use App\Entity\User;
use App\Enum\ReportReason;
use App\Enum\ReportStatus;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;

/** @extends AbstractCrudController<Report> */
final class ReportCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Report::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Report')
            ->setEntityLabelInPlural('Reports')
            ->setDefaultSort(['createdAt' => 'DESC']);
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions->disable(Action::DELETE, Action::NEW);
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id')->hideOnForm();
        yield AssociationField::new('author', 'Reported by')->hideOnForm();
        yield AssociationField::new('bubbleTea', 'Drink')->hideOnForm();
        yield AssociationField::new('store', 'Store')->hideOnForm();
        yield ChoiceField::new('reason')
            ->setChoices(array_combine(
                array_map(static fn (ReportReason $reason): string => $reason->label(), ReportReason::cases()),
                ReportReason::cases(),
            ))
            ->renderAsBadges()
            ->hideOnForm();
        yield ChoiceField::new('status')
            ->setChoices(array_combine(
                array_map(static fn (ReportStatus $status): string => $status->label(), ReportStatus::cases()),
                ReportStatus::cases(),
            ))
            ->renderAsBadges();
        yield DateTimeField::new('createdAt', 'Reported at')->hideOnForm();
        yield DateTimeField::new('reviewAt', 'Reviewed at')->hideOnForm();
        yield AssociationField::new('reviewBy', 'Reviewed by')->hideOnForm();
    }

    public function updateEntity(EntityManagerInterface $entityManager, object $entityInstance): void
    {
        if (ReportStatus::Pending === $entityInstance->getStatus()) {
            $entityInstance->setReviewAt(null)->setReviewBy(null);
        } else {
            $user = $this->getUser();
            if ($user instanceof User) {
                $entityInstance->setReviewAt(new \DateTimeImmutable())->setReviewBy($user);
            }

            if (ReportStatus::Accepted === $entityInstance->getStatus()) {
                // An accepted report removes its target (drink or store) from the public catalog.
                $target = $entityInstance->getBubbleTea() ?? $entityInstance->getStore();
                if (null !== $target && null === $target->getInactivatedAt()) {
                    $target->setInactivatedAt(new \DateTimeImmutable());
                }
            }
        }

        parent::updateEntity($entityManager, $entityInstance);
    }
}
