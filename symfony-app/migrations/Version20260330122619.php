<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260330122619 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add phoenix_api_token to users, shrink auth_tokens.token to 64 chars';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE users ADD phoenix_api_token VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE auth_tokens ALTER token TYPE VARCHAR(64)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE users DROP phoenix_api_token');
        $this->addSql('ALTER TABLE auth_tokens ALTER token TYPE VARCHAR(255)');
    }
}
