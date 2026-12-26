<?php

namespace App\Controller\Admin;

use App\Entity\Event;
use App\Form\EventDetailType;
use App\Form\EventPhotoType;
use App\Repository\EventRepository;
use App\Security\Voter\EventVoter;
use App\Service\EventPhotoStorage;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\CollectionField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateField;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/** @extends AbstractCrudController<Event> */
final class EventCrudController extends AbstractCrudController
{
    public function __construct(
        private readonly EventRepository $events,
        private readonly EventPhotoStorage $photoStorage,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return Event::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('événement')
            ->setEntityLabelInPlural('Événements')
            ->setPageTitle(Crud::PAGE_NEW, 'Créer un événement')
            ->setPageTitle(Crud::PAGE_EDIT, "Modifier l'événement")
            ->setDefaultSort(['startsOn' => 'DESC']);
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions->setPermissions([
            Action::INDEX => EventVoter::MANAGE,
            Action::DETAIL => EventVoter::MANAGE,
            Action::NEW => EventVoter::MANAGE,
            Action::EDIT => EventVoter::MANAGE,
            Action::DELETE => EventVoter::DELETE,
            Action::BATCH_DELETE => EventVoter::DELETE,
        ]);
    }

    public function configureFields(string $pageName): iterable
    {
        yield FormField::addFieldset('Événement');
        yield TextField::new('name', 'Nom')->setColumns(8);
        yield BooleanField::new('active', 'Affiché sur le site')->setColumns(4)
            ->setHelp("Un seul événement est affiché à la fois : l'activer désactive les autres.");
        yield DateField::new('startsOn', 'Date de début')->setColumns(4);
        yield DateField::new('endsOn', 'Date de fin')->setColumns(4)->setHelp("Laissez vide si l'événement dure un jour.");
        yield TextField::new('location', 'Lieu')->setColumns(4);
        yield TextField::new('summary', 'Phrase de présentation')->hideOnIndex()->setColumns(12);

        yield FormField::addFieldset('Informations pratiques')
            ->setHelp('Ajoutez ce qui est propre à cet événement : parcours, horaires, numéro de stand...');
        yield CollectionField::new('details', 'Informations')->onlyOnForms()->setColumns(12)->setRequired(false)
            ->setEntryType(EventDetailType::class)->setEntryIsComplex()
            ->setEntryToStringMethod(static fn (mixed $detail): string => \is_array($detail) ? $detail['label'] ?? '' : '');

        yield FormField::addFieldset('Galerie');
        yield CollectionField::new('photos', 'Photos')->onlyOnForms()->setColumns(12)
            ->setEntryType(EventPhotoType::class)->setEntryIsComplex()
            ->setFormTypeOption('by_reference', false);
    }

    public function persistEntity(EntityManagerInterface $entityManager, object $entityInstance): void
    {
        $this->storePhotos($entityInstance);
        parent::persistEntity($entityManager, $entityInstance);
        $this->keepSingleActiveEvent($entityInstance);
    }

    public function updateEntity(EntityManagerInterface $entityManager, object $entityInstance): void
    {
        $this->storePhotos($entityInstance);
        parent::updateEntity($entityManager, $entityInstance);
        $this->keepSingleActiveEvent($entityInstance);
    }

    private function storePhotos(Event $event): void
    {
        foreach ($event->getPhotos() as $photo) {
            $this->photoStorage->store($photo);
        }
    }

    private function keepSingleActiveEvent(Event $event): void
    {
        if ($event->isActive()) {
            $this->events->deactivateOthers($event);
        }
    }
}
