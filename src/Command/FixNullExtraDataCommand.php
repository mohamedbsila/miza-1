<?php

namespace App\Command;

use App\Entity\HomeContent;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:fix-null-extra-data',
    description: 'Fix any HomeContent records with null extraData',
)]
class FixNullExtraDataCommand extends Command
{
    private EntityManagerInterface $entityManager;

    public function __construct(EntityManagerInterface $entityManager)
    {
        parent::__construct();
        $this->entityManager = $entityManager;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        
        $homeContentRepository = $this->entityManager->getRepository(HomeContent::class);
        $homeContents = $homeContentRepository->findAll();
        
        $count = 0;
        foreach ($homeContents as $content) {
            // Using reflection to check the raw value since getExtraData() now has a null coalescing operator
            $reflectionClass = new \ReflectionClass($content);
            $property = $reflectionClass->getProperty('extraData');
            $property->setAccessible(true);
            $rawValue = $property->getValue($content);
            
            if ($rawValue === null) {
                $content->setExtraData([]);
                $count++;
            }
        }
        
        $this->entityManager->flush();
        
        $io->success(sprintf('Fixed %d HomeContent records with null extraData', $count));
        return Command::SUCCESS;
    }
} 