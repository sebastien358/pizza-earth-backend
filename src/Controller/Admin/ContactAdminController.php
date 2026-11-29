<?php

namespace App\Controller\Admin;

use App\Repository\ContactRepository;
use App\Services\ContactService;
use Doctrine\ORM\EntityManagerInterface;

use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Serializer\SerializerInterface;

#[Route('/api/admin')]
#[IsGranted('ROLE_ADMIN')]
class ContactAdminController extends AbstractController
{
    private LoggerInterface $logger;
    private EntityManagerInterface $entityManager;
    private ContactRepository $contactRepository;
    private ContactService $contactService;

    public function __construct(
        LoggerInterface $logger, EntityManagerInterface $entityManager,
        ContactRepository $contactRepository, ContactService $contactService
    ) {
        $this->logger = $logger;
        $this->entityManager = $entityManager;
        $this->contactRepository = $contactRepository;
        $this->contactService = $contactService;
    }

    #[Route('/contacts', methods: ['GET'])]
    public function index(#[MapQueryParameter('current')] int $current = 1, #[MapQueryParameter('limit')] int $limit = 4): Response
    {
        try {
            $user = $this->getUser();
            if (!$user) {
                return $this->json(['error' => 'Utilisateur introuvable'],  Response::HTTP_UNAUTHORIZED);
            }

            if ($current < 1) $current = 1;
            if ($limit <= 0) $limit = 4;

            $contacts = $this->contactRepository->findAllContactsAdmin($current, $limit);

            $dataContacts = $this->contactService->contactDisplay($contacts);
            $countContacts = $this->contactRepository->countContacts();

            return $this->json([
                'contacts' => $dataContacts,
                'count' => (int) $countContacts,
                'pages' => (int) ceil($countContacts / $limit)
            ], Response::HTTP_OK);

        } catch (\Throwable $e) {
            $this->logger->error('Erreur de la récupération des contacs', [$e->getMessage()]);
            return $this->json(['error' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/contacts/search', methods: ['GET'])]
    public function search(#[MapQueryParameter('search')] string $search = ""): Response
    {
        try {
            $user = $this->getUser();
            if (!$user) {
                return $this->json(['error' => 'Utilisateur introuvable'],  Response::HTTP_UNAUTHORIZED);
            }
            $contacts = $this->contactRepository->searchContactsAdmin($search);
            $dataContacts = $this->contactService->contactDisplay($contacts);
            return $this->json($dataContacts, Response::HTTP_OK);
        } catch (\Throwable $e) {
            $this->logger->error('Erreur de la récupération des contacs', [$e->getMessage()]);
            return $this->json(['error' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/contacts/{id}/delete', methods: ['DELETE'])]
    public function delete(int $id): Response
    {
        try {
            $user = $this->getUser();
            if (!$user) {
                return $this->json(['error' => 'Utilisateur introuvable'],  Response::HTTP_UNAUTHORIZED);
            }
            $contact = $this->contactRepository->find($id);
            if (!$contact) {
                return $this->json(['error' => 'Contact introuvable'], Response::HTTP_NOT_FOUND);
            }
            $this->entityManager->remove($contact);
            $this->entityManager->flush();
            return $this->json(['message' => 'Le contact a été supprimé'], Response::HTTP_OK);
        } catch (\Throwable $e) {
            $this->logger->error('Erreur de la suppression d\'un contact', [$e->getMessage()]);
            return $this->json(['error' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
