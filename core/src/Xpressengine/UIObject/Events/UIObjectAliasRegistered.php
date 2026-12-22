<?php

/** @license http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL */

namespace Xpressengine\UIObject\Events;

class UIObjectAliasRegistered
{
    public function __construct(public string $alias, public string $id)
    {
    }
}
