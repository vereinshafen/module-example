<?php

namespace Vereinshafen\Example;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;
use Vereinshafen\Core\File\FileDownload;
use Vereinshafen\Core\File\FileStorage;
use Vereinshafen\Core\File\FileUnavailableException;

/** The page /example: a form for a new note above the list of all notes. */
#[IsGranted(ExampleModule::USE)]
final class NoteController extends AbstractController
{
    #[Route('', name: 'example_index', methods: ['GET', 'POST'])]
    public function index(Request $request, EntityManagerInterface $entityManager, TranslatorInterface $translator, FileStorage $storage): Response
    {
        $form = $this->createForm(NoteType::class);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            /** @var array{text: string, file: ?UploadedFile} $data */
            $data = $form->getData();
            $upload = $data['file'];
            $entityManager->persist(new Note($data['text'], $upload instanceof UploadedFile ? $storage->store('example', $upload) : null));
            $entityManager->flush();
            $this->addFlash('success', $translator->trans('note.saved', [], 'example'));

            return $this->redirectToRoute('example_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('@Example/index.html.twig', ['form' => $form], new Response(null, $form->isSubmitted() ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK));
    }

    #[Route('/file/{id}', name: 'example_file', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function download(int $id, EntityManagerInterface $entityManager, FileDownload $download): Response
    {
        $file = $entityManager->find(Note::class, $id)?->getFile();
        if ($file === null) {
            throw $this->createNotFoundException();
        }
        try {
            return $download->response((int) $file->getId(), 'example');
        } catch (FileUnavailableException) {
            throw $this->createNotFoundException();
        }
    }
}
