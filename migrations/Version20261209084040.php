<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261209084040 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE report (id INT AUTO_INCREMENT NOT NULL, reason INT NOT NULL, created_at DATETIME NOT NULL, review_at DATETIME DEFAULT NULL, author_id INT NOT NULL, bubble_tea_id INT DEFAULT NULL, store_id INT DEFAULT NULL, review_by_id INT DEFAULT NULL, INDEX IDX_C42F7784F675F31B (author_id), INDEX IDX_C42F77842CA25A58 (bubble_tea_id), INDEX IDX_C42F7784B092A811 (store_id), INDEX IDX_C42F7784B9690C1F (review_by_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE report ADD CONSTRAINT FK_C42F7784F675F31B FOREIGN KEY (author_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE report ADD CONSTRAINT FK_C42F77842CA25A58 FOREIGN KEY (bubble_tea_id) REFERENCES bubble_tea (id)');
        $this->addSql('ALTER TABLE report ADD CONSTRAINT FK_C42F7784B092A811 FOREIGN KEY (store_id) REFERENCES store (id)');
        $this->addSql('ALTER TABLE report ADD CONSTRAINT FK_C42F7784B9690C1F FOREIGN KEY (review_by_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE bubble_tea ADD hidden_by_moderation TINYINT DEFAULT 0 NOT NULL');
        $this->addSql('ALTER TABLE store ADD hidden_by_moderation TINYINT DEFAULT 0 NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE report DROP FOREIGN KEY FK_C42F7784F675F31B');
        $this->addSql('ALTER TABLE report DROP FOREIGN KEY FK_C42F77842CA25A58');
        $this->addSql('ALTER TABLE report DROP FOREIGN KEY FK_C42F7784B092A811');
        $this->addSql('ALTER TABLE report DROP FOREIGN KEY FK_C42F7784B9690C1F');
        $this->addSql('DROP TABLE report');
        $this->addSql('ALTER TABLE bubble_tea DROP hidden_by_moderation');
        $this->addSql('ALTER TABLE store DROP hidden_by_moderation');
    }
}
