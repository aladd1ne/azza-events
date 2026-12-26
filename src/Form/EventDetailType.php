<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

/** @extends AbstractType<array{label: string, value: string}> */
final class EventDetailType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $constraints = [new NotBlank(), new Length(max: 120)];
        $builder
            ->add('label', TextType::class, ['label' => 'Titre', 'attr' => ['placeholder' => 'Parcours, Horaires, Stand...'], 'constraints' => $constraints])
            ->add('value', TextType::class, ['label' => 'Texte', 'attr' => ['placeholder' => '80 km et 20 km'], 'constraints' => $constraints])
        ;
    }
}
