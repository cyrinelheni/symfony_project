<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use App\Entity\Category;
use App\Entity\Product;

class CheckoutFlowTest extends WebTestCase
{
    public function testCheckoutCreatesOrder()
    {
        $client = static::createClient();
        $container = static::getContainer();
        $em = $container->get('doctrine')->getManager();

        // Create category & product
        $category = new Category();
        $category->setName('Test Cat');
        $category->setSlug('test-cat');
        $em->persist($category);

        $product = new Product();
        $product->setName('Test Produit');
        $product->setSlug('test-produit');
        $product->setDescription('Description');
        $product->setPrice('5.00');
        $product->setStock(10);
        $product->setCategory($category);
        $em->persist($product);

        $em->flush();

        // Visit product page
        $crawler = $client->request('GET', '/produit/' . $product->getSlug());
        $this->assertResponseIsSuccessful();

        // Add to cart
        $client->request('POST', '/panier/ajouter/' . $product->getId(), ['quantity' => 2]);
        $client->followRedirect();
        $this->assertStringContainsString('Produit ajouté au panier', $client->getResponse()->getContent());

        // View cart
        $crawler = $client->request('GET', '/panier');
        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString('Test Produit', $client->getResponse()->getContent());

        // Checkout
        $client->request('POST', '/checkout', [
            'name' => 'Test Client',
            'email' => 'test@example.com',
            'address' => '123 Rue Test',
        ]);

        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString('Merci pour votre commande', $client->getResponse()->getContent());

        // Verify order in DB
        $orderRepo = $em->getRepository(\App\Entity\Order::class);
        $order = $orderRepo->findOneBy(['customerEmail' => 'test@example.com']);
        $this->assertNotNull($order);
        $this->assertEquals('Test Client', $order->getCustomerName());
    }
}
