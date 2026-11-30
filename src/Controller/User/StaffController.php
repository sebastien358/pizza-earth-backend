<?php

namespace App\Controller\User;

use App\Entity\Staff;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\SerializerInterface;

#[Route('/api/user')]
class StaffController extends AbstractController
{
    private EntityManagerInterface $entityManager;
    private LoggerInterface $logger;

    public function __construct(EntityManagerInterface $entityManager, LoggerInterface $logger)
    {
        $this->entityManager = $entityManager;
        $this->logger = $logger;
    }

    #[Route('/staffs')]
    public function index(SerializerInterface $serializer): Response
    {
        try {
            $staffs = $this->entityManager->getRepository(Staff::class)->findAll();
            $dataStaffs = $serializer->normalize($staffs, 'json', ['groups' => ['staffs'], 'circular_reference_handler' => function ($object) {
                return $object->getId();
                }
            ]);
            return $this->json($dataStaffs);
        } catch (\Throwable $th) {
            $this->logger->error('Erreur de la récupérations des salariés', [$th->getMessage()]);
            return $this->json(['error' => $th->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
