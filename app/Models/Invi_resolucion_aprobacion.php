<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Invi_resolucion_aprobacion extends Model
{
    protected $table = 'invi_resoluciones_aprobacion';
    protected $primaryKey = 'id_resolucion';
    public $timestamps = true;

    protected $fillable = [
        'proyect_id',
        'numero_resolucion',
        'fecha_emision',
        'anio_ejecucion',
        'estado_aprobacion',
        'organo_aprueba',
        'tipo_sesion',
        'elaborado_tipo',
        'elaborado_por',
        'revisado_por',
        'aprobado_por',
        'observaciones',
        'usuario_registro',
    ];

    public function proyecto()
    {
        return $this->belongsTo(Invi_proyectos::class, 'proyect_id', 'proyect_id');
    }
    

}