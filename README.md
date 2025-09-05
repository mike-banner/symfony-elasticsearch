Système de gestion documentaire développé avec Symfony 6, Elasticsearch et PostgreSQL. Application web permettant l'upload, l'indexation et la recherche full-text dans les documents.
Fonctionnalités Réalisées

Stack Technique

Backend : Symfony 6, PHP 8.2
Base de données : PostgreSQL 15 / MariaDB 10.11
Recherche : Elasticsearch 8.15
Frontend : Twig, Tailwind CSS, JavaScript
Infrastructure : Docker Compose

Installation & Usage
bash# Cloner le projet
git clone [repository-url]

# Lancer l'environnement Docker
docker-compose up -d

# Initialiser Elasticsearch
docker exec -it symfony_app php bin/console app:elasticsearch:init

# Charger les données de test
docker exec -it symfony_app php bin/console app:fixtures:load

# Accéder à l'application
http://localhost:8080/documents


1. Architecture & Configuration

Configuration Docker avec Symfony, PostgreSQL, Elasticsearch et phpMyAdmin
Structure MVC avec entités Doctrine (Document, User, Category)
Services d'injection de dépendances avec autowiring
Gestion des environnements et configurations

2. Gestion des Fichiers

Upload sécurisé de documents (PDF, TXT, DOC, DOCX)
Validation des types MIME et taille de fichiers
Stockage organisé avec noms de fichiers uniques
Extraction automatique du contenu textuel des documents

3. Base de Données

Modélisation relationnelle avec Doctrine ORM
Migrations automatisées de schéma
Relations Many-to-One entre entités
Gestion des utilisateurs et catégories

4. Recherche Elasticsearch

Index optimisé avec mapping personnalisé
Recherche full-text dans le contenu des documents
Requêtes multi-champs avec scoring
API REST pour l'indexation et la recherche

5. Interface Utilisateur

Templates Twig avec design responsive (Tailwind CSS)
Formulaires d'upload avec gestion d'erreurs
Interface de recherche en temps réel
Messages flash et retours utilisateur

6. Services Métier

DocumentUploadService : gestion complète de l'upload
ContentExtractor : extraction de texte (PDF, Word)
ElasticsearchService : indexation et recherche
Gestion des erreurs et rollback automatique
