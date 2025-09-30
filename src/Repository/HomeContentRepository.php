<?php

namespace App\Repository;

use App\Entity\HomeContent;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<HomeContent>
 */
class HomeContentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, HomeContent::class);
    }

    public function findBySection(string $section): ?HomeContent
    {
        return $this->findOneBy(['section' => $section]);
    }

    public function getAllContent(): array
    {
        $content = [];
        $sections = [
            'hero',
            'icons',
            'explore',
            'shop',
            'spotlight',
            'systems',
            'architectural'
        ];

        foreach ($sections as $section) {
            $sectionContent = $this->findBySection($section);
            if ($sectionContent) {
                if ($section === 'shop') {
                    $content[$section] = [
                        'title' => $sectionContent->getTitle(),
                        'description' => $sectionContent->getDescription(),
                        'buttonText' => $sectionContent->getButtonText(),
                        'image1' => $sectionContent->getImage(),
                        'image2' => $sectionContent->getImage2(),
                        'image3' => $sectionContent->getImage3(),
                    ];
                } else if ($section === 'spotlight') {
                    // Get spotlight main content
                    $content[$section] = [
                        'title' => $sectionContent->getTitle() ?: 'The Spotlight',
                    ];
                    
                    // Get spotlight item contents
                    for ($i = 1; $i <= 3; $i++) {
                        $itemSection = 'spotlight_item' . $i;
                        $itemContent = $this->findBySection($itemSection);
                        
                        if ($itemContent) {
                            $content[$section]['item' . $i] = [
                                'image' => $itemContent->getImage(),
                                'title' => $itemContent->getTitle(),
                                'subtitle' => $itemContent->getSubtitle(),
                                'description' => $itemContent->getDescription(),
                            ];
                        }
                    }
                } else {
                    $content[$section] = [
                        'image' => $sectionContent->getImage(),
                        'title' => $sectionContent->getTitle(),
                        'description' => $sectionContent->getDescription(),
                        'buttonText' => $sectionContent->getButtonText(),
                    ];
                }
            }
        }

        return $content;
    }
}