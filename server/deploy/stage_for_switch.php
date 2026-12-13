<?php
declare(strict_types=1);
foreach(['InstanceBackup','ReleasePreflight','ReleaseStaging'] as $c)require __DIR__.'/../src/'.$c.'.php';
if($argc!==5)throw new RuntimeException('Fixture arguments');
\DanehNegar\Domain\ReleaseStaging::prepare($argv[1],$argv[2],$argv[3],null,$argv[4]);
