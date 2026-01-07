<?php

namespace App\Controller;

use App\Repository\ProductRepository;
use App\Repository\CategoryRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class ProductController extends AbstractController
{
    #[Route('/produits', name: 'product_index')]
    public function index(Request $request, ProductRepository $productRepo, CategoryRepository $categoryRepo): Response
    {
        $search = $request->query->get('search', '');
        $categoryId = $request->query->get('category', '');
        $priceMin = $request->query->get('price_min', '');
        $priceMax = $request->query->get('price_max', '');
        $page = max(1, $request->query->getInt('page', 1));
        $limit = 12;
        
        $queryBuilder = $productRepo->createQueryBuilder('p')
            ->leftJoin('p.category', 'c')
            ->addSelect('c');
            
        if ($search) {
            $queryBuilder->andWhere('p.name LIKE :search OR p.description LIKE :search')
                ->setParameter('search', '%' . $search . '%');
        }
        
        if ($categoryId) {
            $queryBuilder->andWhere('c.id = :categoryId')
                ->setParameter('categoryId', $categoryId);
        }
        
        if ($priceMin) {
            $queryBuilder->andWhere('p.price >= :priceMin')
                ->setParameter('priceMin', $priceMin);
        }
        
        if ($priceMax) {
            $queryBuilder->andWhere('p.price <= :priceMax')
                ->setParameter('priceMax', $priceMax);
        }
        
        $queryBuilder->orderBy('p.name', 'ASC');
        
        // Pagination manuelle
        $total = count($queryBuilder->getQuery()->getResult());
        $totalPages = ceil($total / $limit);
        $offset = ($page - 1) * $limit;
        
        $queryBuilder->setFirstResult($offset)
            ->setMaxResults($limit);
        
        $products = $queryBuilder->getQuery()->getResult();
        
        // Créer un objet pagination simple
        $pagination = (object)[
            'items' => $products,
            'currentPage' => $page,
            'pagesCount' => $totalPages,
            'totalCount' => $total,
            'hasNextPage' => $page < $totalPages,
            'hasPreviousPage' => $page > 1,
            'nextPage' => $page + 1,
            'previousPage' => $page - 1
        ];

        $categories = $categoryRepo->findAll();

        return $this->render('product/index.html.twig', [
            'pagination' => $pagination,
            'categories' => $categories,
            'search' => $search,
            'selectedCategory' => $categoryId,
            'priceMin' => $priceMin,
            'priceMax' => $priceMax,
        ]);
    }

    #[Route('/produit/{slug}', name: 'product_show')]
    public function show(ProductRepository $repo, string $slug, Request $request): Response
    {
        $product = $repo->findOneBy(['slug' => $slug]);
        if (!$product) {
            throw $this->createNotFoundException('Produit introuvable');
        }

        // Produits similaires
        $similarProducts = $repo->createQueryBuilder('p')
            ->where('p.category = :category')
            ->andWhere('p.id != :id')
            ->setParameter('category', $product->getCategory())
            ->setParameter('id', $product->getId())
            ->setMaxResults(4)
            ->getQuery()
            ->getResult();

        return $this->render('product/show.html.twig', [
            'product' => $product,
            'similarProducts' => $similarProducts,
        ]);
    }
}
