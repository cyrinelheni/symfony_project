<?php

namespace App\Controller\Admin;

use App\Repository\OrderRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/orders')]
#[IsGranted('ROLE_ADMIN')]
class OrderController extends AbstractController
{
    #[Route('/', name: 'admin_orders', methods: ['GET'])]
    public function index(OrderRepository $repo): Response
    {
        $orders = $repo->findBy([], ['createdAt' => 'DESC']);

        return $this->render('admin/orders/index.html.twig', [
            'orders' => $orders,
        ]);
    }

    #[Route('/{id}', name: 'admin_orders_show', methods: ['GET'])]
    public function show(int $id, OrderRepository $repo, EntityManagerInterface $em): Response
    {
        $order = $repo->find($id);
        if (!$order) {
            throw $this->createNotFoundException('Commande introuvable');
        }

        return $this->render('admin/orders/show.html.twig', [
            'order' => $order,
        ]);
    }

    #[Route('/{id}/status', name: 'admin_orders_status', methods: ['POST'])]
    public function updateStatus(int $id, Request $request, OrderRepository $repo, EntityManagerInterface $em): Response
    {
        $order = $repo->find($id);
        if (!$order) {
            throw $this->createNotFoundException('Commande introuvable');
        }

        $status = $request->request->get('status');
        if (in_array($status, array_values(\App\Entity\Order::getStatusChoices()))) {
            $order->setStatus($status);
            $em->flush();
            
            $this->addFlash('success', 'Statut de la commande mis à jour avec succès.');
        } else {
            $this->addFlash('error', 'Statut invalide.');
        }

        return $this->redirectToRoute('admin_orders_show', ['id' => $id]);
    }
}