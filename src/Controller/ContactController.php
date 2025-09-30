<?php

namespace App\Controller;

use App\Entity\ContactMessage;
use App\Entity\User;
use App\Form\ContactMessageType;
use App\Repository\CategoryRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class ContactController extends AbstractController
{
    #[Route('/contact', name: 'app_contact')]
    public function index(Request $request, CategoryRepository $categoryRepository, EntityManagerInterface $entityManager): Response
    {
        // Create a new contact message
        $contactMessage = new ContactMessage();
        
        // Pre-fill user data if logged in
        $user = $this->getUser();
        if ($user instanceof User) {
            // Set name from first and last name if available
            $firstName = $user->getFirstName();
            $lastName = $user->getLastName();
            if ($firstName || $lastName) {
                $contactMessage->setName(trim(($firstName ?? '') . ' ' . ($lastName ?? '')));
            }
            
            // Set email
            $contactMessage->setEmail($user->getEmail());
            
            // Link to user
            $contactMessage->setUser($user);
        }
        
        // Create form
        $form = $this->createForm(ContactMessageType::class, $contactMessage);
        $form->handleRequest($request);
        
        // Process form submission
        if ($form->isSubmitted() && $form->isValid()) {
            // Save the message to the database
            $entityManager->persist($contactMessage);
            $entityManager->flush();
            
            // Add a flash message
            $this->addFlash('success', 'Your message has been sent successfully! We will get back to you soon.');
            
            // Redirect to avoid form resubmission
            return $this->redirectToRoute('app_contact');
        }
        
        // Get all categories for the menu - ensure this is always set and not null
        $categories = $categoryRepository->findAll();
        if ($categories === null) {
            $categories = [];
        }
        
        return $this->render('contact/index.html.twig', [
            'categories' => $categories,
            'form' => $form->createView(),
            'user' => $user,
        ]);
    }
} 