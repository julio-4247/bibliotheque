<?php
// vendor/autoload.php - Autoloader simplifié pour PhpSpreadsheet

spl_autoload_register(function ($class) {
    // Namespace de PhpSpreadsheet
    $prefix = 'PhpOffice\\PhpSpreadsheet\\';
    
    // Chemin base vers les sources
    $base_dir = __DIR__ . '/PhpSpreadsheet-master/src/';
    
    // Vérifier si la classe utilise le namespace
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }
    
    // Récupérer le nom relatif de la classe
    $relative_class = substr($class, $len);
    
    // Convertir le namespace en chemin de fichier
    $file = $base_dir . str_replace('\\', '/', $relative_class) . '.php';
    
    // Inclure le fichier s'il existe
    if (file_exists($file)) {
        require $file;
        return true;
    }
    
    return false;
});