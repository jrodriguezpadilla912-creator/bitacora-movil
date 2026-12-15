<?php

namespace App\Console\Commands;

use App\Models\Negocio;
use App\Services\CatalogoDemo;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Carga el catálogo de ejemplo (servicios, refacciones con foto y kits) en un negocio.
 *
 *  php artisan catalogo:demo el-trailero
 *
 * Solo agrega lo que falta; no cambia precios, existencias ni nada más del negocio.
 */
#[Signature('catalogo:demo {negocio : Slug del negocio, el que aparece en /negocio/{slug}}')]
#[Description('Agrega a un negocio los servicios y refacciones de ejemplo con sus fotos y kits')]
class CargarCatalogoDemo extends Command
{
    public function handle(CatalogoDemo $catalogo): int
    {
        $negocio = Negocio::where('slug', $this->argument('negocio'))->first();

        if (! $negocio) {
            $this->error("No existe un negocio con el slug \"{$this->argument('negocio')}\".");

            return self::FAILURE;
        }

        $antes = [$negocio->servicios()->count(), $negocio->refacciones()->count()];
        $catalogo->cargar($negocio);

        $this->info(sprintf(
            '%s: %d servicios nuevos y %d refacciones nuevas.',
            $negocio->nombre_negocio,
            $negocio->servicios()->count() - $antes[0],
            $negocio->refacciones()->count() - $antes[1],
        ));

        return self::SUCCESS;
    }
}
