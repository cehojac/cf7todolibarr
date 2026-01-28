<?php
/**
 * Compilador de archivos .po a .mo
 * Ejecutar desde la raíz del plugin
 */

function po2mo($input, $output) {
    $hash = array();
    $lines = file($input);
    $msgid = '';
    $msgstr = '';
    $state = null;
    
    foreach ($lines as $line) {
        $line = trim($line);
        
        if ($line === '' || $line[0] === '#') {
            if ($msgid && $msgstr) {
                $hash[$msgid] = $msgstr;
            }
            $msgid = '';
            $msgstr = '';
            $state = null;
            continue;
        }
        
        if (preg_match('/^msgid\s+"(.*)"\s*$/', $line, $m)) {
            if ($msgid && $msgstr) {
                $hash[$msgid] = $msgstr;
            }
            $msgid = stripcslashes($m[1]);
            $msgstr = '';
            $state = 'msgid';
        } elseif (preg_match('/^msgstr\s+"(.*)"\s*$/', $line, $m)) {
            $msgstr = stripcslashes($m[1]);
            $state = 'msgstr';
        } elseif (preg_match('/^"(.*)"\s*$/', $line, $m)) {
            if ($state === 'msgid') {
                $msgid .= stripcslashes($m[1]);
            } elseif ($state === 'msgstr') {
                $msgstr .= stripcslashes($m[1]);
            }
        }
    }
    
    if ($msgid && $msgstr) {
        $hash[$msgid] = $msgstr;
    }
    
    // Eliminar entrada vacía
    unset($hash['']);
    
    // Ordenar por clave
    ksort($hash);
    
    // Construir archivo MO
    $offsets = array();
    $ids = '';
    $strs = '';
    
    foreach ($hash as $id => $str) {
        $offsets[] = array(strlen($ids), strlen($id), strlen($strs), strlen($str));
        $ids .= $id . "\0";
        $strs .= $str . "\0";
    }
    
    $keystart = 7 * 4 + count($hash) * 4 * 4;
    $valuestart = $keystart + strlen($ids);
    
    // Magic number, revision, number of strings, offset of ids, offset of strs, hash table size, hash table offset
    $mo = pack('Iiiiiii', 0x950412de, 0, count($hash), 28, 28 + count($hash) * 8, 0, 28 + count($hash) * 16);
    
    // Offset table for ids
    foreach ($offsets as $v) {
        $mo .= pack('ii', $v[1], $v[0] + $keystart);
    }
    
    // Offset table for strs
    foreach ($offsets as $v) {
        $mo .= pack('ii', $v[3], $v[2] + $valuestart);
    }
    
    // Ids and strings
    $mo .= $ids . $strs;
    
    file_put_contents($output, $mo);
    
    return true;
}

// Compilar español
$po = __DIR__ . '/languages/cf7todolibarr-es_ES.po';
$mo = __DIR__ . '/languages/cf7todolibarr-es_ES.mo';

if (!file_exists($po)) {
    die("Error: No se encuentra el archivo $po\n");
}

if (po2mo($po, $mo)) {
    echo "✅ Compilado exitosamente: $mo\n";
    echo "Tamaño: " . filesize($mo) . " bytes\n";
} else {
    echo "❌ Error al compilar\n";
}
