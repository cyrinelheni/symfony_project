<?php

namespace App\Controller;

use App\Entity\Order;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class ProfileController extends AbstractController
{
    #[Route('/profile', name: 'app_profile')]
    #[IsGranted('ROLE_USER')]
    public function index(EntityManagerInterface $entityManager): Response
    {
        $user = $this->getUser();
        
        // Récupérer les commandes du client (par email pour compatibilité et par customer pour les nouvelles commandes)
        $ordersByEmail = $entityManager->getRepository(Order::class)
            ->findBy(['customerEmail' => $user->getEmail()], ['createdAt' => 'DESC']);
        
        $ordersByCustomer = [];
        if ($user instanceof \App\Entity\Customer) {
            $ordersByCustomer = $entityManager->getRepository(Order::class)
                ->findBy(['customer' => $user], ['createdAt' => 'DESC']);
        }
        
        // Fusionner et dédoublonner les commandes
        $allOrders = array_merge($ordersByEmail, $ordersByCustomer);
        $orders = [];
        foreach ($allOrders as $order) {
            if (!in_array($order, $orders)) {
                $orders[] = $order;
            }
        }

        return $this->render('profile/index.html.twig', [
            'user' => $user,
            'orders' => $orders,
        ]);
    }

    #[Route('/profile/orders/{id}', name: 'app_profile_order_show')]
    #[IsGranted('ROLE_USER')]
    public function showOrder(Order $order, EntityManagerInterface $entityManager): Response
    {
        $user = $this->getUser();
        
        // Vérifier que la commande appartient bien à l'utilisateur connecté
        if ($order->getCustomerEmail() !== $user->getEmail() && $order->getCustomer() !== $user) {
            throw $this->createAccessDeniedException('Vous n\'êtes pas autorisé à voir cette commande.');
        }

        return $this->render('profile/order_show.html.twig', [
            'order' => $order,
        ]);
    }
}
