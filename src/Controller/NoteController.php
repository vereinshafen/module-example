<?php

namespace Vereinshafen\Example\Controller;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Translation\TranslatableMessage;
use Symfony\Contracts\Translation\TranslatorInterface;
use Vereinshafen\Example\Entity\Note;
use Vereinshafen\Example\Form\NoteType;
use Vereinshafen\Mail\Mailer;
use Vereinshafen\Settings\Settings;

final class NoteController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ClockInterface $clock,
        private readonly Settings $settings,
        private readonly Mailer $mailer,
        private readonly TranslatorInterface $translator
    ) {
    }

    #[IsGranted('example.notes')]
    #[Route('/example/notes', name: 'example_notes', methods: ['GET', 'POST'])]
    public function notes(Request $request): Response
    {
        $form = $this->createForm(NoteType::class)->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $text = $form->get('text')->getData();
            $this->entityManager->persist(new Note($text, $this->clock->now()));
            $this->entityManager->flush();
            $this->addFlash('success', new TranslatableMessage('note.added', domain: 'example'));

            $recipient = $this->settings->get('example.recipient');
            if ($recipient !== null) {
                $subject = $this->translator->trans('mail.subject', domain: 'example');
                $result = $this->mailer->send($recipient, $subject, $text);
                $this->addFlash($result->sent ? 'success' : 'danger', $result->message);
            }

            return $this->redirectToRoute('example_notes');
        }

        return $this->render('@ExampleModule/note/index.html.twig', [
            'form' => $form,
            'notes' => $this->entityManager->getRepository(Note::class)->findBy([], ['createdAt' => 'DESC'])
        ]);
    }
}
