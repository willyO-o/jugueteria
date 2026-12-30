<?php

namespace App\Support;

use RuntimeException;

/**
 * Una operación que las reglas del negocio no permiten (sin stock, documento ya anulado…). El mensaje es para el
 * usuario. No hace falta atraparla en cada controlador: `bootstrap/app.php` vuelve atrás y lo muestra como aviso.
 */
class ReglaDeNegocioException extends RuntimeException {}
