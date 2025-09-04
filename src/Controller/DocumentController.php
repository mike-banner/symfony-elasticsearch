<?php

namespace App\Controller;

use App\Entity\Document;
use App\Entity\User;
use App\Entity\Category;
use App\Service\DocumentUploadService;
use App\Service\ElasticsearchService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/documents')]
class DocumentController extends AbstractController
{
    public function __construct(
        private DocumentUploadService $uploadService,
        private ElasticsearchService $elasticsearchService,
        private EntityManagerInterface $entityManager
    ) {
    }

    /**
     * Page d'accueil avec liste des documents et formulaire de recherche
     */
    #[Route('/', name: 'documents_index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $query = $request->query->get('q', '');
        $documents = [];

        if (!empty($query)) {
            // Recherche avec Elasticsearch
            $documents = $this->uploadService->searchDocuments($query);
        } else {
            // Liste tous les documents
            $documents = $this->entityManager
                ->getRepository(Document::class)
                ->findBy([], ['uploadedAt' => 'DESC'], 20);
        }

        $categories = $this->entityManager
            ->getRepository(Category::class)
            ->findAll();

        return $this->render('document/index.html.twig', [
            'documents' => $documents,
            'categories' => $categories,
            'query' => $query
        ]);
    }

    /**
     * Upload d'un nouveau document
     */
    #[Route('/upload', name: 'documents_upload', methods: ['POST'])]
    public function upload(Request $request): Response
    {
        try {
            /** @var UploadedFile $file */
            $file = $request->files->get('document');
            
            if (!$file) {
                $this->addFlash('error', 'Aucun fichier sélectionné');
                return $this->redirectToRoute('documents_index');
            }

            // Récupérer l'utilisateur (pour l'instant on crée un utilisateur par défaut)
            $user = $this->getOrCreateDefaultUser();
            
            // Récupérer la catégorie si sélectionnée
            $categoryId = $request->request->get('category');
            $category = null;
            if ($categoryId) {
                $category = $this->entityManager
                    ->getRepository(Category::class)
                    ->find($categoryId);
            }

            // Upload du document
            $document = $this->uploadService->uploadDocument($file, $user, $category);

            $this->addFlash('success', 'Document uploadé avec succès !');
            
        } catch (\Exception $e) {
            $this->addFlash('error', 'Erreur lors de l\'upload : ' . $e->getMessage());
        }

        return $this->redirectToRoute('documents_index');
    }

    /**
     * API de recherche (pour AJAX)
     */
    #[Route('/api/search', name: 'documents_api_search', methods: ['GET'])]
    public function apiSearch(Request $request): JsonResponse
    {
        $query = $request->query->get('q', '');
        
        if (empty($query)) {
            return new JsonResponse(['documents' => []]);
        }

        try {
            $documents = $this->uploadService->searchDocuments($query);
            
            $results = array_map(function (Document $doc) {
                return [
                    'id' => $doc->getId(),
                    'filename' => $doc->getOriginalName(),
                    'category' => $doc->getCategory()?->getName(),
                    'size' => $this->formatFileSize($doc->getFileSize()),
                    'uploaded_at' => $doc->getUploadedAt()->format('d/m/Y H:i'),
                    'download_url' => $this->generateUrl('documents_download', ['id' => $doc->getId()])
                ];
            }, $documents);

            return new JsonResponse(['documents' => $results]);
            
        } catch (\Exception $e) {
            return new JsonResponse(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Télécharger un document
     */
    #[Route('/{id}/download', name: 'documents_download', methods: ['GET'])]
    public function download(Document $document): Response
    {
        if (!file_exists($document->getFilePath())) {
            throw $this->createNotFoundException('Fichier non trouvé');
        }

        return $this->file($document->getFilePath(), $document->getOriginalName());
    }

    /**
     * Supprimer un document
     */
    #[Route('/{id}/delete', name: 'documents_delete', methods: ['POST'])]
    public function delete(Document $document): Response
    {
        try {
            // La méthode deleteDocument n'existe pas encore dans DocumentUploadService
            // On va la créer ou la simuler ici
            
            // Supprimer le fichier physique
            if (file_exists($document->getFilePath())) {
                unlink($document->getFilePath());
            }
            
            // Supprimer de la base
            $this->entityManager->remove($document);
            $this->entityManager->flush();
            
            $this->addFlash('success', 'Document supprimé avec succès !');
            
        } catch (\Exception $e) {
            $this->addFlash('error', 'Erreur lors de la suppression : ' . $e->getMessage());
        }

        return $this->redirectToRoute('documents_index');
    }

    /**
     * Statistiques Elasticsearch
     */
    #[Route('/stats', name: 'documents_stats', methods: ['GET'])]
    public function stats(): JsonResponse
    {
        try {
            $stats = $this->elasticsearchService->getStats();
            return new JsonResponse($stats);
        } catch (\Exception $e) {
            return new JsonResponse(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Créer ou récupérer un utilisateur par défaut (temporaire)
     */
    private function getOrCreateDefaultUser(): User
    {
        $userRepo = $this->entityManager->getRepository(User::class);
        $user = $userRepo->findOneBy(['email' => 'admin@test.com']);
        
        if (!$user) {
            $user = new User();
            $user->setEmail('admin@test.com');
            $user->setName('Admin');
            
            $this->entityManager->persist($user);
            $this->entityManager->flush();
        }
        
        return $user;
    }

    /**
     * Formater la taille des fichiers
     */
    private function formatFileSize(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        
        $bytes /= pow(1024, $pow);
        
        return round($bytes, 2) . ' ' . $units[$pow];
    }
}