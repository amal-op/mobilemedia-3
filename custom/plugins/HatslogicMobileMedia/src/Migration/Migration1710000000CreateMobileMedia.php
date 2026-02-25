<?php

declare(strict_types=1);

namespace HatslogicMobileMedia\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;

class Migration1710000000CreateMobileMedia extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1710000000;
    }

    public function update(Connection $connection): void
    {
        $sql = <<<SQL
            CREATE TABLE IF NOT EXISTS `product_mobile_media` (
                `id` BINARY(16) NOT NULL,
                `version_id` BINARY(16) NOT NULL,
                `product_id` BINARY(16) NOT NULL,
                `product_version_id` BINARY(16) NOT NULL,
                `media_id` BINARY(16) NOT NULL,
                `position` INT NOT NULL DEFAULT 0,
                `custom_fields` JSON NULL,
                `created_at` DATETIME(3) NOT NULL,
                `updated_at` DATETIME(3) NULL,
                PRIMARY KEY (`id`, `version_id`),
                KEY `idx_product_mobile_media_product_id` (`product_id`, `product_version_id`),
                KEY `idx_product_mobile_media_media_id` (`media_id`),
                CONSTRAINT `fk_product_mobile_media_product_id` FOREIGN KEY (`product_id`, `product_version_id`) 
                    REFERENCES `product` (`id`, `version_id`) ON DELETE CASCADE ON UPDATE CASCADE,
                CONSTRAINT `fk_product_mobile_media_media_id` FOREIGN KEY (`media_id`) 
                    REFERENCES `media` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            SQL;

        $connection->executeStatement($sql);

        if (!$this->columnExistsCheck($connection, 'product', 'mobileMedia')) {
            $connection->executeStatement('ALTER TABLE `product` ADD COLUMN `mobileMedia` BINARY(16) NULL');
        }

        if (!$this->columnExistsCheck($connection, 'product', 'mobileCover')) {
            $connection->executeStatement('ALTER TABLE `product` ADD COLUMN `mobileCover` BINARY(16) NULL');
        }

        if (!$this->columnExistsCheck($connection, 'product', 'product_mobile_media_id')) {
            $connection->executeStatement('ALTER TABLE `product` ADD COLUMN `product_mobile_media_id` BINARY(16) NULL');
        }

        if (!$this->columnExistsCheck($connection, 'product', 'product_mobile_media_version_id')) {
            $connection->executeStatement('ALTER TABLE `product` ADD COLUMN `product_mobile_media_version_id` BINARY(16) NULL');
        }

        if (!$this->indexExistsCheck($connection, 'product', 'idx.product.product_mobile_media_id')) {
            $connection->executeStatement('
                ALTER TABLE `product`
                ADD INDEX `idx.product.product_mobile_media_id` (`product_mobile_media_id`, `product_mobile_media_version_id`)
            ');
        }

        if (!$this->foreignKeyExistsCheck($connection, 'product', 'fk.product.product_mobile_media_id')) {
            $connection->executeStatement('
                ALTER TABLE `product`
                ADD CONSTRAINT `fk.product.product_mobile_media_id` 
                FOREIGN KEY (`product_mobile_media_id`, `product_mobile_media_version_id`) 
                REFERENCES `product_mobile_media` (`id`, `version_id`) 
                ON DELETE SET NULL ON UPDATE CASCADE
            ');
        }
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

    public function updateDestructive(Connection $connection): void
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
}
