<?php

namespace App\Controller;

use App\Entity\Order;
use App\Entity\OrderItem;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\ProductRepository;
use App\Repository\CategoryRepository;

#[Route('/checkout', name: 'app_checkout_')]
class CheckoutController extends AbstractController
{
    #[Route('/', name: 'index')]
    public function index(
        SessionInterface $session, 
        ProductRepository $productRepository,
        CategoryRepository $categoryRepository
    ): Response
    {
        // Check if user is authenticated
        $user = $this->getUser();
        if (!$user) {
            // Redirect to login page with a message
            $this->addFlash('info', 'Please login to checkout.');
            return $this->redirectToRoute('app_login', [
                'redirect' => $this->generateUrl('app_checkout_index')
            ]);
        }
        
        $cart = $session->get('cart', []);
        $cartItems = [];
        $totalPrice = 0;
        
        foreach ($cart as $key => $item) {
            $product = $productRepository->find($item['id']);
            if ($product) {
                $cartItems[] = [
                    'product' => $product,
                    'quantity' => $item['quantity'],
                    'colorCode' => $item['colorId'] ?? null,
                    'total' => $product->getPrice() * $item['quantity']
                ];
                $totalPrice += $product->getPrice() * $item['quantity'];
            }
        }
        
        // If cart is empty, redirect to cart page
        if (empty($cartItems)) {
            $this->addFlash('info', 'Your cart is empty.');
            return $this->redirectToRoute('app_cart_index');
        }
        
        // Get all categories for the menu
        $categories = $categoryRepository->findAll();
        
        return $this->render('checkout/index.html.twig', [
            'cart' => $cartItems,
            'totalPrice' => $totalPrice,
            'user' => $user,
            'categories' => $categories,
            'paypal_client_id' => $this->getParameter('paypal_client_id')
        ]);
    }

    #[Route('/process', name: 'process', methods: ['POST'])]
    public function processCheckout(
        Request $request,
        SessionInterface $session,
        EntityManagerInterface $entityManager,
        ProductRepository $productRepository
    ): Response
    {
        // Check if user is authenticated
        $user = $this->getUser();
        if (!$user) {
            return $this->json(['success' => false, 'message' => 'Authentication required'], 401);
        }
        
        $cart = $session->get('cart', []);
        
        if (empty($cart)) {
            return $this->json(['success' => false, 'message' => 'Cart is empty'], 400);
        }
        
        try {
            // Create new order
            $order = new Order();
            $order->setUser($user);
            $order->setStatus('pending');
            $order->setCreatedAt(new \DateTimeImmutable());
            $order->setOrderNumber('ORD-'.time().'-'.uniqid());
            
            $total = 0;
            
            // Process cart items
            foreach ($cart as $key => $item) {
                $product = $productRepository->find($item['id']);
                if (!$product) {
                    continue;
                }

                $orderItem = new OrderItem();
                $orderItem->setOrder($order);
                $orderItem->setProduct($product);
                $orderItem->setQuantity($item['quantity']);
                $orderItem->setPriceAtTime((string)$product->getPrice());
                
                $total += $product->getPrice() * $item['quantity'];
                
                $entityManager->persist($orderItem);
                
                // Update product stock
                $newStock = $product->getStockQuantity() - $item['quantity'];
                $product->setStockQuantity($newStock);
            }
            
            $order->setTotalAmount((string)$total);
            $entityManager->persist($order);
            $entityManager->flush();
            
            // Clear the cart
            $session->remove('cart');
            
            return $this->json([
                'success' => true,
                'message' => 'Order placed successfully',
                'orderId' => $order->getId(),
                'redirectUrl' => $this->generateUrl('app_cart_order_confirmation', ['id' => $order->getId()])
            ]);
            
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Error processing order: ' . $e->getMessage()
            ], 500);
        }
    }
} 