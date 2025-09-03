<?php

namespace App\Service;

use Elastic\Elasticsearch\ClientBuilder;
use App\Entity\Document;

class ElasticsearchService
{
    public function createIndex(): void
    {
        try {
            $indexName = 'documents';
            
            $curl = curl_init();
            curl_setopt_array($curl, [
                CURLOPT_URL => 'http://symfony_elasticsearch:9200/documents',
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CUSTOMREQUEST => 'PUT',
                CURLOPT_POSTFIELDS => json_encode([
                    'mappings' => [
                        'properties' => [
                            'filename' => ['type' => 'text'],
                            'original_name' => ['type' => 'text'],
                            'content' => ['type' => 'text'],
                            'mime_type' => ['type' => 'keyword'],
                            'file_size' => ['type' => 'integer'],
                            'category' => ['type' => 'keyword'],
                            'user_name' => ['type' => 'keyword'],
                            'uploaded_at' => ['type' => 'date']
                        ]
                    ]
                ]),
                CURLOPT_HTTPHEADER => [
                    'Content-Type: application/json'
                ]
            ]);
            
            curl_exec($curl);
            curl_close($curl);
            
        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * Rechercher des documents
     */
    public function search(string $query, int $size = 10): array
    {
        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => 'http://symfony_elasticsearch:9200/documents/_search',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => json_encode([
                'query' => [
                    'multi_match' => [
                        'query' => $query,
                        'fields' => ['filename^2', 'original_name^2', 'content']
                    ]
                ],
                'size' => $size
            ]),
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json'
            ]
        ]);
        
        $response = curl_exec($curl);
        curl_close($curl);
        
        return json_decode($response, true);
    }

    /**
     * Indexer un document
     */
    public function indexDocument(Document $document, ?string $content): void
    {
        $data = [
            'filename' => $document->getFilename(),
            'original_name' => $document->getOriginalName(),
            'content' => $content,
            'mime_type' => $document->getMimeType(),
            'file_size' => $document->getFileSize(),
            'category' => $document->getCategory()?->getName(),
            'user_name' => $document->getUser()->getName(),
            'uploaded_at' => $document->getUploadedAt()->format('c')
        ];
        
        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => 'http://symfony_elasticsearch:9200/documents/_doc/' . $document->getId(),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => 'PUT',
            CURLOPT_POSTFIELDS => json_encode($data),
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json'
            ]
        ]);
        
        curl_exec($curl);
        curl_close($curl);
    }

    /**
     * Obtenir les statistiques
     */
    public function getStats(): array
    {
        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => 'http://symfony_elasticsearch:9200/documents/_search',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => json_encode([
                'size' => 0,
                'aggs' => [
                    'categories' => [
                        'terms' => ['field' => 'category']
                    ],
                    'mime_types' => [
                        'terms' => ['field' => 'mime_type']
                    ]
                ]
            ]),
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json'
            ]
        ]);
        
        $response = curl_exec($curl);
        curl_close($curl);
        
        return json_decode($response, true);
    }

    // Dans src/Service/ElasticsearchService.php, ajoute cette méthode :

public function test(): string
{
    try {
        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => 'http://elasticsearch:9200/',
            CURLOPT_RETURNTRANSFER => true,
        ]);
        
        $response = curl_exec($curl);
        $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);
        
        if ($httpCode === 200) {
            return "Elasticsearch connecté !";
        } else {
            return "Elasticsearch erreur (code: $httpCode)";
        }
        
    } catch (\Exception $e) {
        return "Erreur: " . $e->getMessage();
    }
}
}