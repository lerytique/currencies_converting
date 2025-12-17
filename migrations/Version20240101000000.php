<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20240101000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create currencies and exchange_rates tables';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE currencies (
            id SERIAL PRIMARY KEY,
            code VARCHAR(3) NOT NULL UNIQUE,
            name VARCHAR(100) NOT NULL,
            symbol VARCHAR(10) DEFAULT NULL,
            is_active BOOLEAN NOT NULL DEFAULT TRUE,
            created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL
        )');
        $this->addSql('CREATE INDEX idx_currencies_code ON currencies(code)');
        $this->addSql('CREATE INDEX idx_currencies_active ON currencies(is_active)');

        $this->addSql('CREATE TABLE exchange_rates (
            id SERIAL PRIMARY KEY,
            base_currency_id INT NOT NULL,
            target_currency_id INT NOT NULL,
            rate NUMERIC(20, 8) NOT NULL,
            date DATE NOT NULL,
            updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
            CONSTRAINT fk_exchange_rates_base_currency FOREIGN KEY (base_currency_id) REFERENCES currencies(id) ON DELETE CASCADE,
            CONSTRAINT fk_exchange_rates_target_currency FOREIGN KEY (target_currency_id) REFERENCES currencies(id) ON DELETE CASCADE
        )');
        $this->addSql('CREATE UNIQUE INDEX unique_rate ON exchange_rates(base_currency_id, target_currency_id, date)');
        $this->addSql('CREATE INDEX idx_date ON exchange_rates(date)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE exchange_rates');
        $this->addSql('DROP TABLE currencies');
    }
}

