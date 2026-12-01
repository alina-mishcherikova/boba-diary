<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261201165813 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Store image filenames without upload directory paths.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("UPDATE bubble_tea SET image_url = SUBSTRING_INDEX(image_url, '/', -1) WHERE image_url IS NOT NULL");
        $this->addSql("UPDATE store SET image_url = SUBSTRING_INDEX(image_url, '/', -1) WHERE image_url IS NOT NULL");
        $this->addSql("UPDATE drink_log SET photo_url = SUBSTRING_INDEX(photo_url, '/', -1) WHERE photo_url IS NOT NULL");
        $this->addSql('ALTER TABLE bubble_tea CHANGE image_url image_name VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE drink_log CHANGE photo_url photo_name VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE store CHANGE image_url image_name VARCHAR(255) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql("UPDATE bubble_tea SET image_name = CONCAT('/uploads/catalog/', image_name) WHERE image_name IS NOT NULL");
        $this->addSql("UPDATE store SET image_name = CONCAT('/uploads/catalog/', image_name) WHERE image_name IS NOT NULL");
        $this->addSql("UPDATE drink_log SET photo_name = CONCAT('/uploads/diary/', photo_name) WHERE photo_name IS NOT NULL");
        $this->addSql('ALTER TABLE bubble_tea CHANGE image_name image_url VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE drink_log CHANGE photo_name photo_url VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE store CHANGE image_name image_url VARCHAR(255) DEFAULT NULL');
    }
}
