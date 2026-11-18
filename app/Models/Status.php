<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Status extends Model
{
    protected $connection = 'sibi';
    protected $table = 'statuses';
    public $timestamps = false;

    protected $fillable = ['id', 'name', 'is_active'];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /* ============================================================
     |  CONSTANTES DE ESTATUS
     |  (Coinciden con tu tabla statuses)
     ============================================================ */
    public const RECEIVED           = 1;   // "Solicitud Recibida"
    public const APPROVED           = 2;   // "Solicitud Aprobada"
    public const INSPECTION_PROCESS = 3;   // "Proceso de Inspección"
    public const INSPECTION_DONE    = 4;   // "Inspección Culminada"
    public const ADJ_GENERATED      = 5;   // "Doc. Adjudicación Generado"
    public const ADJ_VISED          = 6;   // "Doc. Adjudicación Visado"
    public const ADJ_IN_REGISTRY    = 7;   // "Doc. Adjudicación en registro"
    public const ADJ_PROTOCOLIZED   = 8;   // "Doc. Adjudicación Protocolizado"
    public const ACL_GENERATED      = 9;   // "Doc. Aclaratorio Generado"
    public const ACL_VISED          = 10;  // "Doc. Aclaratorio Visado"
    public const ACL_IN_REGISTRY    = 11;  // "Doc. Aclaratorio en registro"
    public const ACL_PROTOCOLIZED   = 12;  // "Doc. Aclaratorio Protocolizado"
    public const INACTIVE           = 13;  // "Solicitud Inactiva"
    public const OBSERVATION        = 14;  // "Solicitud en observación"

    /* ============================================================
     |  HELPERS
     ============================================================ */

    /**
     * Estatus: Solicitud Recibida (id = 1)
     */
    public static function received(): ?self
    {
        return static::find(self::RECEIVED);
    }

    /**
     * Estatus: Solicitud Aprobada (id = 2)
     */
    public static function approved(): ?self
    {
        return static::find(self::APPROVED);
    }

    /* ============================================================
     |  RELACIONES
     ============================================================ */

    public function applicationStatuses()
    {
        return $this->hasMany(ApplicationStatus::class, 'status_id');
    }
}