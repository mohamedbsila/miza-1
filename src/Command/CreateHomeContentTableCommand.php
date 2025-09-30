<?php

namespace App\Command;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Style\SymfonyStyle;
use DateTimeImmutable;

class CreateHomeContentTableCommand extends Command
{
    protected static $defaultName = 'app:create-home-content-table';
    protected static $defaultDescription = 'Creates the home_content table and populates it with initial data';

    private Connection $connection;

    public function __construct(Connection $connection)
    {
        parent::__construct();
        $this->connection = $connection;
    }

    protected function configure(): void
    {
        $this->setDescription(self::$defaultDescription);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        
        try {
            // Drop table if exists
            try {
                $this->connection->executeStatement('DROP TABLE IF EXISTS home_content');
                $io->info('Dropped existing home_content table');
            } catch (\Exception $e) {
                // Ignore error
            }
            
            // Create the table with proper datetime_immutable type
            $this->connection->executeStatement('
                CREATE TABLE home_content (
                    id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, 
                    section VARCHAR(255) NOT NULL, 
                    image VARCHAR(255) DEFAULT NULL, 
                    title VARCHAR(255) DEFAULT NULL, 
                    description CLOB DEFAULT NULL, 
                    button_text VARCHAR(255) DEFAULT NULL, 
                    updated_at DATETIME NOT NULL --(DC2Type:datetime_immutable)
                )
            ');
            
            $io->success('Created home_content table');
            
            // Insert default data
            $timestamp = new DateTimeImmutable();
            $formattedTimestamp = $timestamp->format('Y-m-d H:i:s');
            
            $sections = [
                ['hero', 'Welcome to Our Store', 'Discover amazing products for your home', 'Shop Now', 'uploads/home/hero.jpg'],
                ['icons', 'Our Features', 'What makes us special', 'Learn More', 'uploads/home/icons.jpg'],
                ['spotlight', 'The Spotlight', 'Featured articles and news', 'View More', 'uploads/home/spotlight.jpg'],
                ['shop', 'Shop by Category', 'Find what you need', 'All Categories', 'uploads/home/shop.jpg'],
                ['explore', 'Explore Our Products', 'Discover what\'s new', 'View All', 'uploads/home/explore.jpg']
            ];
            
            foreach ($sections as $section) {
                $this->connection->executeStatement(
                    'INSERT INTO home_content (section, title, description, button_text, image, updated_at) VALUES (?, ?, ?, ?, ?, ?)',
                    [$section[0], $section[1], $section[2], $section[3], $section[4], $formattedTimestamp]
                );
            }
            
            $io->success('Populated home_content table with initial data');
            
            return Command::SUCCESS;
        } catch (\Exception $e) {
            $io->error('Error: ' . $e->getMessage());
            return Command::FAILURE;
        }
    }
}