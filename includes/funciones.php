<?php
function escapar(?string $texto): string
{
    return htmlspecialchars($texto ?? '', ENT_QUOTES, 'UTF-8');
}

function irA(string $pagina): never
{
    header('Location: ' . $pagina);
    exit;
}

function campoFormulario(string $nombre): string
{
    $valor = filter_input(INPUT_POST, $nombre);

    return is_string($valor) ? trim($valor) : '';
}
