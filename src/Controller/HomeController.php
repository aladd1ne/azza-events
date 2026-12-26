<?php

namespace App\Controller;

use App\Entity\Contact;
use App\Form\ContactType;
use App\Repository\EventRepository;
use App\Security\ContactFormGuard;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home', methods: ['GET', 'POST'])]
    public function index(Request $request, EventRepository $events, EntityManagerInterface $entityManager, ContactFormGuard $guard): Response
    {
        $event = $events->findActive();
        $contact = new Contact();
        $form = $this->createForm(ContactType::class, $contact, [
            'action' => $this->generateUrl('app_home', ['_fragment' => 'inscription']),
        ]);
        $form->handleRequest($request);

        $response = new Response();
        if ($form->isSubmitted() && null !== $refusal = $guard->check($request)) {
            [$status, $message] = $refusal;
            $form->addError(new FormError($message));
            $response->setStatusCode($status);
        }

        if ($form->isSubmitted() && $form->isValid()) {
            // Bots get the same answer as everyone else, but are not saved.
            if (null === $form->get('website')->getData()) {
                $contact->setEvent($event);
                $entityManager->persist($contact);
                $entityManager->flush();
            }
            $this->addFlash('success', 'Merci, vos coordonnées sont enregistrées. À très bientôt !');

            return $this->redirectToRoute('app_home', ['_fragment' => 'inscription'], Response::HTTP_SEE_OTHER);
        }

        return $this->render('home/index.html.twig', [
            'event' => $event,
            'form' => $form,
            'guard_field' => ContactFormGuard::FIELD,
            'guard_token' => $guard->createToken(),
        ], $response);
    }
}
