<?php
/**
 * Convierte texto dinámico en una cadena segura para insertar en HTML.
 *
 * $texto Texto que se va a mostrar.
 * devuelve texto escapado para HTML.
 */
function escapar(?string $texto): string
{
    return htmlspecialchars($texto ?? '', ENT_QUOTES, 'UTF-8');
}

/* Redirige a la URL indicada y detiene la petición actual. */
function irA(string $pagina): never
{
    header('Location: ' . $pagina);
    exit;
}

/**
 * Lee un campo POST como texto y elimina los espacios de los extremos.
 * devue uv valor normalizado del campo.
 */
function campoFormulario(string $nombre): string
{
    return trim((string) filter_input(INPUT_POST, $nombre));
}
