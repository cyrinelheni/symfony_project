<?php

namespace App\Controller;

use App\Repository\ProductRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class CartController extends AbstractController
{
    #[Route('/panier', name: 'cart_show')]
    public function show(Request $request, ProductRepository $productRepo): Response
    {
        $session = $request->getSession();
        $cart = $session->get('cart', []);

        $items = [];
        $total = 0.0;

        if (!empty($cart)) {
            $ids = array_map('intval', array_keys($cart));
            $products = $productRepo->findBy(['id' => $ids]);
            foreach ($products as $product) {
                $id = $product->getId();
                $qty = isset($cart[$id]) ? $cart[$id] : (isset($cart[(string) $id]) ? $cart[(string) $id] : 0);
                $subtotal = floatval($product->getPrice()) * $qty;
                $items[] = [
                    'product' => $product,
                    'quantity' => $qty,
                    'subtotal' => $subtotal,
                ];
                $total += $subtotal;
            }
        }

        return $this->render('cart/show.html.twig', [
            'items' => $items,
            'total' => $total,
        ]);
    }

    #[Route('/cart/add', name: 'cart_add', methods: ['POST'])]
    public function add(Request $request, ProductRepository $productRepository): Response
    {
        $productId = $request->request->get('product_id');
        $quantity = $request->request->get('quantity', 1);

        // Vérifier si l'utilisateur est connecté
        if (!$this->getUser()) {
            // Sauvegarder les données du panier en session pour après connexion
            $session = $request->getSession();
            $pendingCart = $session->get('pending_cart', []);
            $pendingCart[] = [
                'product_id' => $productId,
                'quantity' => $quantity
            ];
            $session->set('pending_cart', $pendingCart);
            
            $session->getFlashBag()->add('info', 'Veuillez vous connecter pour ajouter des produits au panier.');
            return $this->redirectToRoute('app_login');
        }

        $product = $productRepository->find($productId);
        if (!$product) {
            throw $this->createNotFoundException('Produit non trouvé.');
        }

        $session = $request->getSession();
        $cart = $session->get('cart', []);

        if (isset($cart[$productId])) {
            $cart[$productId] += $quantity;
        } else {
            $cart[$productId] = $quantity;
        }

        $session->set('cart', $cart);

        $session->getFlashBag()->add('success', 'Produit ajouté au panier avec succès !');
        return $this->redirectToRoute('cart_show');
    }

    #[Route('/panier/supprimer/{id}', name: 'cart_remove', methods: ['POST'])]
    public function remove(int $id, Request $request)
    {
        $session = $request->getSession();
        $cart = $session->get('cart', []);

        // Vérifier si c'est une mise à jour de quantité ou une suppression
        $quantity = $request->request->get('quantity');
        
        if ($quantity !== null && $quantity > 0) {
            // Mise à jour de la quantité
            $cart[$id] = intval($quantity);
            $session->set('cart', $cart);
            $session->getFlashBag()->add('success', 'Quantité mise à jour.');
        } else {
            // Suppression du produit
            if (isset($cart[$id])) {
                unset($cart[$id]);
                $session->set('cart', $cart);
                $session->getFlashBag()->add('success', 'Produit supprimé du panier.');
            }
        }

        return $this->redirectToRoute('cart_show');
    }
}
