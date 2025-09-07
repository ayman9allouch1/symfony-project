<?php

require __DIR__.'/vendor/autoload.php';
require __DIR__.'/config/bootstrap.php';

use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Component\Dotenv\Dotenv;

$kernel = new \App\Kernel($_SERVER['APP_ENV'], (bool) $_SERVER['APP_DEBUG']);
$kernel->boot();

$entityManager = $kernel->getContainer()->get('doctrine.orm.entity_manager');
$metadatas = $entityManager->getMetadataFactory()->getAllMetadata();

$schemaTool = new SchemaTool($entityManager);
$sqls = $schemaTool->getUpdateSchemaSql($metadatas, true);

$conn = $entityManager->getConnection();
$conn->beginTransaction();

try {
    foreach ($sqls as $sql) {
        echo "Executing: $sql\n";
        $conn->executeQuery($sql);
    }
    $conn->commit();
    echo "Schema updated successfully!\n";
} catch (\Exception $e) {
    $conn->rollBack();
    echo "Error: " . $e->getMessage() . "\n";
}
