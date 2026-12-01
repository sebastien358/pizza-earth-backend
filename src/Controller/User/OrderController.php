<?php

namespace App\Controller\User;

use App\Entity\Order;
use App\Entity\OrderItem;
use App\Entity\Product;
use App\Entity\SlotHold;
use App\Entity\Staff;
use App\Enum\OrderStatus;
use App\Services\MailerProvider;
use App\Services\OrderService;
use DateTimeImmutable;
use DateTimeZone;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Event\RuntimeException;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/user')]
#[IsGranted('ROLE_USER')]
class OrderController extends AbstractController
{
    private EntityManagerInterface $entityManager;
    private OrderService $orderService;
    private LoggerInterface $logger;
    private MailerProvider $mailerProvider;

    public function __construct(EntityManagerInterface $entityManager, OrderService $orderService, LoggerInterface $logger, MailerProvider $mailerProvider)
    {
        $this->entityManager = $entityManager;
        $this->orderService = $orderService;
        $this->logger = $logger;
        $this->mailerProvider = $mailerProvider;
    }

    #[Route('/orders', methods: ['GET'])]
    public function index(#[MapQueryParameter] int $current = 1, #[MapQueryParameter] int $limit = 4): Response
    {
        try {
            $user = $this->getUser();
            if (!$user) {
                return $this->json(['erreur' => 'Utilisateur introuvable'], Response::HTTP_UNAUTHORIZED);
            }

            if ($current < 1) $current = 1;
            if ($limit <= 0) $limit = 2;

            $orders = $this->entityManager->getRepository(Order::class)->findAllUserOrders($user, $current, $limit);
            $dataOrders = $this->orderService->ordersDisplay($orders);

            $countOrders = $this->entityManager->getRepository(Order::class)->countOrderUser($user);

            return $this->json([
                'orders' =>  $dataOrders,
                'count' => (int) $countOrders,
                'pages' => (int) ceil($countOrders / $limit)
            ], Response::HTTP_OK);

        } catch (\Throwable $e) {
            $this->logger->error('Erreur de la récupération des commandes: ', [$e->getMessage()]);
            return $this->json(['erreur' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/orders/hold/slots', methods: ['POST'])]
    public function hold(Request $request): Response
    {
        try {
            $data = json_decode($request->getContent(), true, 512, JSON_THROW_ON_ERROR);

            $startAt = $data['startAt'] ?? null;
            $staffId = $data['staffId'] ?? null;

            if (empty($startAt)) {
                return $this->json(['error' => 'Le créneau est introuvable'], Response::HTTP_BAD_REQUEST);
            }

            $staff = $this->entityManager->getRepository(Staff::class)->find($staffId);
            if (!$staff) {
                return $this->json(['erreur' => 'Salarié introuvable'], Response::HTTP_NOT_FOUND);
            }

            $tuUtc = new DateTimeZone('UTC');

            $startAtUtc = (new DateTimeImmutable($data['startAt']))->setTimezone($tuUtc);
            $endAtUtc = $startAtUtc->modify("+30 minutes");

            $this->entityManager->wrapInTransaction(function () use ($startAtUtc, $endAtUtc, $staff) {
                $existing = $this->entityManager->getRepository(SlotHold::class)->findActiveHold(
                    $startAtUtc,
                    $endAtUtc,
                    $staff
                );

                if ($existing) {
                    throw new \RuntimeException('ALREADY_HELD');
                }

                $expirestAt = new DateTimeImmutable('+10 minutes', new DateTimeZone('UTC'));

                $slotHold = new SlotHold();
                $slotHold->setStartAt($startAtUtc);
                $slotHold->setEndAt($endAtUtc);
                $slotHold->setExpiresAt($expirestAt);
                $slotHold->setStaff($staff);

                $this->entityManager->persist($slotHold);
                $this->entityManager->flush();
            });

            return $this->json(['success' => true], Response::HTTP_CREATED);
        } catch (\RuntimeException $e) {

            if ($e->getMessage() === 'ALREADY_HELD') {
                return $this->json([
                    'type' => 'ALREADY_HELD',
                    'message' => 'Créneau déjà réservé'
                ], Response::HTTP_CONFLICT);
            }

            throw $e;
        }
    }

    #[Route('/orders/slots', methods: ['GET'])]
    public function slots(#[MapQueryParameter('date')] string $date = "", #[MapQueryParameter('staffId')] int $staffId = 0): Response
    {
        $this->entityManager->getRepository(SlotHold::class)->deleteExpired();

        if (empty($date) || empty($staffId)) {
            return $this->json([]);
        }

        $staff = $this->entityManager->getRepository(Staff::class)->find($staffId);
        if (!$staff) {
            return $this->json(['erreur' => 'Salarié introuvable'], Response::HTTP_NOT_FOUND);
        }

        $tzParis = new DateTimeZone('Europe/Paris');
        $tzUtc = new DateTimeZone('UTC');

        $nowParis = new DateTimeImmutable('now', $tzParis);

        $selectedDate = new DateTimeImmutable($date, $tzParis);

        $isToday = $selectedDate->format('Y-m-d') === $nowParis->format('Y-m-d');

        $dayStartParis = new DateTimeImmutable("$date 11:30:00", $tzParis);
        $dayEndParis = new DateTimeImmutable("$date 22:00:00", $tzParis);

        $pauseStart = new DateTimeImmutable("$date 15:00:00", $tzParis);
        $pauseEnd = new DateTimeImmutable("$date 18:00:00", $tzParis);

        $orders = $this->entityManager->getRepository(Order::class)->findForSlotsDay(
            $dayStartParis->setTimezone($tzUtc),
            $dayEndParis->setTimezone($tzUtc)
        );

        $slots = [];

        $holds = $this->entityManager->getRepository(SlotHold::class)->findActiveHoldsForDay(
            $dayStartParis->setTimezone($tzUtc),
            $dayEndParis->setTimezone($tzUtc),
            $staff
        );

        for ($slotStartParis = $dayStartParis; $slotStartParis < $dayEndParis; $slotStartParis = $slotStartParis->modify('+30 minutes')) {

            if ($isToday && $slotStartParis < $nowParis) continue;

            if ($slotStartParis >= $pauseStart && $slotStartParis < $pauseEnd) continue;

            $slotEndParis = $slotStartParis->modify("+30 minutes");

            if ($slotStartParis < $pauseEnd && $slotEndParis > $pauseStart) continue;

            if ($slotEndParis > $dayEndParis) continue;

            $slotStartUtc = $slotStartParis->setTimezone($tzUtc);
            $slotEndUtc = $slotEndParis->setTimezone($tzUtc);

            foreach ($holds as $hold) {
                if ($slotStartUtc < $hold->getEndAt() && $slotEndUtc > $hold->getStartAt()) {
                    continue 2;
                }
            }

            foreach ($orders as $order) {
                if ($slotStartUtc < $order->getEndAt() && $slotEndUtc > $order->getStartAt()) {
                    continue 2;
                }
            }

            $slots[] = [
                'start' => $slotStartParis->format('c'),
                'label' => $slotStartParis->format('H:i'),
            ];
        }

        return $this->json($slots, Response::HTTP_OK);
    }

    #[Route('/orders/new', methods: ['POST'])]
    public function new(Request $request): Response
    {
        try {
            $user = $this->getUser();
            if (!$user) {
                return $this->json(['erreur' => 'Utilisateur introuvable'], Response::HTTP_UNAUTHORIZED);
            }

            $data = json_decode($request->getContent(), true, 512, JSON_THROW_ON_ERROR);

            $formData = $data['data'] ?? [];
            $itemsData = $data['items'] ?? [];

            $order = new Order();

            $startAt = new DateTimeImmutable($formData['startAt'] ?? 'now');
            $endAt = $startAt->modify('+30 minutes');

            $order->setUser($user);
            $order->setStartAt($startAt);
            $order->setEndAt($endAt);
            $order->setName($formData['name'] ?? '');
            $order->setEmail($formData['email'] ?? '');
            $order->setPhone($formData['phone'] ?? '');
            $order->setDeliveryMode($formData['deliveryMode'] ?? 'delivery');
            $order->setAddress($formData['address'] ?? null);
            $order->setComplementAddress($formData['complementAddress'] ?? null);
            $order->setPostalCode($formData['postalCode'] ?? null);
            $order->setCity($formData['city'] ?? null);
            $order->setDeliveryInstructions($formData['deliveryInstructions'] ?? null);
            $order->setPaymentIntentId($formData['payment_intent_id'] ?? null);

            $total = 0;
            foreach ($itemsData as $item) {
                $product = $this->entityManager->getRepository(Product::class)->find($item['productId']);
                if (!$product) {
                    return $this->json(['erreur' => 'Produit introuvable'], Response::HTTP_NOT_FOUND);
                }

                $orderItem = new OrderItem();
                $orderItem->setProduct($product);
                $orderItem->setQuantity($item['quantity']);
                $orderItem->setPrice((float) $product->getPrice());

                $order->addOrderItem($orderItem);

                $total += $item['quantity'] * (float) $product->getPrice();
            }

            $deliveryPrice = ($formData['deliveryMode'] ?? 'delivery') === 'delivery' ? 3.90 : 0;
            $totalPayment = $total + $deliveryPrice;

            $order->setTotal($totalPayment);
            $order->setStatus(OrderStatus::PENDING);

            $this->entityManager->persist($order);
            $this->entityManager->flush();

            $this->mailerProvider->orderEmailPizzeria($order);
            $this->mailerProvider->orderEmailClient($order);

            return $this->json(['message' => 'La commande a été validée'], Response::HTTP_CREATED);
        } catch (\Throwable $e) {
            $this->logger->error('Erreur de la commande : ', [$e->getMessage()]);
            return $this->json(['erreur' => 'Erreur de la commande'], Response::HTTP_INTERNAL_SERVER_ERROR);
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
