<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260410191629 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE special_hours (id INT AUTO_INCREMENT NOT NULL, date DATE NOT NULL, open_from TIME DEFAULT NULL, open_to TIME DEFAULT NULL, closed TINYINT NOT NULL, reason VARCHAR(255) DEFAULT NULL, UNIQUE INDEX UNIQ_262413CCAA9E377A (date), INDEX idx_special_hours_date (date), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE standard_hours (id INT AUTO_INCREMENT NOT NULL, day_of_week INT NOT NULL, open_from TIME DEFAULT NULL, open_to TIME DEFAULT NULL, closed TINYINT NOT NULL, note VARCHAR(255) DEFAULT NULL, UNIQUE INDEX UNIQ_3FD55B566A79171 (day_of_week), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('DROP TABLE IF EXISTS opening_hours');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE special_hours');
        $this->addSql('DROP TABLE standard_hours');
    }
}
