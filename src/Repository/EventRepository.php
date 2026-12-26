<?php

namespace App\Repository;

use App\Entity\Event;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Event> */
class EventRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Event::class);
    }

    public function findActive(): ?Event
    {
        return $this->findOneBy(['active' => true], ['id' => 'DESC']);
    }

    public function deactivateOthers(Event $event): void
    {
        $this->getEntityManager()
            ->createQuery('UPDATE '.Event::class.' e SET e.active = false WHERE e.active = true AND e.id != :id')
            ->execute(['id' => $event->getId()]);
    }
}
