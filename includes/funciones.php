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
    return trim((string) filter_input(INPUT_POST, $nombre));
}
