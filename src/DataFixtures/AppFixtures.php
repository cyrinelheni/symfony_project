<?php

namespace App\DataFixtures;

use App\Entity\Administrator;
use App\Entity\Customer;
use App\Entity\Review;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    private $passwordHasher;

    public function __construct(UserPasswordHasherInterface $passwordHasher)
    {
        $this->passwordHasher = $passwordHasher;
    }

    public function load(ObjectManager $manager): void
    {
        $admin = new Administrator();
        $admin->setNom('Admin');
        $admin->setPrenom('System');
        $admin->setEmail('admin@petitcosmetiques.com');
        $admin->setPassword($this->passwordHasher->hashPassword($admin, 'admin123'));
        $manager->persist($admin);

        // (Stage-related fixtures removed) — only products & categories for cosmetic shop
        // Admin user is kept above. If you need test customers, we can add them separately.

        // --- Cosmetic categories & products fixtures ---

        // Create test customers
        $customer1 = new Customer();
        $customer1->setNom('Martin');
        $customer1->setPrenom('Sophie');
        $customer1->setEmail('sophie.martin@email.com');
        $customer1->setTelephone('0123456789');
        $customer1->setAdresse('123 rue de la Paix, 75001 Paris');
        $customer1->setPassword($this->passwordHasher->hashPassword($customer1, 'customer123'));
        $manager->persist($customer1);

        $customer2 = new Customer();
        $customer2->setNom('Dubois');
        $customer2->setPrenom('Pierre');
        $customer2->setEmail('pierre.dubois@email.com');
        $customer2->setTelephone('0987654321');
        $customer2->setAdresse('456 avenue des Champs, 75008 Paris');
        $customer2->setPassword($this->passwordHasher->hashPassword($customer2, 'customer123'));
        $manager->persist($customer2);

        $catNames = ['Soins du visage', 'Maquillage', 'Parfums', 'Soins du corps'];
        $categories = [];
        foreach ($catNames as $name) {
            $c = new \App\Entity\Category();
            $c->setName($name);
            $c->setSlug(strtolower(str_replace(' ', '-', $name)));
            $categories[] = $c;
            $manager->persist($c);
        }

        $productsData = [
            ['Baume Hydratant Bébé', 'Hydratation douce pour peaux sensibles.', '12.90', 50, 0, 'téléchargement (5).jpg'],
            ['Brume Parfumée Rose', 'Parfum léger et frais', '9.50', 80, 1, 'téléchargement (2).jpg'],
            ['Rouge à Lèvres Nude', 'Couleur longue tenue', '14.00', 40, 2, 'téléchargement (4).jpg'],
            ['Gel Doux', 'Nettoyant parfumé pour peaux délicates', '6.80', 60, 3, 'téléchargement (3).jpg'],
            // Ajoute tes nouveaux produits ici :
            // ['Nom Produit', 'Description complète', '99.99', 100, 0, 'nom-image.jpg'],
            // ['Autre Produit', 'Autre description', '49.99', 75, 1, 'autre-image.jpg'],
        ];

        $products = [];
        foreach ($productsData as $p) {
            $prod = new \App\Entity\Product();
            $prod->setName($p[0]);
            $prod->setSlug(strtolower(str_replace(' ', '-', $p[0])));
            $prod->setDescription($p[1]);
            $prod->setPrice($p[2]);
            $prod->setStock($p[3]);
            $prod->setImage($p[5]); // Ajout de l'image
            $prod->setCategory($categories[$p[4]]);
            $products[] = $prod;
            $manager->persist($prod);
        }

        // --- Add reviews for products ---
        /*
        $review1 = new Review();
        $review1->setProduct($products[0]); // Baume Hydratant
        $review1->setCustomer($customer1);
        $review1->setRating(5);
        $review1->setComment('Excellent produit, très doux pour ma peau sensible !');
        $review1->setCreatedAt(new \DateTimeImmutable());
        $manager->persist($review1);

        $review2 = new Review();
        $review2->setProduct($products[1]); // Brume Parfumée
        $review2->setCustomer($customer2);
        $review2->setRating(4);
        $review2->setComment('Parfum délicat, j\'adore !');
        $review2->setCreatedAt(new \DateTimeImmutable());
        $manager->persist($review2);
        */

        $manager->flush();
    }
}
