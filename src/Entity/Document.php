<?php

namespace App\Entity;

use App\Repository\DocumentRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: DocumentRepository::class)]
class Document
{
   #[ORM\Id]
   #[ORM\GeneratedValue]
   #[ORM\Column]
   private ?int $id = null;

   #[ORM\Column(length: 255)]
   private ?string $filename = null;

   #[ORM\Column(length: 255)]
   private ?string $originalName = null;

   #[ORM\Column(length: 500)]
   private ?string $filePath = null;

   #[ORM\Column]
   private ?int $fileSize = null;

   #[ORM\Column(length: 100)]
   private ?string $mimeType = null;

   #[ORM\Column]
   private ?\DateTimeImmutable $uploadedAt = null;

   #[ORM\ManyToOne(inversedBy: 'documents')]
   #[ORM\JoinColumn(nullable: false)]
   private ?User $user = null;

   #[ORM\ManyToOne(inversedBy: 'documents')]
   private ?Category $category = null;

   public function getId(): ?int
   {
       return $this->id;
   }

   public function getFilename(): ?string
   {
       return $this->filename;
   }

   public function setFilename(string $filename): static
   {
       $this->filename = $filename;
       return $this;
   }

   public function getOriginalName(): ?string
   {
       return $this->originalName;
   }

   public function setOriginalName(string $originalName): static
   {
       $this->originalName = $originalName;
       return $this;
   }

   public function getFilePath(): ?string
   {
       return $this->filePath;
   }

   public function setFilePath(string $filePath): static
   {
       $this->filePath = $filePath;
       return $this;
   }

   public function getFileSize(): ?int
   {
       return $this->fileSize;
   }

   public function setFileSize(int $fileSize): static
   {
       $this->fileSize = $fileSize;
       return $this;
   }

   public function getMimeType(): ?string
   {
       return $this->mimeType;
   }

   public function setMimeType(string $mimeType): static
   {
       $this->mimeType = $mimeType;
       return $this;
   }

   public function getUploadedAt(): ?\DateTimeImmutable
   {
       return $this->uploadedAt;
   }

   public function setUploadedAt(\DateTimeImmutable $uploadedAt): static
   {
       $this->uploadedAt = $uploadedAt;
       return $this;
   }

   public function getUser(): ?User
   {
       return $this->user;
   }

   public function setUser(?User $user): static
   {
       $this->user = $user;
       return $this;
   }

   public function getCategory(): ?Category
   {
       return $this->category;
   }

   public function setCategory(?Category $category): static
   {
       $this->category = $category;
       return $this;
   }
}