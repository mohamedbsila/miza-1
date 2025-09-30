<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\HomeContentRepository;
use App\Repository\CategoryRepository;
use App\Repository\ProductRepository;
use App\Repository\GalleryRepository;
use App\Repository\SpotlightArticleRepository;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(
        HomeContentRepository $homeContentRepository,
        ProductRepository $productRepository,
        CategoryRepository $categoryRepository,
        GalleryRepository $galleryRepository,
        SpotlightArticleRepository $spotlightArticleRepository
    ): Response {
        // Get all content from HomeContentRepository
        $content = $homeContentRepository->getAllContent();
        
        // Fallback for spotlight if not available in content
        if (!isset($content['spotlight']) || empty($content['spotlight'])) {
            // Fallback to spotlight articles if content not available
            $spotlightArticles = $spotlightArticleRepository->findBy([], ['publishDate' => 'DESC'], 3); // Limit to 3
            $content['spotlight'] = [
                'title' => $homeContentRepository->findBySection('spotlight')?->getTitle() ?? 'The Spotlight',
                'description' => $homeContentRepository->findBySection('spotlight')?->getDescription() ?? '...',
                'buttonText' => $homeContentRepository->findBySection('spotlight')?->getButtonText() ?? 'VIEW MORE',
                'image' => $homeContentRepository->findBySection('spotlight')?->getImage() ?? 'uploads/home/spotlight-section.jpg',
                'items' => $spotlightArticles
            ];
        }



        // Get explore products
        $exploreProducts = $productRepository->findBy(['isExploreProduct' => true], ['id' => 'DESC'], 6);

        // Get all categories for the menu
        $categories = $categoryRepository->findAll();

        return $this->render('home/index.html.twig', [
            'content' => $content,
            'exploreProducts' => $exploreProducts,
            'categories' => $categories
        ]);
    }

    #[Route('/features', name: 'app_home_feature')]
    public function features(CategoryRepository $categoryRepository): Response
    {
        // Get all categories for the menu
        $categories = $categoryRepository->findAll();
        
        return $this->render('home/feature.html.twig', [
            'categories' => $categories
        ]);
    }
}