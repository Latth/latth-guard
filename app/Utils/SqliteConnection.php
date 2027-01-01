<?php

namespace App\Utils;

use Illuminate\Database\SQLiteConnection as BaseConnection;
use PDOException;

/**
 * Eşzamanlı işlemler "database is locked" hatası vermek yerine sırasını bekler.
 * PHP 8.4'te bunu config/database.php'deki transaction_mode sağlar; eski sürümler o ayarı
 * uygulayamadığı için yazma kilidi, hiçbir satıra dokunmayan bir silme komutuyla baştan alınır.
 */
class SqliteConnection extends BaseConnection
{
    protected function executeBeginTransactionStatement()
    {
        parent::executeBeginTransactionStatement();

        if (PHP_VERSION_ID < 80400) {
            try {
                $this->getPdo()->exec('DELETE FROM '.$this->getTablePrefix().'migrations WHERE 0');
            } catch (PDOException $e) {
                // Kurulum sırasında tablo henüz yoktur
                if (! str_contains($e->getMessage(), 'no such table')) {
                    $this->getPdo()->rollBack();

                    throw $e;
                }
            }
        }
    }
}
