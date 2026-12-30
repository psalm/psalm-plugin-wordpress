<?php

namespace Psalm\WordPressPlugin;

use Psalm\WordPressPlugin\Handler\PathConstantHandler;

// in place of the `autoloader` of psalm.xml, which has to run before defineConstants(), as Psalm crashes if it defines a
// constant that exists
PathConstantHandler::runAutoloader();
