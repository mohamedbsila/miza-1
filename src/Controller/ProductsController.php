<?php

namespace App\Controller;

use App\Entity\Product;
use App\Repository\ProductRepository;
use App\Repository\CategoryRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Annotation\Route;
use Doctrine\ORM\EntityManagerInterface;
use Knp\Component\Pager\PaginatorInterface;

#[Route('/products')]
class ProductsController extends AbstractController
{
    private $entityManager;
    private $productRepository;
    private $categoryRepository;
    private $requestStack;
    private $paginator;

    public function __construct(
        EntityManagerInterface $entityManager,
        ProductRepository $productRepository,
        CategoryRepository $categoryRepository,
        RequestStack $requestStack,
        PaginatorInterface $paginator
    ) {
        $this->entityManager = $entityManager;
        $this->productRepository = $productRepository;
        $this->categoryRepository = $categoryRepository;
        $this->requestStack = $requestStack;
        $this->paginator = $paginator;
    }

    #[Route('/', name: 'app_products')]
    public function index(Request $request): Response
    {
        // Get filter parameters
        $filters = [
            'category' => $request->query->get('category'),
            'subcategory' => $request->query->get('subcategory'),
            'finish' => $request->query->get('finish'),
            'style' => $request->query->get('style'),
            'height' => $request->query->get('height'),
            'width' => $request->query->get('width'),
            'designer' => $request->query->get('designer'),
            'collection' => $request->query->get('collection'),
            'lamping' => $request->query->get('lamping'),
            'color_temperature' => $request->query->get('color_temperature'),
            'dimming' => $request->query->get('dimming'),
            'input_voltage' => $request->query->get('input_voltage'),
            'price_range' => $request->query->get('price_range'),
        ];

        // Track user browsing behavior for personalized recommendations
        $session = $request->getSession();
        $browsedCategories = $session->get('browsed_categories', []);
        
        if ($filters['category']) {
            $categoryId = $filters['category'];
            
            // Add or update category in browsed categories
            if (isset($browsedCategories[$categoryId])) {
                $browsedCategories[$categoryId]['count']++;
                $browsedCategories[$categoryId]['last_visited'] = time();
            } else {
                $browsedCategories[$categoryId] = [
                    'id' => $categoryId,
                    'count' => 1,
                    'last_visited' => time()
                ];
            }
            
            // If subcategory is set, track it as well
            if ($filters['subcategory']) {
                $subcategoryId = $filters['subcategory'];
                if (!isset($browsedCategories[$categoryId]['subcategories'])) {
                    $browsedCategories[$categoryId]['subcategories'] = [];
                }
                
                if (isset($browsedCategories[$categoryId]['subcategories'][$subcategoryId])) {
                    $browsedCategories[$categoryId]['subcategories'][$subcategoryId]['count']++;
                    $browsedCategories[$categoryId]['subcategories'][$subcategoryId]['last_visited'] = time();
                } else {
                    $browsedCategories[$categoryId]['subcategories'][$subcategoryId] = [
                        'id' => $subcategoryId,
                        'count' => 1,
                        'last_visited' => time()
                    ];
                }
            }
            
            // Save updated browsing history
            $session->set('browsed_categories', $browsedCategories);
        }

        $sort = $request->query->get('sort', 'featured');
        $query = $request->query->get('q');
        $page = $request->query->getInt('page', 1);

        // Get filter options for dropdowns
        $categories = $this->categoryRepository->findAll();
        $finishes = $this->productRepository->getUniqueValues('finish');
        $styles = $this->productRepository->getUniqueValues('style');

        // Get subcategories for the selected category
        $selectedCategoryId = $filters['category'];
        $selectedSubcategoryId = $filters['subcategory'];
        $heights = $this->productRepository->getUniqueValues('height');
        $widths = $this->productRepository->getUniqueValues('width');
        $designers = $this->productRepository->getUniqueValues('designer');
        $collections = $this->productRepository->getUniqueValues('collection');
        $lampings = $this->productRepository->getUniqueValues('lamping');
        $colorTemperatures = $this->productRepository->getUniqueValues('colorTemperature');
        $dimmings = $this->productRepository->getUniqueValues('dimming');
        $inputVoltages = $this->productRepository->getUniqueValues('inputVoltage');

        // Get filtered and sorted products
        $allProducts = $this->productRepository->findByFilters($filters, $sort, $query);
        
        // Paginate the results
        $paginatedProducts = $this->paginator->paginate(
            $allProducts,
            $page,
            16 // 16 products per page
        );

        return $this->render('products/index.html.twig', [
            'products' => $paginatedProducts,
            'all_products_count' => count($allProducts),
            'categories' => $categories,
            'finishes' => $finishes,
            'styles' => $styles,
            'heights' => $heights,
            'widths' => $widths,
            'designers' => $designers,
            'collections' => $collections,
            'lampings' => $lampings,
            'colorTemperatures' => $colorTemperatures,
            'dimmings' => $dimmings,
            'inputVoltages' => $inputVoltages,
            'search_query' => $query
        ]);
    }

