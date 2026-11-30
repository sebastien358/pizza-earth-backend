<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261130190911 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE slot_hold ADD staff_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE slot_hold ADD CONSTRAINT FK_C1E3A790D4D57CD FOREIGN KEY (staff_id) REFERENCES staff (id)');
        $this->addSql('CREATE INDEX IDX_C1E3A790D4D57CD ON slot_hold (staff_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE slot_hold DROP FOREIGN KEY FK_C1E3A790D4D57CD');
        $this->addSql('DROP INDEX IDX_C1E3A790D4D57CD ON slot_hold');
        $this->addSql('ALTER TABLE slot_hold DROP staff_id');
    }
}
