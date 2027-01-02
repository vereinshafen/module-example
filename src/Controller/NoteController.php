<?php

namespace Vereinshafen\Example\Controller;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Translation\TranslatableMessage;
use Symfony\Contracts\Translation\TranslatorInterface;
use Vereinshafen\Access\UserAreas;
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
        private readonly TranslatorInterface $translator,
        private readonly UserAreas $userAreas
    ) {
    }

    #[IsGranted('example.notes')]
    #[Route('/example/notes', name: 'example_notes', methods: ['GET', 'POST'])]
    public function notes(Request $request): Response
    {
        $areas = $this->userAreas->active('example.notes');
        $form = $areas === []
            ? null
            : $this->createForm(NoteType::class, null, ['areas' => $areas])->handleRequest($request);
        if ($form !== null && $form->isSubmitted() && $form->isValid()) {
            $text = $form->get('text')->getData();
            $this->entityManager->persist(new Note($form->get('area')->getData(), $text, $this->clock->now()));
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
            'notes' => $this->entityManager->getRepository(Note::class)->findBy(
                ['area' => $this->userAreas->all('example.notes')],
                ['createdAt' => 'DESC']
            )
        ]);
    }

    #[IsGranted('example.notes', subject: 'note')]
    #[Route('/example/notes/{id}/delete', name: 'example_notes_delete', requirements: ['id' => '\d+'], methods: 'POST')]
    public function delete(Note $note, Request $request): RedirectResponse
    {
        if (!$this->isCsrfTokenValid('submit', $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', new TranslatableMessage('note.delete.refused', domain: 'example'));

            return $this->redirectToRoute('example_notes');
        }
        $this->entityManager->remove($note);
        $this->entityManager->flush();
        $this->addFlash('success', new TranslatableMessage('note.deleted', domain: 'example'));

        return $this->redirectToRoute('example_notes');
    }
}
