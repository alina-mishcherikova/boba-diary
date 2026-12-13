<?php

namespace App\Form;

use App\Entity\DrinkLog;
use App\Entity\Store;
use App\Entity\StoreBubbleTea;
use App\Enum\IceLevel;
use App\Enum\SugarLevel;
use App\Enum\Temperature;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

/** @extends AbstractType<DrinkLog> */
final class DrinkLogType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $ratings = [];
        for ($score = 2; $score <= 10; ++$score) {
            $rating = number_format($score / 2, 1);
            $ratings[$rating] = $rating;
        }

        $builder
            ->add('store', EntityType::class, [
                'class' => Store::class,
                'choices' => $options['stores'],
                'choice_label' => static fn (Store $store): string => $store->getName().' · '.$store->getCity(),
                'placeholder' => 'Choose a store',
                'mapped' => false,
                'data' => $options['selected_item']?->getStoreId(),
                'constraints' => [new Assert\NotNull()],
                'attr' => ['data-log-store' => true],
            ])
            ->add('menuItem', EntityType::class, [
                'class' => StoreBubbleTea::class,
                'choices' => $options['menu_items'],
                'choice_label' => static fn (StoreBubbleTea $item): string => $item->getBubbleTea()->getName(),
                'choice_attr' => static fn (StoreBubbleTea $item): array => ['data-store-id' => $item->getStoreId()->getId()],
                'placeholder' => 'Choose a drink',
                'mapped' => false,
                'data' => $options['selected_item'],
                'constraints' => [new Assert\NotNull()],
                'attr' => ['data-log-drink' => true],
            ])
            ->add('rating', ChoiceType::class, [
                'choices' => $ratings,
                'placeholder' => 'Choose a rating',
                'constraints' => [new Assert\NotBlank()],
            ])
            ->add('sugarLevel', EnumType::class, [
                'class' => SugarLevel::class,
                'choice_label' => static fn (SugarLevel $level): string => str_replace(' ', '', $level->label()),
                'expanded' => true,
                'required' => false,
                'placeholder' => 'Skip',
            ])
            ->add('temperature', EnumType::class, [
                'class' => Temperature::class,
                'choice_label' => static fn (Temperature $temperature): string => match ($temperature) {
                    Temperature::Cold => 'Cold',
                    Temperature::Lukewarm => 'Warm',
                    Temperature::Hot => 'Hot',
                },
                'expanded' => true,
                'required' => false,
                'placeholder' => 'Skip',
            ])
            ->add('iceLevel', EnumType::class, [
                'class' => IceLevel::class,
                'choice_label' => static fn (IceLevel $level): string => IceLevel::None === $level ? 'No ice' : $level->name,
                'expanded' => true,
                'required' => false,
                'placeholder' => 'Skip',
            ])
            ->add('photo', CatalogPhotoType::class)
            ->add('headline', TextType::class, [
                'mapped' => false,
                'required' => false,
                'constraints' => [new Assert\Length(max: 120)],
            ])
            ->add('note', TextareaType::class, ['label' => 'Tasting notes', 'required' => false]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => DrinkLog::class,
            'selected_item' => null,
        ]);
        $resolver->setRequired(['stores', 'menu_items']);
    }
}
