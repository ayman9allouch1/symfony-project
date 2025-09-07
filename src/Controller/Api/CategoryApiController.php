<?php

namespace App\Controller\Api;

use App\Entity\Category;
use App\Repository\CategoryRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/categories')]
class CategoryApiController extends AbstractController
{
    private $categoryRepository;
    private $entityManager;
    private $serializer;
    private $validator;

    public function __construct(
        CategoryRepository $categoryRepository,
        EntityManagerInterface $entityManager,
        SerializerInterface $serializer,
        ValidatorInterface $validator
    ) {
        $this->categoryRepository = $categoryRepository;
        $this->entityManager = $entityManager;
        $this->serializer = $serializer;
        $this->validator = $validator;
    }

    #[Route('', name: 'api_categories_list', methods: ['GET'])]
    public function index(): JsonResponse
    {
        $categories = $this->categoryRepository->findAll();
        $data = $this->serializer->serialize($categories, 'json', ['groups' => 'category:read']);
        
        return new JsonResponse($data, Response::HTTP_OK, [], true);
    }

    #[Route('', name: 'api_categories_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        try {
            $category = $this->serializer->deserialize($request->getContent(), Category::class, 'json');
            
            $errors = $this->validator->validate($category);
            if (count($errors) > 0) {
                return $this->json($errors, Response::HTTP_BAD_REQUEST);
            }
            
            $this->entityManager->persist($category);
            $this->entityManager->flush();
            
            $data = $this->serializer->serialize($category, 'json', ['groups' => 'category:read']);
            return new JsonResponse($data, Response::HTTP_CREATED, [], true);
            
        } catch (\Exception $e) {
            return $this->json(
                ['error' => 'Invalid data provided'], 
                Response::HTTP_BAD_REQUEST
            );
        }
    }

    #[Route('/{id}', name: 'api_categories_show', methods: ['GET'])]
    public function show(Category $category): JsonResponse
    {
        $data = $this->serializer->serialize($category, 'json', ['groups' => 'category:read']);
        return new JsonResponse($data, Response::HTTP_OK, [], true);
    }

    #[Route('/{id}', name: 'api_categories_update', methods: ['PUT'])]
    public function update(Category $category, Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        try {
            $this->serializer->deserialize(
                $request->getContent(),
                Category::class,
                'json',
                ['object_to_populate' => $category]
            );
            
            $errors = $this->validator->validate($category);
            if (count($errors) > 0) {
                return $this->json($errors, Response::HTTP_BAD_REQUEST);
            }
            
            $this->entityManager->flush();
            
            $data = $this->serializer->serialize($category, 'json', ['groups' => 'category:read']);
            return new JsonResponse($data, Response::HTTP_OK, [], true);
            
        } catch (\Exception $e) {
            return $this->json(
                ['error' => 'Invalid data provided'], 
                Response::HTTP_BAD_REQUEST
            );
        }
    }

    #[Route('/{id}', name: 'api_categories_delete', methods: ['DELETE'])]
    public function delete(Category $category): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        $this->entityManager->remove($category);
        $this->entityManager->flush();
        
        return $this->json(null, Response::HTTP_NO_CONTENT);
    }
}
