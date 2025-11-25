<?php
// vendor/autoload.php - Autoloader manuel pour PhpSpreadsheet

spl_autoload_register(function ($class) {
    // Namespace de PhpSpreadsheet
    $prefix = 'PhpOffice\\PhpSpreadsheet\\';
    
    // Chemin base vers les sources de PhpSpreadsheet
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
    }
});

// Inclure également les fichiers principaux nécessaires
require_once __DIR__ . '/PhpSpreadsheet-master/src/Bootstrap.php';