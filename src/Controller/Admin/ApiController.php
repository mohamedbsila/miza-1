<?php

namespace App\Controller\Admin;

use App\Repository\SubcategoryRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/admin/api')]
class ApiController extends AbstractController
{
    #[Route('/subcategories/{categoryId}', name: 'admin_api_subcategories', methods: ['GET'])]
    public function getSubcategories(int $categoryId, SubcategoryRepository $subcategoryRepository): JsonResponse
    {
        $subcategories = $subcategoryRepository->findBy(['category' => $categoryId]);
        
        $data = array_map(function($subcategory) {
            return [
                'id' => $subcategory->getId(),
                'name' => $subcategory->getName()
            ];
        }, $subcategories);
        
        return new JsonResponse($data);
    }
}