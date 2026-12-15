<?php

namespace App\Exceptions;

use RuntimeException;

/** Error controlado al generar un ZIP (extensión ausente, límite superado, archivo ilegible…). */
class ZipException extends RuntimeException
{
}
