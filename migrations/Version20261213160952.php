<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261213160952 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE drink_log ADD user_id_id INT DEFAULT NULL, ADD currency_id INT DEFAULT NULL, ADD bubble_store_id INT NOT NULL');
        $this->addSql('ALTER TABLE drink_log ADD CONSTRAINT FK_28D1DD889D86650F FOREIGN KEY (user_id_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE drink_log ADD CONSTRAINT FK_28D1DD8838248176 FOREIGN KEY (currency_id) REFERENCES currency (id)');
        $this->addSql('ALTER TABLE drink_log ADD CONSTRAINT FK_28D1DD88A76ED395 FOREIGN KEY (user_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE drink_log ADD CONSTRAINT FK_28D1DD88EC3A852B FOREIGN KEY (bubble_store_id) REFERENCES store (id)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_28D1DD8838248176 ON drink_log (currency_id)');
        $this->addSql('CREATE INDEX IDX_28D1DD889D86650F ON drink_log (user_id_id)');
        $this->addSql('CREATE INDEX IDX_28D1DD88A76ED395 ON drink_log (user_id)');
        $this->addSql('CREATE INDEX IDX_28D1DD88EC3A852B ON drink_log (bubble_store_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE drink_log DROP FOREIGN KEY FK_28D1DD889D86650F');
        $this->addSql('ALTER TABLE drink_log DROP FOREIGN KEY FK_28D1DD8838248176');
        $this->addSql('ALTER TABLE drink_log DROP FOREIGN KEY FK_28D1DD88A76ED395');
        $this->addSql('ALTER TABLE drink_log DROP FOREIGN KEY FK_28D1DD88EC3A852B');
        $this->addSql('DROP INDEX UNIQ_28D1DD8838248176 ON drink_log');
        $this->addSql('DROP INDEX IDX_28D1DD889D86650F ON drink_log');
        $this->addSql('DROP INDEX IDX_28D1DD88A76ED395 ON drink_log');
        $this->addSql('DROP INDEX IDX_28D1DD88EC3A852B ON drink_log');
        $this->addSql('ALTER TABLE drink_log DROP user_id_id, DROP currency_id, DROP bubble_store_id');
    }
}
