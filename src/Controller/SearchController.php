<?php

namespace App\Controller;

use App\Repository\ProductRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

class SearchController extends AbstractController
{
    #[Route('/api/search', name: 'api_search', methods: ['GET'])]
    public function search(Request $request, ProductRepository $productRepository): JsonResponse
    {
        $query = $request->query->get('q');
        
        if (empty($query) || strlen($query) < 2) {
            return new JsonResponse([
                'results' => [],
                'suggestions' => []
            ]);
        }

        // Store search query in session for personalized recommendations
        $session = $request->getSession();
        $recentSearches = $session->get('recent_searches', []);
        
        // Add current search to recent searches
        $currentSearch = [
            'query' => $query,
            'timestamp' => time()
        ];
        
        // Keep only the last 10 searches
        array_unshift($recentSearches, $currentSearch);
        if (count($recentSearches) > 10) {
            $recentSearches = array_slice($recentSearches, 0, 10);
        }
        
        $session->set('recent_searches', $recentSearches);

        $products = $productRepository->search($query);
        $suggestions = [];

        // If no exact matches, get suggestions
        if (count($products) === 0) {
            $suggestions = $productRepository->findSimilarProducts($query);
        }

        $results = array_map(function($product) {
            return [
                'id' => $product->getId(),
                'name' => $product->getName(),
                'price' => $product->getPrice(),
                'image' => $product->getImage() ? '/uploads/products/' . $product->getImage() : null,
                'category' => $product->getCategory() ? $product->getCategory()->getName() : null,
                'url' => $this->generateUrl('app_product_show', ['id' => $product->getId()])
            ];
        }, $products);

        return new JsonResponse([
            'results' => $results,
            'suggestions' => $suggestions
        ]);
    }
} 
 