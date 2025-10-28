<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('puntos_georeferencia', function (Blueprint $table) {
            $table->id();
            $table->decimal('latitud', 10, 8);
            $table->decimal('longitud', 11, 8);
            $table->enum('tipo', ['accidente', 'congestion', 'obstruccion', 'otro']);
            $table->text('descripcion')->nullable();
            $table->foreignId('usuario_creador')->constrained('usuarios')->onDelete('cascade');
            $table->timestamps();
        });

        // Agregar restricciones CHECK después de crear la tabla
        DB::statement('ALTER TABLE puntos_georeferencia ADD CONSTRAINT check_latitud CHECK (latitud >= -90 AND latitud <= 90)');
        DB::statement('ALTER TABLE puntos_georeferencia ADD CONSTRAINT check_longitud CHECK (longitud >= -180 AND longitud <= 180)');
        
        // Agregar columna GEOGRAPHY para PostGIS
        DB::statement('ALTER TABLE puntos_georeferencia ADD COLUMN ubicacion GEOGRAPHY(Point, 4326)');
        
        // Crear índice espacial GIST para búsquedas eficientes
        DB::statement('CREATE INDEX idx_puntos_ubicacion ON puntos_georeferencia USING GIST(ubicacion)');
        
        // Crear índice para filtrar por tipo
        DB::statement('CREATE INDEX idx_puntos_tipo ON puntos_georeferencia(tipo)');
        
        // Índice para búsquedas por usuario creador
        DB::statement('CREATE INDEX idx_usuario_creador ON puntos_georeferencia(usuario_creador)');
        
        // Crear función para auto-generar la geometría desde lat/long
        DB::statement("
            CREATE OR REPLACE FUNCTION actualizar_ubicacion()
            RETURNS TRIGGER AS \$\$
            BEGIN
                NEW.ubicacion = ST_SetSRID(ST_MakePoint(NEW.longitud, NEW.latitud), 4326)::geography;
                RETURN NEW;
            END;
            \$\$ LANGUAGE plpgsql;
        ");
        
        // Crear trigger que se ejecuta automáticamente al insertar/actualizar
        DB::statement("
            CREATE TRIGGER trigger_actualizar_ubicacion
            BEFORE INSERT OR UPDATE ON puntos_georeferencia
            FOR EACH ROW
            EXECUTE FUNCTION actualizar_ubicacion();
        ");
    }

    public function down(): void
    {
        DB::statement('DROP TRIGGER IF EXISTS trigger_actualizar_ubicacion ON puntos_georeferencia');
        DB::statement('DROP FUNCTION IF EXISTS actualizar_ubicacion()');
        Schema::dropIfExists('puntos_georeferencia');
    }
};