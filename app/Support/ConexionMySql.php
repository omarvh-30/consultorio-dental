<?php

namespace App\Support;

use PDOException;

class ConexionMySql
{
    public static function interrumpida(PDOException $error): bool
    {
        do {
            if (in_array((int) ($error->errorInfo[1] ?? $error->getCode()), [2002, 2003, 2006, 2013], true)) {
                return true;
            }

            $error = $error->getPrevious();
        } while ($error instanceof PDOException);

        return false;
    }
}
