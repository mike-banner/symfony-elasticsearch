<?php

namespace App\Command;

use App\Service\ElasticsearchService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:elasticsearch:init',
    description: 'Initialize Elasticsearch index for documents',
)]
class ElasticsearchInitCommand extends Command
{
    public function __construct(
        private ElasticsearchService $elasticsearchService
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        try {
            $io->info('Creating Elasticsearch index...');
            $this->elasticsearchService->createIndex();
            $io->success('Elasticsearch index created successfully!');
            
            return Command::SUCCESS;
        } catch (\Exception $e) {
            $io->error('Error creating index: ' . $e->getMessage());
            return Command::FAILURE;
        }
    }
}