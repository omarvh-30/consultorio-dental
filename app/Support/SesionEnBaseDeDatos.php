<?php

namespace App\Support;

use Illuminate\Session\DatabaseSessionHandler;
use PDOException;

class SesionEnBaseDeDatos extends DatabaseSessionHandler
{
    public function read($sessionId): string|false
    {
        foreach ([250_000, 500_000] as $espera) {
            try {
                return parent::read($sessionId);
            } catch (PDOException $error) {
                if (! ConexionMySql::interrumpida($error)) {
                    throw $error;
                }

                usleep($espera);
            }
        }

        return parent::read($sessionId);
    }
}
