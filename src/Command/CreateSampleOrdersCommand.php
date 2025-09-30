<?php

namespace App\Command;

use App\Entity\Order;
use App\Entity\OrderItem;
use App\Entity\Product;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:create-sample-orders',
    description: 'Creates sample orders for testing',
)]
class CreateSampleOrdersCommand extends Command
{
    private $entityManager;

    public function __construct(EntityManagerInterface $entityManager)
    {
        parent::__construct();
        $this->entityManager = $entityManager;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        
        // Check if we have products
        $productRepository = $this->entityManager->getRepository(Product::class);
        $products = $productRepository->findAll();
        
        if (empty($products)) {
            $io->error('No products found. Please load products first with app:load-products');
            return Command::FAILURE;
        }
        
        // Get or create a user for the orders
        $userRepository = $this->entityManager->getRepository(User::class);
        $user = $userRepository->findOneBy([]);
        
        if (!$user) {
            $io->note('No users found. Creating a test user.');
            $user = new User();
            $user->setEmail('test@example.com');
            $user->setPassword('password');
            $user->setRoles(['ROLE_USER']);
            $this->entityManager->persist($user);
            $this->entityManager->flush();
        }
        
        // Create sample orders
        $orderCount = 5;
        $io->note("Creating $orderCount sample orders...");
        
        $statuses = ['pending', 'processing', 'completed', 'cancelled'];
        $orderNumbers = [];
        
        for ($i = 1; $i <= $orderCount; $i++) {
            $order = new Order();
            
            // Generate a unique order number
            do {
                $orderNumber = 'ORD-' . date('Ymd') . '-' . sprintf('%04d', rand(1, 9999));
            } while (in_array($orderNumber, $orderNumbers));
            
            $orderNumbers[] = $orderNumber;
            
            $order->setOrderNumber($orderNumber);
            $order->setUser($user);
            $order->setStatus($statuses[array_rand($statuses)]);
            
            // Set shipping and billing addresses
            $order->setShippingAddress("123 Test Street\nApt 456\nTest City, TS 12345");
            $order->setBillingAddress("123 Test Street\nApt 456\nTest City, TS 12345");
            
            // Add 1-3 random products to the order
            $itemCount = rand(1, 3);
            $totalAmount = 0;
            
            for ($j = 0; $j < $itemCount; $j++) {
                $product = $products[array_rand($products)];
                $quantity = rand(1, 3);
                
                $orderItem = new OrderItem();
                $orderItem->setOrder($order);
                $orderItem->setProduct($product);
                $orderItem->setQuantity($quantity);
                $orderItem->setPriceAtTime($product->getPrice());
                
                $order->addItem($orderItem);
                $totalAmount += $product->getPrice() * $quantity;
                
                $this->entityManager->persist($orderItem);
            }
            
            $order->setTotalAmount((string)$totalAmount);
            $this->entityManager->persist($order);
        }
        
        $this->entityManager->flush();
        
        $io->success("Successfully created $orderCount sample orders!");
        
        return Command::SUCCESS;
    }
} 