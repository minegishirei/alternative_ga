<?php

namespace Piwik\Plugins\SessionReplay;

use Piwik\Common;
use Piwik\Db;

class Plugin extends \Piwik\Plugin
{
    public function install(): void
    {
        $this->createTables();
    }

    public function createTables(): void
    {
        $sessions = Common::prefixTable('session_replay');
        $chunks = Common::prefixTable('session_replay_chunk');

        Db::query(
            "CREATE TABLE IF NOT EXISTS `$sessions` (
                `idsite` INTEGER UNSIGNED NOT NULL,
                `session_id` CHAR(32) NOT NULL,
                `started_at` DATETIME NOT NULL,
                `updated_at` DATETIME NOT NULL,
                `page_path` VARCHAR(2048) NOT NULL,
                PRIMARY KEY (`idsite`, `session_id`),
                KEY `updated_at` (`updated_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );
        Db::query(
            "CREATE TABLE IF NOT EXISTS `$chunks` (
                `idsite` INTEGER UNSIGNED NOT NULL,
                `session_id` CHAR(32) NOT NULL,
                `chunk_index` SMALLINT UNSIGNED NOT NULL,
                `created_at` DATETIME NOT NULL,
                `payload` MEDIUMBLOB NOT NULL,
                PRIMARY KEY (`idsite`, `session_id`, `chunk_index`),
                KEY `created_at` (`created_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );
    }

    public function uninstall(): void
    {
        Db::query('DROP TABLE IF EXISTS `' . Common::prefixTable('session_replay_chunk') . '`');
        Db::query('DROP TABLE IF EXISTS `' . Common::prefixTable('session_replay') . '`');
    }
}
