<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class DefaultController extends AbstractController
{
    #[Route('/index.php', name: 'default_index')]
    #[Route('/index', name: 'default_index_2')]
    #[Route('/default', name: 'default_default')]
    public function index(): Response
    {
        // Redirect to home page
        return $this->redirectToRoute('app_home', [], Response::HTTP_MOVED_PERMANENTLY);
    }

    #[Route('/favicon.ico', name: 'app_favicon')]
    public function favicon(): Response
    {
        $faviconPath = $this->getParameter('kernel.project_dir') . '/public/images/favicon.ico';
        
        if (file_exists($faviconPath)) {
            return new BinaryFileResponse($faviconPath);
        }
        
        // Return an empty response if favicon doesn't exist
        return new Response('', Response::HTTP_NOT_FOUND);
    }
} 