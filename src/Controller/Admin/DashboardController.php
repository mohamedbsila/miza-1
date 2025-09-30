<?php

namespace App\Controller\Admin;

use App\Repository\ContactMessageRepository;
use App\Repository\UserRepository;
use App\Repository\ProductRepository;
use App\Repository\OrderRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/admin')]
class DashboardController extends AbstractController
{
    #[Route('/', name: 'admin_dashboard')]
    public function index(
        ContactMessageRepository $contactMessageRepository,
        UserRepository $userRepository,
        ProductRepository $productRepository,
        OrderRepository $orderRepository = null
    ): Response {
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
        if ($orderRepository) {
            $ordersCount = count($orderRepository->findAll());
        }
        
        return $this->render('admin/dashboard/index.html.twig', [
            'unread_count' => $unreadCount,
            'total_messages' => $totalMessages,
            'users_count' => $usersCount,
            'products_count' => $productsCount,
            'orders_count' => $ordersCount,
        ]);
    }
} 