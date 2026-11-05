<?php

declare(strict_types=1);

namespace Medas\PdoMysqlMigrationBuilder;

use Medas\Core\Attributes\Service;
use Medas\MigrationBuilder\Structure\{Blueprint, Diff};
use Medas\PdoStorage\{Database, PdoStorageController, Table};
use Medas\StorageManager\Interfaces\Storage;

#[Service]
readonly class StructureReader implements Diff\StructureReader
{
    public function __construct(
        private Diff\StoreNarrower   $storeNarrower,
        private JoinTableManager     $joinTableManager,
        private MigrationBuilder     $migrationBuilder,
        private PdoStorageController $pdoStorageController,
        private TableStructureFinder $tableStructureFinder,
    )
    {
    }

    public function handles(Storage $storage): bool
    {
        return $this->migrationBuilder->handles($storage);
    }

    public function storeNames(Storage|Database $storage): array
    {
        return array_map(
            fn(Table $table) => $table->name,
            $this->pdoStorageController->getStores($storage)
        );
    }

    public function read(Storage|Database $storage, string $storeName): Blueprint|null
    {
        return $this->tableStructureFinder->find($this->pdoStorageController->store($storeName, $storage));
    }

    public function expectedStores(Storage $storage, Blueprint $blueprint): array
    {
        $store = $this->storeNarrower->narrow($blueprint);
        $stores = [$store];

        foreach ($store->collectionFields as $field) {
            $joinBlueprint = $this->joinTableManager->blueprint($blueprint, $field);

            if ($joinBlueprint === null) {
                continue;
            }

            $joinStore = $this->storeNarrower->narrow($joinBlueprint);

            $joinStore->description = sprintf(
                'join table for %s.%s',
                $blueprint->name,
                $field->name
            );

            $stores[] = $joinStore;
        }

        return $stores;
    }
}
