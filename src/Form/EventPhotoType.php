<?php

namespace App\Form;

use App\Entity\EventPhoto;
use Symfony\Component\Asset\Packages;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Event\PreSetDataEvent;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\OptionsResolver\OptionsResolver;

/** @extends AbstractType<EventPhoto> */
final class EventPhotoType extends AbstractType
{
    public function __construct(private readonly Packages $packages)
    {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('description', TextType::class, [
            'label' => 'Description',
            'required' => false,
            'help' => 'Lue aux personnes qui ne voient pas la photo.',
        ]);

        $builder->addEventListener(FormEvents::PRE_SET_DATA, function (PreSetDataEvent $event): void {
            $photo = $event->getData();
            $filename = $photo instanceof EventPhoto ? $photo->getFilename() : null;

            $event->getForm()->add('file', FileType::class, [
                'label' => null === $filename ? 'Photo' : 'Remplacer la photo',
                'required' => null === $filename,
                'attr' => ['accept' => 'image/jpeg,image/png,image/webp'],
                'help_html' => null !== $filename,
                'help' => null === $filename
                    ? 'JPEG, PNG ou WebP, 20 Mo maximum. La photo est redimensionnée automatiquement.'
                    : \sprintf('<img src="%s" alt="" height="160">', $this->packages->getUrl('uploads/events/'.$filename)),
            ]);
        });
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => EventPhoto::class]);
    }
}
