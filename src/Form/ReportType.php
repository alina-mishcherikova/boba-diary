<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\Report;
use App\Enum\ReportReason;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/** @extends AbstractType<Report> */
class ReportType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('reason', EnumType::class, [
            'class' => ReportReason::class,
            'choice_label' => static fn (ReportReason $reason): string => $reason->label(),
            'placeholder' => 'Choose a reason',
            'label' => 'Reason',
            ]);
    }

  public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Report::class,
        ]);
    }
}
