<?php

declare(strict_types=1);

namespace HatslogicMobileMedia;

use Shopware\Core\Framework\Plugin;
use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Plugin\Context\UninstallContext;

class HatslogicMobileMedia extends Plugin
{
    public function executeComposerCommands(): bool
    {
        return true;
    }
    public function uninstall(UninstallContext $uninstallContext): void
    {
        parent::uninstall($uninstallContext);

        if ($uninstallContext->keepUserData()) {
            return;
        }

        $connection = $this->container->get(Connection::class);

        $this->dropColumns($connection);
    }

    private function dropColumns(Connection $connection): void
    {
        if ($this->foreignKeyExistsCheck($connection, 'product', 'fk.product.product_mobile_media_id')) {
            $connection->executeStatement('ALTER TABLE `product` DROP FOREIGN KEY `fk.product.product_mobile_media_id`');
        }

        if ($this->indexExistsCheck($connection, 'product', 'idx.product.product_mobile_media_id')) {
            $connection->executeStatement('ALTER TABLE `product` DROP INDEX `idx.product.product_mobile_media_id`');
        }

        $columnsToDrop = [
            'mobileMedia',
            'mobileCover',
            'product_mobile_media_id',
            'product_mobile_media_version_id'
        ];

        foreach ($columnsToDrop as $column) {
            if ($this->columnExistsCheck($connection, 'product', $column)) {
                $connection->executeStatement("ALTER TABLE `product` DROP COLUMN `$column` ");
            }
        }
        $connection->executeStatement('DROP TABLE IF EXISTS `product_mobile_media`');
    }

    private function columnExistsCheck(Connection $connection, string $table, string $column): bool
    {
        return (bool) $connection->fetchOne(
            'SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
                WHERE TABLE_SCHEMA = DATABASE() 
                AND TABLE_NAME = ? 
                AND COLUMN_NAME = ?',
            [$table, $column]
        );
    }

    private function indexExistsCheck(Connection $connection, string $table, string $indexName): bool
    {
        return (bool) $connection->fetchOne(
            'SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS 
            WHERE TABLE_SCHEMA = DATABASE() 
            AND TABLE_NAME = ? 
            AND INDEX_NAME = ?',
            [$table, $indexName]
        );
    }

    private function foreignKeyExistsCheck(Connection $connection, string $table, string $constraintName): bool
    {
        return (bool) $connection->fetchOne(
            'SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS 
            WHERE TABLE_SCHEMA = DATABASE() 
            AND TABLE_NAME = ? 
            AND CONSTRAINT_NAME = ? 
            AND CONSTRAINT_TYPE = "FOREIGN KEY"',
            [$table, $constraintName]
        );
    }
}
