<?php

namespace App\Controller\Admin;

use App\Entity\Staff;
use App\Form\StaffType;
use App\Services\StaffService;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/admin')]
class StaffAdminController extends AbstractController
{
    private LoggerInterface $logger;
    private EntityManagerInterface $entityManager;
    private StaffService $staffService;

    public function __construct(
        LoggerInterface $logger, EntityManagerInterface $entityManager, StaffService $staffService
    ) {
        $this->logger = $logger;
        $this->entityManager = $entityManager;
        $this->staffService = $staffService;
    }

    #[Route('/staffs', methods: ['GET'])]
    public function index(): Response
    {
        try {
            $user = $this->getUser();
            if (!$user) {
                return $this->json(['error' => 'User not found'], Response::HTTP_UNAUTHORIZED);
            }
            $staffs = $this->entityManager->getRepository(Staff::class)->findAll();
            $dataStaffs = $this->staffService->staffDisplay($staffs);
            return $this->json($dataStaffs);
        } catch (\Throwable $th) {
            $this->logger->error('Erreur de la récupérations des salariés', [$th->getMessage()]);
            return $this->json(['error' => $th->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/staffs/{id}', methods: ['GET'])]
    public function details(int $id, Request $request): Response
    {
        try {
            $user = $this->getUser();
            if (!$user) {
                return $this->json(['error' => 'User not found'], Response::HTTP_UNAUTHORIZED);
            }
            $staffs = $this->entityManager->getRepository(Staff::class)->find($id);
            $dataStaff = $this->staffService->staffDisplay($request, $staffs);
            return $this->json($dataStaff);
        } catch (\Throwable $th) {
            $this->logger->error('Erreur de la récupérations des salariés', [$th->getMessage()]);
            return $this->json(['error' => $th->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/staffs/{id}/edit', methods: ['PATCH'])]
    public function edit(int $id, Request $request): Response
    {
        try {
            $user = $this->getUser();
            if (!$user) {
                return $this->json(['error' => 'User not found'], Response::HTTP_UNAUTHORIZED);
            }

            $staff = $this->entityManager->getRepository(Staff::class)->find($id);
            if (!$staff) {
                return $this->json(['error' => 'Staff not found'], Response::HTTP_NOT_FOUND);
            }

            $form = $this->createForm(StaffType::class, $staff);
            $data = $request->request->all();
            $form->submit($data);

            if (!$form->isSubmitted() || !$form->isValid()) {
                $errors = $this->getErrorMessages($form);
                return $this->json($errors, Response::HTTP_BAD_REQUEST);
            }

            $image = $request->files->get('picture') ?? null;
            $this->staffService->staffImage($staff, $image);

            $this->entityManager->flush();

            return $this->json(['message' => 'Le salarié a été modifié'], Response::HTTP_CREATED);
        } catch (\Throwable $th) {
            $this->logger->error('Erreur de la récupérations des salariés', [$th->getMessage()]);
            return $this->json(['error' => $th->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/staffs/{id}/image', methods: ['PATCH'])]
    public function editImage(int $id, Request $request): Response
    {
        try {
            $user = $this->getUser();
            if (!$user) {
                return $this->json(['error' => 'User not found'], Response::HTTP_UNAUTHORIZED);
            }

            $staff = $this->entityManager->getRepository(Staff::class)->find($id);
            if (!$staff) {
                return $this->json(['error' => 'Staff not found'], Response::HTTP_NOT_FOUND);
            }

            $image = $request->files->get('picture') ?? null;

            $this->staffService->staffImage($staff, $image);
            $this->entityManager->flush();

            return $this->json(['message' => 'L\'image du salarié a été modifié'], Response::HTTP_CREATED);
        } catch (\Throwable $th) {
            $this->logger->error('Erreur de la modification de l\'image d\'un salarié', [$th->getMessage()]);
            return $this->json(['error' => $th->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    private function getErrorMessages(FormInterface $form): array
    {
        $errors = [];
        foreach ($form->getErrors() as $key => $error) {
            $errors[] = $error->getMessage();
        }
        foreach ($form->all() as $child) {
            if ($child->isSubmitted() && !$child->isValid()) {
                $errors[$child->getName()] = $this->getErrorMessages($child);
            }
        }
        return $errors;
    }
}
