<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261213162521 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Link drink logs to their menu item and paid currency; drop duplicate user, store and currency columns';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE drink_log DROP FOREIGN KEY `FK_28D1DD8838248176`');
        $this->addSql('ALTER TABLE drink_log DROP FOREIGN KEY `FK_28D1DD889D86650F`');
        $this->addSql('ALTER TABLE drink_log DROP FOREIGN KEY `FK_28D1DD88EC3A852B`');
        $this->addSql('DROP INDEX IDX_28D1DD88EC3A852B ON drink_log');
        $this->addSql('DROP INDEX IDX_28D1DD889D86650F ON drink_log');
        $this->addSql('DROP INDEX UNIQ_28D1DD8838248176 ON drink_log');
        $this->addSql('ALTER TABLE drink_log DROP user_id_id, DROP currency_id, DROP bubble_store_id');
        $this->addSql('UPDATE drink_log SET paid_currency_id = NULL WHERE paid_currency_id IS NOT NULL AND paid_currency_id NOT IN (SELECT id FROM currency)');
        $this->addSql('ALTER TABLE drink_log ADD CONSTRAINT FK_28D1DD88D01C7C6 FOREIGN KEY (store_bubble_tea_id) REFERENCES store_bubble_tea (id)');
        $this->addSql('ALTER TABLE drink_log ADD CONSTRAINT FK_28D1DD8839955301 FOREIGN KEY (paid_currency_id) REFERENCES currency (id)');
        $this->addSql('CREATE INDEX IDX_28D1DD88D01C7C6 ON drink_log (store_bubble_tea_id)');
        $this->addSql('CREATE INDEX IDX_28D1DD8839955301 ON drink_log (paid_currency_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE drink_log DROP FOREIGN KEY FK_28D1DD88D01C7C6');
        $this->addSql('ALTER TABLE drink_log DROP FOREIGN KEY FK_28D1DD8839955301');
        $this->addSql('DROP INDEX IDX_28D1DD88D01C7C6 ON drink_log');
        $this->addSql('DROP INDEX IDX_28D1DD8839955301 ON drink_log');
        $this->addSql('ALTER TABLE drink_log ADD user_id_id INT DEFAULT NULL, ADD currency_id INT DEFAULT NULL, ADD bubble_store_id INT NOT NULL');
        $this->addSql('ALTER TABLE drink_log ADD CONSTRAINT `FK_28D1DD8838248176` FOREIGN KEY (currency_id) REFERENCES currency (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('ALTER TABLE drink_log ADD CONSTRAINT `FK_28D1DD889D86650F` FOREIGN KEY (user_id_id) REFERENCES user (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('ALTER TABLE drink_log ADD CONSTRAINT `FK_28D1DD88EC3A852B` FOREIGN KEY (bubble_store_id) REFERENCES store (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('CREATE INDEX IDX_28D1DD88EC3A852B ON drink_log (bubble_store_id)');
        $this->addSql('CREATE INDEX IDX_28D1DD889D86650F ON drink_log (user_id_id)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_28D1DD8838248176 ON drink_log (currency_id)');
    }
}
