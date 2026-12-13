<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261213163503 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Split drink log notes into a headline and a description';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE drink_log ADD headline VARCHAR(120) DEFAULT NULL, CHANGE note description LONGTEXT DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        // Keep the headline by folding it back into the single note column.
        $this->addSql("UPDATE drink_log SET description = CONCAT_WS('\\n\\n', NULLIF(headline, ''), NULLIF(description, '')) WHERE headline IS NOT NULL AND headline <> ''");
        $this->addSql('ALTER TABLE drink_log DROP headline, CHANGE description note LONGTEXT DEFAULT NULL');
    }
}
