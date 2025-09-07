<?php

namespace App\Controller\Api;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\String\Slugger\SluggerInterface;
use Symfony\Component\HttpFoundation\File\Exception\FileException;

#[Route('/api/upload')]
class FileUploadController extends AbstractController
{
    #[Route('/product-image', name: 'api_upload_product_image', methods: ['POST'])]
    public function uploadProductImage(Request $request, SluggerInterface $slugger): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        $uploadedFile = $request->files->get('file');
        
        if (!$uploadedFile) {
            return $this->json(['error' => 'No file uploaded'], Response::HTTP_BAD_REQUEST);
        }
        
        $originalFilename = pathinfo($uploadedFile->getClientOriginalName(), PATHINFO_FILENAME);
        $safeFilename = $slugger->slug($originalFilename);
        $newFilename = $safeFilename.'-'.uniqid().'.'.$uploadedFile->guessExtension();
        
        try {
            $uploadedFile->move(
                $this->getParameter('product_images_directory'),
                $newFilename
            );
            
            return $this->json([
                'filename' => $newFilename,
                'originalFilename' => $originalFilename,
                'mimeType' => $uploadedFile->getClientMimeType(),
                'size' => $uploadedFile->getSize()
            ]);
            
        } catch (FileException $e) {
            return $this->json(
                ['error' => 'Could not upload file: ' . $e->getMessage()], 
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }
}
