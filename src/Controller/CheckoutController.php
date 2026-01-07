<?php

namespace App\Controller;

use App\Entity\Order;
use App\Entity\OrderItem;
use App\Repository\ProductRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class CheckoutController extends AbstractController
{
    #[Route('/checkout', name: 'checkout_index', methods: ['GET', 'POST'])]
    public function index(Request $request, ProductRepository $productRepo, EntityManagerInterface $em): Response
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
                $items[] = ['product' => $product, 'quantity' => $qty, 'subtotal' => $subtotal];
                $total += $subtotal;
            }
        }

        if ($request->isMethod('POST')) {
            // simple validation
            $name = trim($request->request->get('name', ''));
            $email = trim($request->request->get('email', ''));
            $address = trim($request->request->get('address', ''));

            if (!$name || !$email || !$address || empty($items)) {
                $this->addFlash('danger', 'Merci de remplir tous les champs et d\'avoir un panier non vide.');
                return $this->redirectToRoute('checkout_index');
            }

            $order = new Order();
            $order->setCustomerName($name);
            $order->setCustomerEmail($email);
            $order->setCustomerAddress($address);
            $order->setTotal(number_format($total, 2, '.', ''));
            $order->setStatus(Order::STATUS_PENDING); // En attente de confirmation admin
            
            // Lier la commande au client connecté si disponible
            $user = $this->getUser();
            if ($user && $user instanceof \App\Entity\Customer) {
                $order->setCustomer($user);
            }

            foreach ($items as $it) {
                $item = new OrderItem();
                $item->setProduct($it['product']);
                $item->setQuantity($it['quantity']);
                $item->setUnitPrice(number_format($it['product']->getPrice(), 2, '.', ''));
                $order->addItem($item);
            }

            $em->persist($order);
            $em->flush();

            // clear cart
            $session->remove('cart');

            return $this->render('checkout/confirmation.html.twig', ['order' => $order]);
        }

        return $this->render('checkout/index.html.twig', ['items' => $items, 'total' => $total]);
    }
}
