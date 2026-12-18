<?php

namespace App\Controller;

use App\Entity\Message;
use App\Entity\User;
use App\Form\MessageType;
use App\Repository\MessageRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/messages')]
#[IsGranted('ROLE_USER')]
class MessageController extends AbstractController
{
    #[Route('', name: 'app_messages', methods: ['GET'])]
    public function index(#[CurrentUser] User $user, Request $request, MessageRepository $messages): Response
    {
        $boite = 'envoyes' === $request->query->get('boite') ? 'envoyes' : 'recus';
        $liste = 'envoyes' === $boite ? $messages->findEnvoyes($user) : $messages->findRecus($user);
        if ('recus' === $boite) {
            // Messages vus : le badge de l'en-tête disparaît, les nouveaux restent surlignés cette fois-ci.
            $messages->marquerTousLus($user);
        }

        return $this->render('message/index.html.twig', [
            'boite' => $boite,
            'messages' => $liste,
        ]);
    }

    #[Route('/nouveau', name: 'app_message_new', methods: ['GET', 'POST'])]
    public function nouveau(#[CurrentUser] User $user, Request $request, UserRepository $users, EntityManagerInterface $em): Response
    {
        $message = new Message($user);
        $destinataire = $users->find($request->query->getInt('a'));
        if (null !== $destinataire && $destinataire !== $user) {
            $message->setDestinataire($destinataire);
        }
        if ($request->query->has('sujet')) {
            $message->setSujet(mb_substr((string) $request->query->get('sujet'), 0, 150));
        }

        $form = $this->createForm(MessageType::class, $message, ['expediteur' => $user]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($message);
            $em->flush();
            $this->addFlash('success', 'Message envoyé à '.$message->getDestinataire()->getNomComplet().'.');

            return $this->redirectToRoute('app_messages', ['boite' => 'envoyes']);
        }

        return $this->render('message/nouveau.html.twig', ['form' => $form]);
    }

    #[Route('/{id}', name: 'app_message_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Message $message, #[CurrentUser] User $user, EntityManagerInterface $em): Response
    {
        if ($message->getExpediteur() !== $user && $message->getDestinataire() !== $user) {
            throw $this->createNotFoundException();
        }
        if ($message->getDestinataire() === $user && !$message->isLu()) {
            $message->marquerLu();
            $em->flush();
        }

        return $this->render('message/show.html.twig', ['message' => $message]);
    }
}
