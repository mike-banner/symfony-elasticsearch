<?php
// src/Controller/TestController.php

namespace App\Controller;

use App\Entity\Document;
use App\Entity\User;
use App\Entity\Category;
use App\Service\DocumentUploadService;
use App\Service\ElasticsearchService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class TestController extends AbstractController
{
    #[Route('/test', name: 'test_basic')]
    public function test(
        ElasticsearchService $elasticsearchService,
        EntityManagerInterface $entityManager
    ): Response {
        $output = [];
        
        try {
            // Test 1: Connexion Elasticsearch
            $output[] = "✅ Test Elasticsearch : " . $elasticsearchService->test();
            
            // Test 2: Base de données
            $userCount = $entityManager->getRepository(User::class)->count([]);
            $categoryCount = $entityManager->getRepository(Category::class)->count([]);
            $documentCount = $entityManager->getRepository(Document::class)->count([]);
            
            $output[] = "✅ Base de données connectée";
            $output[] = "- Utilisateurs: $userCount";
            $output[] = "- Catégories: $categoryCount";  
            $output[] = "- Documents: $documentCount";
            
            // Test 3: Dossier uploads
            $uploadDir = '/var/www/html/public/uploads';
            if (is_dir($uploadDir)) {
                $output[] = "✅ Dossier uploads existe: $uploadDir";
            } else {
                $output[] = "❌ Dossier uploads manquant: $uploadDir";
            }
            
            // Test 4: Index Elasticsearch
            $curl = curl_init();
            curl_setopt_array($curl, [
                CURLOPT_URL => 'http://symfony_elasticsearch:9200/documents',
                CURLOPT_RETURNTRANSFER => true,
            ]);
            $response = curl_exec($curl);
            $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
            curl_close($curl);
            
            if ($httpCode === 200) {
                $output[] = "✅ Index Elasticsearch 'documents' existe";
            } else {
                $output[] = "❌ Index Elasticsearch problème (code: $httpCode)";
            }
            
        } catch (\Exception $e) {
            $output[] = "❌ Erreur: " . $e->getMessage();
        }
        
        return new Response('<pre>' . implode("\n", $output) . '</pre>');
    }
}