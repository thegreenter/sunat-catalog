<?php

declare(strict_types=1);

namespace Greenter\SunatCatalog;

/**
 * Tipo de código de retorno, según su rango:
 * 0100 al 1999 excepción, 2000 al 3999 error (rechazo) y 4000 en adelante observación.
 */
enum ReturnCodeType: string
{
    case Exception = 'excepcion';
    case Error = 'error';
    case Observation = 'observacion';

    public static function fromCode(int $code): self
    {
        if ($code < 2000) {
            return self::Exception;
        }

        return $code < 4000 ? self::Error : self::Observation;
    }
}
