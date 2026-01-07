<?php

namespace App\Entity;

use App\Repository\AdministratorRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: AdministratorRepository::class)]
class Administrator extends User
{
    public function __construct()
    {
        // Définit le rôle administrateur
        $this->setRoles(['ROLE_ADMIN']);
    }

    // Méthodes pour gérer les produits/commandes (placeholder)
    public function gererProduits(): void
    {
        // Logique d'administration de la boutique (CRUD produits, commandes)
    }

    public function gererCommandes(): void
    {
        // Logique pour gérer les commandes si nécessaire
    }
}
