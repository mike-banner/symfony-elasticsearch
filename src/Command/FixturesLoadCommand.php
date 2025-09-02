<?php

namespace App\Command;

use App\Entity\Category;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:fixtures:load',
    description: 'Load sample data',
)]
class FixturesLoadCommand extends Command
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $categories = [
            ['name' => 'Documents', 'slug' => 'documents'],
            ['name' => 'Images', 'slug' => 'images'],
            ['name' => 'Rapports', 'slug' => 'rapports'],
            ['name' => 'Factures', 'slug' => 'factures'],
        ];

        foreach ($categories as $catData) {
            $existing = $this->entityManager
                ->getRepository(Category::class)
                ->findOneBy(['slug' => $catData['slug']]);
                
            if (!$existing) {
                $category = new Category();
                $category->setName($catData['name']);
                $category->setSlug($catData['slug']);
                $this->entityManager->persist($category);
            }
        }

        $this->entityManager->flush();
        $io->success('Categories created successfully!');

        return Command::SUCCESS;
    }
}