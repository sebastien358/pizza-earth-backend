<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261130145129 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE `order` ADD staff_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE `order` ADD CONSTRAINT FK_F5299398D4D57CD FOREIGN KEY (staff_id) REFERENCES staff (id)');
        $this->addSql('CREATE INDEX IDX_F5299398D4D57CD ON `order` (staff_id)');
        $this->addSql('ALTER TABLE staff ADD name VARCHAR(50) NOT NULL, ADD is_available TINYINT NOT NULL, ADD role VARCHAR(50) NOT NULL, ADD created_at DATETIME NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE `order` DROP FOREIGN KEY FK_F5299398D4D57CD');
        $this->addSql('DROP INDEX IDX_F5299398D4D57CD ON `order`');
        $this->addSql('ALTER TABLE `order` DROP staff_id');
        $this->addSql('ALTER TABLE staff DROP name, DROP is_available, DROP role, DROP created_at');
    }
}
