<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Invi_habilitaciones_informes extends Model
{
    protected $table = 'invi_habilitaciones_informes';
    protected $primaryKey = 'id_habilitacion';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = true;

    protected $fillable = [
        'id_proyecto_formato',
        'proyect_id',
        'id_plantilla',
        'id_informes',
        'idper',
        'mes',
        'anio',
        'fecha_habilitacion',
        'fecha_limite',
        'porcentaje_llenado',
        'estado',
        'indicaciones_habilitacion',
        'observaciones_revision',
        'ruta_pdf_generado',
        'ruta_pdf_firmado',
        'fecha_subida_firmado',
        'revisado_por',
        'fecha_entrega',
        'fecha_revision',
    ];

    protected $casts = [
        'fecha_habilitacion' => 'datetime',
        'fecha_limite'       => 'datetime',
        'fecha_entrega'      => 'datetime',
        'fecha_revision'     => 'datetime',
        'porcentaje_llenado' => 'float',
    ];

    public function proyectoFormato()
    {
        return $this->belongsTo(Invi_proyectos_formatos::class, 'id_proyecto_formato', 'id_proyecto_formato');
    }

    public function proyecto()
    {
        return $this->belongsTo(Invi_proyectos::class, 'proyect_id', 'proyect_id');
    }

    public function plantilla()
    {
        return $this->belongsTo(Invi_plantilla_formato::class, 'id_plantilla', 'id_plantilla');
    }

    public function informe()
    {
        return $this->belongsTo(Invi_informes::class, 'id_informes', 'id_informes');
    }

    public function periodoLectivo()
    {
        return $this->belongsTo(PeriodoLectivo::class, 'idper', 'idper');
    }

    public function respuestasManuales()
    {
        return $this->hasMany(Invi_respuestas_manuales_formato::class, 'id_habilitacion', 'id_habilitacion');
    }
}