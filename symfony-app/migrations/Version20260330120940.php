<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260330120940 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add expires_at column to auth_tokens';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("ALTER TABLE auth_tokens ADD expires_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL DEFAULT (NOW() + INTERVAL '24 hours')");
        $this->addSql('ALTER TABLE auth_tokens ALTER expires_at DROP DEFAULT');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE auth_tokens DROP expires_at');
    }
}
