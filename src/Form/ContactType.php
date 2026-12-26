<?php

namespace App\Form;

use App\Entity\Contact;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\IsTrue;

/** @extends AbstractType<Contact> */
final class ContactType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('firstName', TextType::class, ['label' => 'Prénom', 'attr' => ['autocomplete' => 'given-name', 'maxlength' => 100]])
            ->add('lastName', TextType::class, ['label' => 'Nom', 'attr' => ['autocomplete' => 'family-name', 'maxlength' => 100]])
            ->add('phone', TelType::class, ['label' => 'Téléphone', 'attr' => ['autocomplete' => 'tel', 'maxlength' => 20, 'pattern' => '\+?[0-9 ]{8,19}']])
            ->add('city', TextType::class, ['label' => 'Ville', 'attr' => ['autocomplete' => 'address-level2', 'maxlength' => 100]])
            ->add('email', EmailType::class, ['label' => 'E-mail (facultatif)', 'required' => false, 'attr' => ['autocomplete' => 'email', 'maxlength' => 180]])
            ->add('consent', CheckboxType::class, [
                'label' => "J'accepte qu'Azza utilise mes coordonnées pour m'envoyer ses actualités et ses offres.",
                'mapped' => false,
                'constraints' => [new IsTrue(message: 'Votre accord est nécessaire pour recevoir nos actualités.')],
            ])
            // Hidden from visitors; only bots tick it. Not a text field: browsers autofill those, even hidden.
            ->add('trap', CheckboxType::class, ['label' => false, 'mapped' => false, 'required' => false, 'attr' => ['tabindex' => -1, 'autocomplete' => 'off']])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Contact::class]);
    }
}
