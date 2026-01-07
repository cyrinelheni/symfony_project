<?php

namespace App\Controller\Admin;

use App\Entity\Product;
use App\Entity\StockAlert;
use App\Repository\ProductRepository;
use App\Repository\StockAlertRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/stock')]
#[IsGranted('ROLE_ADMIN')]
class StockController extends AbstractController
{
    #[Route('/', name: 'admin_stock_index')]
    public function index(ProductRepository $productRepo, StockAlertRepository $alertRepo): Response
    {
        $lowStockProducts = $productRepo->createQueryBuilder('p')
            ->where('p.stock <= 5')
            ->orderBy('p.stock', 'ASC')
            ->getQuery()
            ->getResult();

        $activeAlerts = $alertRepo->findActiveAlerts();

        return $this->render('admin/stock/index.html.twig', [
            'lowStockProducts' => $lowStockProducts,
            'activeAlerts' => $activeAlerts,
        ]);
    }

    #[Route('/alert/{id}', name: 'admin_stock_alert_create', methods: ['POST'])]
    public function createAlert(Product $product, Request $request, EntityManagerInterface $em, StockAlertRepository $alertRepo): Response
    {
        $threshold = (int) $request->request->get('threshold', 5);
        
        // Vérifier si une alerte existe déjà
        $existingAlert = $alertRepo->findOneBy([
            'product' => $product,
            'isActive' => true
        ]);

        if (!$existingAlert) {
            $alert = new StockAlert();
            $alert->setProduct($product);
            $alert->setThreshold($threshold);
            $em->persist($alert);
            $em->flush();

            $this->addFlash('success', 'Alerte de stock créée pour ' . $product->getName());
        } else {
            $this->addFlash('warning', 'Une alerte existe déjà pour ce produit');
        }

        return $this->redirectToRoute('admin_stock_index');
    }

    #[Route('/alert/{id}/toggle', name: 'admin_stock_alert_toggle', methods: ['POST'])]
    public function toggleAlert(StockAlert $alert, EntityManagerInterface $em): Response
    {
        $alert->setActive(!$alert->isActive());
        $em->flush();

        $status = $alert->isActive() ? 'activée' : 'désactivée';
        $this->addFlash('success', 'Alerte ' . $status . ' pour ' . $alert->getProduct()->getName());

        return $this->redirectToRoute('admin_stock_index');
    }

    #[Route('/update/{id}', name: 'admin_stock_update', methods: ['POST'])]
    public function updateStock(Product $product, Request $request, EntityManagerInterface $em): Response
    {
        $newStock = (int) $request->request->get('stock', 0);
        
        if ($newStock >= 0) {
            $product->setStock($newStock);
            $em->flush();

            $this->addFlash('success', 'Stock mis à jour pour ' . $product->getName());
        } else {
            $this->addFlash('error', 'Le stock ne peut pas être négatif');
        }

        return $this->redirectToRoute('admin_stock_index');
    }
}
