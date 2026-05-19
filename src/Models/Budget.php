<?php
namespace App\Models;

use App\Core\Model;

class Budget extends Model
{
    protected static string $table = 'budgets';

    /** Estados válidos del ciclo de vida de un presupuesto. */
    public const STATUSES = ['borrador', 'enviado', 'aprobado', 'rechazado', 'vencido'];
}
