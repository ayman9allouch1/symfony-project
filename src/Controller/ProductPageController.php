<?php

namespace App\Controller;

use App\Repository\CategoryRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class ProductPageController extends AbstractController
{
    private $categoryRepository;

    public function __construct(CategoryRepository $categoryRepository)
    {
        $this->categoryRepository = $categoryRepository;
    }

    #[Route('/products', name: 'app_products_page')]
    public function index(): Response
    {
        // Only fetch enabled categories
        $categories = $this->categoryRepository->findBy(['enabled' => true], ['name' => 'ASC']);

        return $this->render('products/products_page.html.twig', [
            'categories' => $categories,
        ]);
    }
}
