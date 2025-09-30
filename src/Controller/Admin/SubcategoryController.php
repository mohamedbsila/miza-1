<?php

namespace App\Controller\Admin;

use App\Entity\Category;
use App\Repository\SubcategoryRepository;
use App\Repository\CategoryRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class SubcategoryController extends AbstractController
{
    #[Route('/admin/subcategories/{categoryId}', name: 'admin_subcategories_by_category')]
    public function getSubcategoriesByCategory(
        int $categoryId,
        SubcategoryRepository $subcategoryRepository,
        CategoryRepository $categoryRepository
    ): JsonResponse {
        // Verify that the category exists
        $category = $categoryRepository->find($categoryId);
        if (!$category) {
            throw new NotFoundHttpException('Category not found');
        }

        // Get subcategories for this specific category
        $subcategories = $subcategoryRepository->createQueryBuilder('s')
            ->where('s.category = :category')
            ->setParameter('category', $category)
            ->orderBy('s.name', 'ASC')
            ->getQuery()
            ->getResult();

        $data = array_map(function($subcategory) {
            return [
                'id' => $subcategory->getId(),
                'name' => $subcategory->getName(),
            ];
        }, $subcategories);

        return new JsonResponse($data);
    }
}