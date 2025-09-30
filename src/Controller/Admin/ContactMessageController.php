<?php

namespace App\Controller\Admin;

use App\Entity\ContactMessage;
use App\Repository\ContactMessageRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/admin/contact-messages')]
class ContactMessageController extends AbstractController
{
    #[Route('/', name: 'app_admin_contact_message_index', methods: ['GET'])]
    public function index(ContactMessageRepository $contactMessageRepository): Response
    {
        // Get all messages ordered by creation date
        $messages = $contactMessageRepository->findAllOrdered();
        
        // Count unread messages
        $unreadCount = count($contactMessageRepository->findUnread());
        
        return $this->render('admin/contact_message/index.html.twig', [
            'contact_messages' => $messages,
            'unread_count' => $unreadCount,
        ]);
    }

    #[Route('/{id}', name: 'app_admin_contact_message_show', methods: ['GET'])]
    public function show(ContactMessage $contactMessage, EntityManagerInterface $entityManager): Response
    {
        // Mark the message as read if it's not already
        if (!$contactMessage->isIsRead()) {
            $contactMessage->setIsRead(true);
            $entityManager->flush();
        }
        
        return $this->render('admin/contact_message/show.html.twig', [
            'contact_message' => $contactMessage,
        ]);
    }

    #[Route('/{id}/delete', name: 'app_admin_contact_message_delete', methods: ['POST'])]
    public function delete(Request $request, ContactMessage $contactMessage, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$contactMessage->getId(), $request->request->get('_token'))) {
            $entityManager->remove($contactMessage);
            $entityManager->flush();
            
            $this->addFlash('success', 'Message deleted successfully.');
        }

        return $this->redirectToRoute('app_admin_contact_message_index', [], Response::HTTP_SEE_OTHER);
    }
    
    #[Route('/{id}/toggle-read', name: 'app_admin_contact_message_toggle_read', methods: ['POST'])]
    public function toggleRead(ContactMessage $contactMessage, EntityManagerInterface $entityManager): Response
    {
        // Toggle the read status
        $contactMessage->setIsRead(!$contactMessage->isIsRead());
        $entityManager->flush();
        
        // Return JSON response for AJAX calls
        return $this->json([
            'success' => true,
            'isRead' => $contactMessage->isIsRead(),
        ]);
    }
} 