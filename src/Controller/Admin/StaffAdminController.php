<?php

namespace App\Controller\Admin;

use App\Entity\Picture;
use App\Entity\Staff;
use App\Form\StaffType;
use App\Services\StaffService;
use App\Services\UploadFileService;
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
    private UploadFileService $uploadFileService;

    public function __construct(
        LoggerInterface $logger, EntityManagerInterface $entityManager, StaffService $staffService, UploadFileService $uploadFileService
    ) {
        $this->logger = $logger;
        $this->entityManager = $entityManager;
        $this->staffService = $staffService;
        $this->uploadFileService = $uploadFileService;
    }

    #[Route('/staffs', methods: ['GET'])]
    public function index(Request $request): Response
    {
        try {
            $user = $this->getUser();
            if (!$user) {
                return $this->json(['error' => 'User not found'], Response::HTTP_UNAUTHORIZED);
            }
            $staffs = $this->entityManager->getRepository(Staff::class)->findAllStaffs();
            $dataStaffs = $this->staffService->staffDisplay($request, $staffs);
            return $this->json($dataStaffs, Response::HTTP_OK);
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
            if (!$staffs) {
                return $this->json(['error' => 'Staff not found'], Response::HTTP_NOT_FOUND);
            }
            $dataStaff = $this->staffService->staffDisplay($request, $staffs);
            return $this->json($dataStaff, Response::HTTP_OK);
        } catch (\Throwable $th) {
            $this->logger->error('Erreur de la récupérations des salariés', [$th->getMessage()]);
            return $this->json(['error' => $th->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/staffs/{id}/toggle', methods: ['GET'])]
    public function toggle(int $id, Request $request): Response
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

            $staff->setIsAvailable(!$staff->getIsAvailable());
            $this->entityManager->flush();

            return $this->json(['isAvailable' => $staff->getIsAvailable()], Response::HTTP_OK);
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

    #[Route('/staffs/{id}/delete', methods: ['DELETE'])]
    public function delete(int $id): Response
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

            $image = $staff->getPictures()->first();
            $this->uploadFileService->deleteImageElem($image);

            $this->entityManager->remove($staff);
            $this->entityManager->flush();

            return $this->json(['message' => 'Le salarié a été supprimé'], Response::HTTP_OK);
        } catch (\Throwable $th) {
            $this->logger->error('Erreur de la récupérations des salariés', [$th->getMessage()]);
            return $this->json(['error' => $th->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/staffs/{id}/image/delete', methods: ['DELETE'])]
    public function deleteImg(int $id): Response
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

            $image = $staff->getPictures()->first();
            $this->uploadFileService->deleteImage($image);

            $this->entityManager->flush();

            return $this->json(['message' => 'L\'image du salarié a supprimé'], Response::HTTP_OK);
        } catch (\Throwable $th) {
            $this->logger->error('Erreur de la suppression de l\'image d\'un salarié', [$th->getMessage()]);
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
