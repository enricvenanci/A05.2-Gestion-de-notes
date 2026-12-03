<?php
session_start();
// Elimina tanto las variables como los datos almacenados en la sesión autenticada.
session_unset();
session_destroy();

header('Location: index.php');
exit;
