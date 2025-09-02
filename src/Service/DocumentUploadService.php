<?php

namespace App\Service;

use App\Entity\Document;
use App\Entity\User;
use App\Entity\Category;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class DocumentUploadService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private ContentExtractor $contentExtractor,
        private ElasticsearchService $elasticsearchService,
        private string $uploadDirectory = '/var/www/html/public/uploads'
    ) {
        // Créer le dossier s'il n'existe pas
        if (!is_dir($this->uploadDirectory)) {
            mkdir($this->uploadDirectory, 0755, true);
        }
    }

    public function uploadDocument(
        UploadedFile $file, 
        User $user, 
        ?Category $category = null
    ): Document {
        // Valider le fichier
        $this->validateFile($file);
        
        // Générer un nom unique
        $filename = uniqid() . '.' . $file->guessExtension();
        
        // Déplacer le fichier
        $file->move($this->uploadDirectory, $filename);
        $filePath = $this->uploadDirectory . '/' . $filename;
        
        // Extraire le contenu
        $content = $this->contentExtractor->extractContent($filePath, $file->getMimeType());
        
        // Créer l'entité Document
        $document = new Document();
        $document->setFilename($filename);
        $document->setOriginalName($file->getClientOriginalName());
        $document->setFilePath($filePath);
        $document->setFileSize($file->getSize());
        $document->setMimeType($file->getMimeType());
        $document->setUploadedAt(new \DateTimeImmutable());
        $document->setUser($user);
        $document->setCategory($category);
        
        // Sauvegarder en base
        $this->entityManager->persist($document);
        $this->entityManager->flush();
        
        // Indexer dans Elasticsearch (utilise le service)
        $this->elasticsearchService->indexDocument($document, $content);
        
        return $document;
    }

    public function deleteDocument(Document $document): void
    {
        // Supprimer le fichier physique
        if (file_exists($document->getFilePath())) {
            unlink($document->getFilePath());
        }
        
        // Supprimer de la base
        $this->entityManager->remove($document);
        $this->entityManager->flush();
        
        // Supprimer de l'index Elasticsearch
        $this->deleteFromElasticsearch($document->getId());
    }

    public function searchDocuments(string $query, int $limit = 10): array
    {
        $elasticResults = $this->elasticsearchService->search($query, $limit);
        
        if (!isset($elasticResults['hits']['hits'])) {
            return [];
        }
        
        // Récupérer les IDs des documents trouvés
        $documentIds = [];
        foreach ($elasticResults['hits']['hits'] as $hit) {
            $documentIds[] = $hit['_id'];
        }
        
        // Récupérer les entités complètes depuis la base
        if (empty($documentIds)) {
            return [];
        }
        
        $documents = $this->entityManager
            ->getRepository(Document::class)
            ->createQueryBuilder('d')
            ->where('d.id IN (:ids)')
            ->setParameter('ids', $documentIds)
            ->getQuery()
            ->getResult();
            
        return $documents;
    }

    private function validateFile(UploadedFile $file): void
    {
        // Vérifier la taille (max 10MB)
        if ($file->getSize() > 10 * 1024 * 1024) {
            throw new \InvalidArgumentException('File too large (max 10MB)');
        }
        
        // Vérifier le type MIME
        $allowedMimes = [
            'application/pdf',
            'text/plain',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/msword'
        ];
        
        if (!in_array($file->getMimeType(), $allowedMimes)) {
            throw new \InvalidArgumentException('File type not allowed');
        }
    }

    private function deleteFromElasticsearch(int $documentId): void
    {
        try {
            $curl = curl_init();
            curl_setopt_array($curl, [
                CURLOPT_URL => 'http://symfony_elasticsearch:9200/documents/_doc/' . $documentId,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CUSTOMREQUEST => 'DELETE',
                CURLOPT_HTTPHEADER => [
                    'Content-Type: application/json'
                ]
            ]);
            
            curl_exec($curl);
            curl_close($curl);
            
        } catch (\Exception $e) {
            // Log l'erreur mais ne bloque pas la suppression
        }
    }

    public function getUploadDirectory(): string
    {
        return $this->uploadDirectory;
    }
}