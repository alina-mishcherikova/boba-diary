<?php

namespace App\Service;

use App\Entity\BubbleTea;
use App\Entity\DrinkLog;
use App\Entity\Store;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final class PhotoSubmission
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        #[Autowire('%kernel.project_dir%/public')] private string $publicDirectory,
    ) {
    }

    public function save(Store|BubbleTea|DrinkLog $entry, ?UploadedFile $photo): void
    {
        $file = null;
        try {
            if (null !== $photo) {
                $name = bin2hex(random_bytes(16)).'.'.$photo->guessExtension();
                $directory = $entry instanceof DrinkLog ? '/uploads/diary' : '/uploads/catalog';
                $file = $photo->move($this->publicDirectory.$directory, $name);

                if ($entry instanceof DrinkLog) {
                    $entry->setPhotoUrl($directory.'/'.$name);
                } else {
                    $entry->setImageUrl($directory.'/'.$name);
                }
            }

            $this->entityManager->persist($entry);
            $this->entityManager->flush();
        } catch (\Throwable $error) {
            if (null !== $file) {
                @unlink($file->getPathname());
            }

            throw $error;
        }
    }
}
