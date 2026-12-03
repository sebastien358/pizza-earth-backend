<?php

namespace App\Controller\User;

use App\Entity\Staff;
use App\Services\StaffService;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/user')]
class StaffController extends AbstractController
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

    #[Route('/staffs')]
    public function index(Request $request): Response
    {
        try {
            $user = $this->getUser();
            if (!$user) {
                return $this->json(['error' => 'User not found'], Response::HTTP_UNAUTHORIZED);
            }
            $staffs = $this->entityManager->getRepository(Staff::class)->findAvailableStaffs();
            $dataStaffs = $this->staffService->staffDisplay($request, $staffs);
            return $this->json($dataStaffs,Response::HTTP_OK);
        } catch (\Throwable $th) {
            $this->logger->error('Erreur de la récupérations des salariés', [$th->getMessage()]);
            return $this->json(['error' => $th->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
