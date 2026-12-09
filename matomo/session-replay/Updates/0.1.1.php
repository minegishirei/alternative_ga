<?php

namespace Piwik\Plugins\SessionReplay;

use Piwik\Updater;
use Piwik\Updates;

class Updates_0_1_1 extends Updates
{
    public function getMigrations(Updater $updater)
    {
        return [];
    }

    public static function isMajorUpdate()
    {
        return false;
    }

    public function doUpdate(Updater $updater)
    {
        (new Plugin())->createTables();
    }
}