    #[Route('/{id}', name: 'app_product_show', methods: ['GET'])]
    public function show(Request $request, Product $product): Response
    {
        $categories = $this->categoryRepository->findAll();
        
        // Get user's recent search query from session
        $session = $request->getSession();
        $recentSearches = $session->get('recent_searches', []);
        $recentlyViewedProducts = $session->get('recently_viewed_products', []);
        
        // Add current product to recently viewed (if not already there)
        if (!in_array($product->getId(), $recentlyViewedProducts)) {
            // Keep only the last 10 viewed products
            if (count($recentlyViewedProducts) >= 10) {
                array_shift($recentlyViewedProducts);
            }
            $recentlyViewedProducts[] = $product->getId();
            $session->set('recently_viewed_products', $recentlyViewedProducts);
        }
        
        // Find related products based on multiple criteria
        $relatedProducts = $this->getRelatedProducts($product, $recentSearches, $recentlyViewedProducts);
        
        return $this->render('products/show.html.twig', [
            'product' => $product,
            'categories' => $categories,
            'relatedProducts' => $relatedProducts
        ]);
    }
    
    /**
     * Get related products based on multiple criteria:
     * 1. Same category
     * 2. Same designer/collection
     * 3. Recent search terms
     * 4. Recently viewed products
     * 5. Frequently browsed categories
     */
    private function getRelatedProducts(Product $product, array $recentSearches, array $recentlyViewedProducts): array
    {
        $criteria = [];
        
        // Same category
        if ($product->getCategory()) {
            $criteria['category'] = $product->getCategory();
        }
        
        // Same subcategory if available
        if ($product->getSubcategory()) {
            $criteria['subcategory'] = $product->getSubcategory();
        }
        
        // Get products from same category/subcategory
        $relatedByCategoryQuery = $this->productRepository->createQueryBuilder('p')
            ->where('p.id != :productId')
            ->setParameter('productId', $product->getId());
            
        if (isset($criteria['category'])) {
            $relatedByCategoryQuery->andWhere('p.category = :category')
                ->setParameter('category', $criteria['category']);
        }
        
        if (isset($criteria['subcategory'])) {
            $relatedByCategoryQuery->andWhere('p.subcategory = :subcategory')
                ->setParameter('subcategory', $criteria['subcategory']);
        }
        
        // Add designer/collection criteria if available
        if ($product->getDesigner()) {
            $relatedByCategoryQuery->orWhere('p.designer = :designer')
                ->setParameter('designer', $product->getDesigner());
        }
        
        if ($product->getCollection()) {
            $relatedByCategoryQuery->orWhere('p.collection = :collection')
                ->setParameter('collection', $product->getCollection());
        }
        
        $relatedByCategoryQuery->orderBy('p.isFeatured', 'DESC')
            ->setMaxResults(8);
            
        $relatedByCategory = $relatedByCategoryQuery->getQuery()->getResult();
        
        // Shuffle results to randomize
        shuffle($relatedByCategory);
        
        // Take only the first 4 after shuffling
        $relatedByCategory = array_slice($relatedByCategory, 0, 4);
        
        // If we have enough products, return them
        if (count($relatedByCategory) >= 4) {
            return $relatedByCategory;
        }
        
        // Otherwise, supplement with products based on recent searches
        $searchRelatedIds = [];
        foreach ($recentSearches as $search) {
            if (empty($search['query'])) continue;
            
            $searchQuery = $this->productRepository->createQueryBuilder('p')
                ->where('p.id != :productId')
                ->andWhere('p.name LIKE :query OR p.description LIKE :query')
                ->setParameter('productId', $product->getId())
                ->setParameter('query', '%' . $search['query'] . '%')
                ->orderBy('p.isFeatured', 'DESC')
                ->setMaxResults(2)
                ->getQuery()
                ->getResult();
                
            foreach ($searchQuery as $searchProduct) {
                $searchRelatedIds[] = $searchProduct->getId();
            }
        }
        
        // Add products from recently viewed
        $recentlyViewedIds = array_filter($recentlyViewedProducts, function($id) use ($product) {
            return $id != $product->getId();
        });
        
        // Get frequently browsed categories from session
        $request = $this->requestStack->getCurrentRequest();
        $session = $request->getSession();
        $browsedCategories = $session->get('browsed_categories', []);
        
        // Sort categories by visit count (most visited first)
        uasort($browsedCategories, function($a, $b) {
            return $b['count'] <=> $a['count'];
        });
        
        // Get products from frequently browsed categories
        $browsedCategoryIds = [];
        foreach (array_slice($browsedCategories, 0, 3) as $categoryId => $data) {
            if ($product->getCategory() && $product->getCategory()->getId() == $categoryId) {
                continue; // Skip current product's category
            }
            $browsedCategoryIds[] = $categoryId;
        }
        
        $categoryRelatedIds = [];
        if (!empty($browsedCategoryIds)) {
            $categoryProducts = $this->productRepository->createQueryBuilder('p')
                ->where('p.id != :productId')
                ->andWhere('p.category IN (:categories)')
                ->setParameter('productId', $product->getId())
                ->setParameter('categories', $browsedCategoryIds)
                ->orderBy('p.isFeatured', 'DESC')
                ->setMaxResults(8)
                ->getQuery()
                ->getResult();
                
            // Shuffle the category products
            shuffle($categoryProducts);
            
            // Take only the first 4 after shuffling
            $categoryProducts = array_slice($categoryProducts, 0, 4);
                
            foreach ($categoryProducts as $categoryProduct) {
                $categoryRelatedIds[] = $categoryProduct->getId();
            }
        }
        
        // Merge all related product IDs, removing duplicates
        $allRelatedIds = array_merge(
            array_map(function($p) { return $p->getId(); }, $relatedByCategory),
            $searchRelatedIds,
            $recentlyViewedIds,
            $categoryRelatedIds
        );
        $uniqueRelatedIds = array_unique($allRelatedIds);
        
        // If we still don't have enough, get some featured products
        if (count($uniqueRelatedIds) < 4) {
            $featuredProducts = $this->productRepository->createQueryBuilder('p')
                ->where('p.id != :productId')
                ->andWhere('p.isFeatured = :featured')
                ->setParameter('productId', $product->getId())
                ->setParameter('featured', true)
                ->setMaxResults(8)
                ->getQuery()
                ->getResult();
                
            // Shuffle the featured products
            shuffle($featuredProducts);
            
            // Take only what we need to reach 4 total products
            $neededCount = 4 - count($uniqueRelatedIds);
            $featuredProducts = array_slice($featuredProducts, 0, $neededCount);
                
            foreach ($featuredProducts as $featuredProduct) {
                $uniqueRelatedIds[] = $featuredProduct->getId();
            }
        }
        
        // Fetch all related products at once
        $relatedProducts = $this->productRepository->findBy(['id' => $uniqueRelatedIds], [], 4);
        
        return $relatedProducts;
    }
} 