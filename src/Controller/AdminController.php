<?php

namespace App\Controller;

use App\Entity\Gallery;
use App\Entity\HomeContent;
use App\Entity\Product;
use App\Entity\SpotlightArticle;
use App\Repository\HomeContentRepository;
use App\Repository\SpotlightArticleRepository;
use App\Repository\ProductRepository;
use App\Repository\UserRepository;
use App\Repository\ContactMessageRepository;
use App\Repository\OrderRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/admin')]
class AdminController extends AbstractController
{
    #[Route('/home-editor/save', name: 'admin_home_editor_save', methods: ['POST'])]
    public function saveHomeContent(
        Request $request,
        EntityManagerInterface $entityManager,
        HomeContentRepository $homeContentRepository,
        SpotlightArticleRepository $spotlightArticleRepository
    ): Response
    {
        $data = json_decode($request->getContent(), true);

        // Save non-gallery and non-spotlight sections
        foreach (['hero', 'icons', 'shop', 'explore', 'systems', 'architectural'] as $section) {
            if (isset($data[$section])) {
                $content = $homeContentRepository->findOneBy(['section' => $section]);
                if (!$content) {
                    $content = new HomeContent();
                    $content->setSection($section);
                    $entityManager->persist($content);
                }
                $content->setTitle($data[$section]['title'] ?? null);
                $content->setDescription($data[$section]['description'] ?? null);
                $content->setButtonText($data[$section]['buttonText'] ?? null);
                $content->setUpdatedAt(new \DateTimeImmutable());
            }
        }
        
        // Save spotlight section
        if (isset($data['spotlight'])) {
            $spotlightData = $data['spotlight'];
            
            // Save main spotlight section
            $spotlightContent = $homeContentRepository->findOneBy(['section' => 'spotlight']);
            if (!$spotlightContent) {
                $spotlightContent = new HomeContent();
                $spotlightContent->setSection('spotlight');
                $entityManager->persist($spotlightContent);
            }
            $spotlightContent->setTitle($spotlightData['title'] ?? 'The Spotlight');
            $spotlightContent->setUpdatedAt(new \DateTimeImmutable());
            
            // Save spotlight items
            for ($i = 1; $i <= 3; $i++) {
                $itemKey = 'item' . $i;
                if (isset($spotlightData[$itemKey])) {
                    $itemData = $spotlightData[$itemKey];
                    $itemSection = 'spotlight_' . $itemKey;
                    
                    $itemContent = $homeContentRepository->findOneBy(['section' => $itemSection]);
                    if (!$itemContent) {
                        $itemContent = new HomeContent();
                        $itemContent->setSection($itemSection);
                        $entityManager->persist($itemContent);
                    }
                    
                    $itemContent->setTitle($itemData['title'] ?? null);
                    $itemContent->setSubtitle($itemData['subtitle'] ?? null);
                    $itemContent->setDescription($itemData['description'] ?? null);
                    $itemContent->setUpdatedAt(new \DateTimeImmutable());
                }
            }
        }

        // Save spotlight articles
        if (isset($data['spotlight']['items'])) {
            foreach ($data['spotlight']['items'] as $articleData) {
                $article = null;
                if (isset($articleData['id'])) {
                    $article = $spotlightArticleRepository->find($articleData['id']);
                }
                if (isset($articleData['_delete']) && $articleData['_delete'] && $article) {
                    $entityManager->remove($article);
                    continue;
                }
                if (!$article) {
                    $article = new SpotlightArticle();
                    $entityManager->persist($article);
                }
                $article->setTitle($articleData['title'] ?? null);
                $article->setContent($articleData['content'] ?? null);
                $article->setImageUrl($articleData['imageUrl'] ?? null);
                $article->setPublishDate(
                    isset($articleData['publishDate']) && $articleData['publishDate']
                        ? new \DateTime($articleData['publishDate'])
                        : new \DateTime()
                );
                $article->setIsFeatured($articleData['isFeatured'] ?? false);
            }
        }



        try {
            $entityManager->flush();
            return $this->json(['success' => true, 'message' => 'Changes saved successfully']);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Failed to save changes: ' . $e->getMessage()
            ], 500);
        }
    }

    #[Route('/home-editor/upload', name: 'admin_home_editor_upload', methods: ['POST'])]
    public function uploadImage(
        Request $request,
        EntityManagerInterface $entityManager,
        HomeContentRepository $homeContentRepository
    ): Response {
        $file = $request->files->get('image');
        $section = $request->request->get('section');
        $galleryType = $request->request->get('galleryType');
        $articleId = $request->request->get('articleId');
        $itemNumber = $request->request->get('itemNumber'); // For spotlight items

        if (!$file) {
            return $this->json(['success' => false, 'message' => 'No file uploaded'], 400);
        }

        try {
            $fileName = md5(uniqid()) . '.' . $file->guessExtension();
            $uploadDir = $this->getParameter('kernel.project_dir') . '/public/uploads/home/';
            $filePath = '/uploads/home/';

            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }

            $file->move($uploadDir, $fileName);
            $filePath .= $fileName;

            if ($articleId) {
                $article = $entityManager->getRepository(SpotlightArticle::class)->find($articleId);
                if ($article) {
                    $article->setImageUrl($filePath);
                    $entityManager->persist($article);
                }
            } elseif ($section === 'spotlight' && $itemNumber) {
                // Handle spotlight item images
                $itemSection = 'spotlight_item' . $itemNumber;
                $content = $homeContentRepository->findOneBy(['section' => $itemSection]);
                if (!$content) {
                    $content = new HomeContent();
                    $content->setSection($itemSection);
                    $entityManager->persist($content);
                }
                $content->setImage($filePath);
                $content->setUpdatedAt(new \DateTimeImmutable());
            } elseif ($section === 'shop' && $request->request->get('imageNumber')) {
                // Handle shop section images
                $imageNumber = $request->request->get('imageNumber');
                $shopSection = 'shop';
                $content = $homeContentRepository->findOneBy(['section' => $shopSection]);
                if (!$content) {
                    $content = new HomeContent();
                    $content->setSection($shopSection);
                    $entityManager->persist($content);
                }
                
                // Store the image path in the appropriate field based on image number
                switch ($imageNumber) {
                    case '1':
                        $content->setImage($filePath); // Use main image field for image1
                        break;
                    case '2':
                        $content->setImage2($filePath);
                        break;
                    case '3':
                        $content->setImage3($filePath);
                        break;
                }
                $content->setUpdatedAt(new \DateTimeImmutable());
            } else {
                $content = $homeContentRepository->findOneBy(['section' => $section]);
                if (!$content) {
                    $content = new HomeContent();
                    $content->setSection($section);
                    $entityManager->persist($content);
                }
                $content->setImage($filePath);
                $content->setUpdatedAt(new \DateTimeImmutable());
            }

            $entityManager->flush();

            // Add asset base URL to the path to avoid ERR_NAME_NOT_RESOLVED
            $assetPath = $request->getSchemeAndHttpHost() . $filePath;
            
            return $this->json([
                'success' => true,
                'path' => $assetPath,
                'message' => 'Image uploaded and saved successfully'
            ]);
        } catch (\Exception $e) {
            error_log("Upload failed: " . $e->getMessage());
            return $this->json([
                'success' => false,
                'message' => 'Failed to upload image: ' . $e->getMessage()
            ], 500);
        }
    }

    // Other methods (unchanged for brevity)
    #[Route('/home-editor', name: 'admin_home_editor')]
    public function homeEditor(
        ProductRepository $productRepository,
        HomeContentRepository $homeContentRepository,
        SpotlightArticleRepository $spotlightArticleRepository,
        EntityManagerInterface $entityManager
    ): Response
    {
        $allProducts = $productRepository->findAll();
        $featuredProducts = $productRepository->findBy(['isFeatured' => true], ['position' => 'ASC'], 6);
        $exploreProducts = $productRepository->findBy(['isExploreProduct' => true], ['id' => 'ASC'], 6);
        $content = $homeContentRepository->getAllContent();
        $spotlightArticles = $spotlightArticleRepository->findBy([], ['publishDate' => 'DESC'], 3);

        $defaultContent = [
            'hero' => ['image' => 'uploads/home/hero.jpg', 'title' => 'Luxury Collection', 'buttonText' => 'DISCOVER MORE'],
            'icons' => ['image' => 'uploads/home/icons-section.jpg', 'title' => 'Meet Our Icons', 'description' => '...', 'buttonText' => 'SHOP ICONS'],

            'spotlight' => [
                'title' => 'The Spotlight', 
                'item1' => [
                    'image' => 'assets/img/f090c99e-74de-4204-830f-00d0bce93655.jpeg',
                    'title' => 'House Beautiful',
                    'subtitle' => '10 Favorite Moments in the House Beautiful Whole Home 2024',
                    'description' => 'From the grand yet cozy living room to the pattern-packed game room, every space in this energy-efficient mountain-modern home is sure to stick with you. 11 design teams make their mark on a mountain-modern home in Asheville, North Carolina.'
                ],
                'item2' => [
                    'image' => 'assets/img/6cd0a12b-65be-4113-8839-287b8d6d65f2.jpeg',
                    'title' => 'Paloma Contreras Design',
                    'subtitle' => 'At Home with Paloma Contreras',
                    'description' => 'Making the most of a layout that separates entertaining spaces from relaxed family zones, Visual Comfort & Co. design partner Paloma Contreras transforms a center-hall brick home with her signature blend of tradition, modernity and color.'
                ],
                'item3' => [
                    'image' => 'assets/img/f3a9cbfe-81b9-47bc-9d4c-a5a1e14711bb.jpeg',
                    'title' => 'Paranjape Project',
                    'subtitle' => 'Lori Paranjape Builds a Showhouse to Call Home',
                    'description' => 'Rather than conforming to a particular style, The Paranjape Project is an ode to the designer\'s deep love of process, craft and detail, drawing upon reference points ranging from California cool to classic colonial. If the exterior is a musical mash-up, the interior plays like a greatest hits album full of clever ideas developed over time.'
                ]
            ],
            'systems' => [
                'image' => 'assets/img/f090c99e-74de-4204-830f-00d0bce93655.jpeg',
                'title' => 'Introducing Systems Services',
                'description' => 'Enhance the aesthetics, ambiance and functionality of your space by revolutionizing your lighting and technology experience. Our team creates multi-layered lighting and shading plans that elevate the overall design.',
                'buttonText' => 'EXPLORE SYSTEMS'
            ],
            'architectural' => [
                'image' => 'assets/img/6cd0a12b-65be-4113-8839-287b8d6d65f2.jpeg',
                'title' => 'Architectural Lighting Design Services',
                'description' => 'Meet with our lighting designers to discuss design goals and start the process of developing your lighting plan.',
                'buttonText' => 'LEARN MORE'
            ],
            'shop' => ['image' => 'uploads/home/shop-section.jpg', 'title' => 'Shop Our Collection', 'description' => '...', 'buttonText' => 'SHOP NOW'],
            'explore' => ['title' => 'Explore Our Products', 'buttonText' => 'EXPLORE MORE'],
        ];

        foreach ($defaultContent as $section => $defaults) {
            if (!isset($content[$section])) {
                $content[$section] = $defaults;
            }
        }

        return $this->render('admin/home_editor.html.twig', [
            'content' => $content,
            'featuredProducts' => $featuredProducts,
            'exploreProducts' => $exploreProducts,
            'allProducts' => $allProducts,
            'spotlightArticles' => $spotlightArticles
        ]);
    }

    #[Route('/product/toggle-featured/{id}', name: 'admin_product_toggle_featured', methods: ['POST'])]
    public function toggleFeatured(Product $product, EntityManagerInterface $entityManager): Response
    {
        $product->setIsFeatured(!$product->isFeatured());
        $entityManager->flush();

        return $this->json([
            'success' => true,
            'isFeatured' => $product->isFeatured()
        ]);
    }

    #[Route('/product/toggle-explore/{id}', name: 'admin_product_toggle_explore', methods: ['POST'])]
    public function toggleExplore(Product $product, EntityManagerInterface $entityManager, ProductRepository $productRepository): Response
    {
        if (!$product->isExploreProduct() && $productRepository->count(['isExploreProduct' => true]) >= 6) {
            return $this->json([
                'success' => false,
                'message' => 'Maximum of 6 products allowed in explore section'
            ], 400);
        }

        $product->setIsExploreProduct(!$product->isExploreProduct());
        $entityManager->flush();

        return $this->json([
            'success' => true,
            'isExploreProduct' => $product->isExploreProduct()
        ]);
    }



    #[Route('/product/update-order', name: 'admin_product_update_order', methods: ['POST'])]
    public function updateProductOrder(Request $request, EntityManagerInterface $entityManager): Response
    {
        $data = json_decode($request->getContent(), true);
        $order = $data['order'] ?? [];

        foreach ($order as $item) {
            $product = $entityManager->getRepository(Product::class)->find($item['id']);
            if ($product && $product->isFeatured()) {
                $product->setPosition($item['position']);
                $entityManager->persist($product);
            }
        }

        try {
            $entityManager->flush();
            return $this->json(['success' => true, 'message' => 'Product order updated successfully']);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Failed to update product order: ' . $e->getMessage()
            ], 500);
        }
    }


    #[Route('/dashboard', name: 'admin_dashboard')]
    public function index(
        ProductRepository $productRepository,
        UserRepository $userRepository,
        ContactMessageRepository $contactMessageRepository,
        OrderRepository $orderRepository = null
    ): Response
    {
        // Get unread messages count
        $unreadCount = count($contactMessageRepository->findUnread());
        
        // Get total messages count
        $totalMessages = count($contactMessageRepository->findAll());
        
        // Get users count
        $usersCount = count($userRepository->findAll());
        
        // Get products count
        $productsCount = count($productRepository->findAll());
        
        // Get orders count if OrderRepository exists
        $ordersCount = 0;
        $recentOrders = [];
        $monthlySales = [];
        $mostSoldProducts = [];
        
        if ($orderRepository) {
            $orders = $orderRepository->findAll();
            $ordersCount = count($orders);
            $recentOrders = $orderRepository->findRecentOrders(5);
            
            // Generate monthly sales data for the last 6 months
            $monthlySales = $this->getMonthlyOrdersData($orderRepository);
            
            // Get top 5 most sold products
            $mostSoldProducts = $this->getMostSoldProducts($orderRepository);
        }

        return $this->render('admin/dashboard/index.html.twig', [
            'unread_count' => $unreadCount,
            'total_messages' => $totalMessages,
            'users_count' => $usersCount,
            'products_count' => $productsCount,
            'orders_count' => $ordersCount,
            'recent_orders' => $recentOrders,
            'monthly_sales' => $monthlySales,
            'most_sold_products' => $mostSoldProducts,
        ]);
    }

    /**
     * Get monthly orders data for charts
     */
    private function getMonthlyOrdersData(OrderRepository $orderRepository): array
    {
        $months = [];
        $counts = [];
        $revenue = [];
        
        // Get data for the last 6 months
        for ($i = 5; $i >= 0; $i--) {
            $date = new \DateTime();
            $date->modify("-$i month");
            $month = $date->format('M Y');
            $startDate = new \DateTime($date->format('Y-m-01'));
            $endDate = new \DateTime($date->format('Y-m-t'));
            
            $qb = $orderRepository->createQueryBuilder('o')
                ->where('o.createdAt BETWEEN :start AND :end')
                ->setParameter('start', $startDate->setTime(0, 0, 0))
                ->setParameter('end', $endDate->setTime(23, 59, 59));
            
            $monthlyOrders = $qb->getQuery()->getResult();
            $monthlyCount = count($monthlyOrders);
            
            $monthlyRevenue = 0;
            foreach ($monthlyOrders as $order) {
                $monthlyRevenue += (float)$order->getTotalAmount();
            }
            
            $months[] = $month;
            $counts[] = $monthlyCount;
            $revenue[] = $monthlyRevenue;
        }
        
        return [
            'labels' => $months,
            'orders' => $counts,
            'revenue' => $revenue
        ];
    }

    /**
     * Get top most sold products
     */
    private function getMostSoldProducts(OrderRepository $orderRepository): array
    {
        $productSales = [];
        $orders = $orderRepository->findAll();
        
        foreach ($orders as $order) {
            foreach ($order->getItems() as $item) {
                $product = null;
                $productId = null;
                $productName = null;
                try {
                    $product = $item->getProduct();
                    $productId = $product->getId();
                    $productName = $product->getName();
                } catch (\Doctrine\ORM\EntityNotFoundException $e) {
                    // Product was deleted, treat as not found
                    $product = null;
                }
                if ($product) {
                    if (!isset($productSales[$productId])) {
                        $productSales[$productId] = [
                            'name' => $productName,
                            'quantity' => 0,
                            'revenue' => 0
                        ];
                    }
                    $productSales[$productId]['quantity'] += $item->getQuantity();
                    $productSales[$productId]['revenue'] += $item->getQuantity() * (float)$item->getPriceAtTime();
                } else {
                    // Use a placeholder for deleted products
                    $deletedKey = 'deleted_' . $item->getId();
                    if (!isset($productSales[$deletedKey])) {
                        $productSales[$deletedKey] = [
                            'name' => 'Product Not Found',
                            'quantity' => 0,
                            'revenue' => 0
                        ];
                    }
                    $productSales[$deletedKey]['quantity'] += $item->getQuantity();
                    $productSales[$deletedKey]['revenue'] += $item->getQuantity() * (float)$item->getPriceAtTime();
                }
            }
        }
        
        usort($productSales, function($a, $b) {
            return $b['quantity'] <=> $a['quantity'];
        });
        
        return array_slice($productSales, 0, 5);
    }

    #[Route('/shop-image-order', name: 'admin_shop_image_order', methods: ['POST'])]
    public function updateShopImageOrder(
        Request $request,
        EntityManagerInterface $entityManager,
        HomeContentRepository $homeContentRepository
    ): Response {
        $data = json_decode($request->getContent(), true);
        
        if (!isset($data['shop']) || !isset($data['shop']['imageOrder'])) {
            return $this->json([
                'success' => false,
                'message' => 'Invalid data format'
            ], 400);
        }
        
        try {
            $imageOrder = $data['shop']['imageOrder'];
            $shopContent = $homeContentRepository->findOneBy(['section' => 'shop']);
            
            if (!$shopContent) {
                $shopContent = new HomeContent();
                $shopContent->setSection('shop');
                $entityManager->persist($shopContent);
            }
            
            // Get current image URLs
            $currentImages = [
                1 => $shopContent->getImage(),
                2 => $shopContent->getImage2(),
                3 => $shopContent->getImage3()
            ];
            
            // Reorder images based on the new order
            $newImages = [];
            foreach ($imageOrder as $index => $item) {
                $originalNumber = (int)($item['originalNumber'] ?? 1);
                $newImages[$index + 1] = $currentImages[$originalNumber] ?? null;
            }
            
            // Update the shop content with the new image order
            $shopContent->setImage($newImages[1] ?? null);
            $shopContent->setImage2($newImages[2] ?? null);
            $shopContent->setImage3($newImages[3] ?? null);
            $shopContent->setTitle($data['shop']['title'] ?? null);
            $shopContent->setUpdatedAt(new \DateTimeImmutable());
            
            $entityManager->flush();
            
            // Return the updated image URLs for frontend update
            $baseUrl = $request->getSchemeAndHttpHost();
            $images = [
                $shopContent->getImage() ? $baseUrl . $shopContent->getImage() : null,
                $shopContent->getImage2() ? $baseUrl . $shopContent->getImage2() : null,
                $shopContent->getImage3() ? $baseUrl . $shopContent->getImage3() : null
            ];
            
            return $this->json([
                'success' => true,
                'message' => 'Shop image order updated successfully',
                'images' => $images
            ]);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Failed to update shop image order: ' . $e->getMessage()
            ], 500);
        }
    }
}