<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/uploads')]
class UploadsController extends AbstractController
{
    #[Route('/products/{filename}', name: 'app_uploads_products')]
    public function serveProductImage(string $filename): Response
    {
        $filePath = $this->getParameter('kernel.project_dir') . '/public/uploads/products/' . $filename;
        
        if (!file_exists($filePath)) {
            throw new NotFoundHttpException('Image not found');
        }
        
        return new BinaryFileResponse($filePath);
    }
    
    #[Route('/home/{filename}', name: 'app_uploads_home')]
    public function serveHomeImage(string $filename): Response
    {
        $filePath = $this->getParameter('kernel.project_dir') . '/public/uploads/home/' . $filename;
        
        if (!file_exists($filePath)) {
            throw new NotFoundHttpException('Image not found');
        }
        
        return new BinaryFileResponse($filePath);
    }
    
    #[Route('/galleries/{filename}', name: 'app_uploads_galleries')]
    public function serveGalleryImage(string $filename): Response
    {
        $filePath = $this->getParameter('kernel.project_dir') . '/public/uploads/galleries/' . $filename;
        
        if (!file_exists($filePath)) {
            throw new NotFoundHttpException('Image not found');
        }
        
        return new BinaryFileResponse($filePath);
    }
} 