<?php
// app/Models/PuntoGeoreferencia.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PuntoGeoreferencia extends Model
{
    protected $table = 'puntos_georeferencia';

    protected $fillable = [
        'latitud',
        'longitud',
        'tipo',
        'descripcion',
        'usuario_creador',
    ];

    protected $casts = [
        'latitud' => 'decimal:8',
        'longitud' => 'decimal:8',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // Relación: Cada punto pertenece a un usuario creador
    public function usuarioCreador()
    {
        return $this->belongsTo(Usuario::class, 'usuario_creador');
    }
    
    // Scope para filtrar por tipo
    public function scopePorTipo($query, $tipo)
    {
        return $query->where('tipo', $tipo);
    }
    
    // Scope para búsqueda por proximidad usando PostGIS
    public function scopeCercaDe($query, $latitud, $longitud, $radiusKm)
    {
        $radiusMetros = $radiusKm * 1000;
        
        return $query->selectRaw("
            *,
            ROUND(
                ST_Distance(
                    ubicacion,
                    ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography
                )::numeric / 1000, 2
            ) AS distancia_km
        ", [$longitud, $latitud])
        ->whereRaw("
            ST_DWithin(
                ubicacion,
                ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography,
                ?
            )
        ", [$longitud, $latitud, $radiusMetros])
        ->orderBy('distancia_km', 'asc');
    }
}