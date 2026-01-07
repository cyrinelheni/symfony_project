<?php

namespace App\Controller;

use App\Repository\ProductRepository;
use App\Repository\OrderRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin')]
#[IsGranted('ROLE_ADMIN')]
class AdminController extends AbstractController
{
    #[Route('/dashboard', name: 'app_admin_dashboard')]
    public function dashboard(ProductRepository $productRepository, \App\Repository\OrderRepository $orderRepository): Response
    {
        $products = $productRepository->findAll();
        
        // Utiliser QueryBuilder pour éviter les conflits avec le mot-clé "order"
        $orders = $orderRepository->createQueryBuilder('o')
            ->orderBy('o.createdAt', 'DESC')
            ->getQuery()
            ->getResult();

        $stats = [
            'total_products' => count($products),
            'total_orders' => count($orders),
            'total_revenue' => array_reduce($orders, fn($carry, $o) => $carry + floatval($o->getTotal()), 0.0),
        ];

        return $this->render('admin/dashboard.html.twig', [
            'stats' => $stats,
            'recent_orders' => array_slice($orders, 0, 5),
        ]);
    }
}

