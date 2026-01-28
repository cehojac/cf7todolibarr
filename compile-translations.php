<?php
/**
 * Script temporal para compilar traducciones .po a .mo
 * Ejecutar: php compile-translations.php
 */

function po_to_mo($po_file, $mo_file) {
    if (!file_exists($po_file)) {
        die("Error: $po_file no existe\n");
    }

    $po_content = file_get_contents($po_file);
    
    // Parse PO file
    $entries = [];
    $current_msgid = '';
    $current_msgstr = '';
    $in_msgid = false;
    $in_msgstr = false;
    
    $lines = explode("\n", $po_content);
    
    foreach ($lines as $line) {
        $line = trim($line);
        
        if (empty($line) || $line[0] === '#') {
            if ($current_msgid && $current_msgstr) {
                $entries[$current_msgid] = $current_msgstr;
            }
            $current_msgid = '';
            $current_msgstr = '';
            $in_msgid = false;
            $in_msgstr = false;
            continue;
        }
        
        if (strpos($line, 'msgid "') === 0) {
            if ($current_msgid && $current_msgstr) {
                $entries[$current_msgid] = $current_msgstr;
            }
            $current_msgid = substr($line, 7, -1);
            $current_msgstr = '';
            $in_msgid = true;
            $in_msgstr = false;
        } elseif (strpos($line, 'msgstr "') === 0) {
            $current_msgstr = substr($line, 8, -1);
            $in_msgid = false;
            $in_msgstr = true;
        } elseif ($line[0] === '"' && $in_msgid) {
            $current_msgid .= substr($line, 1, -1);
        } elseif ($line[0] === '"' && $in_msgstr) {
            $current_msgstr .= substr($line, 1, -1);
        }
    }
    
    if ($current_msgid && $current_msgstr) {
        $entries[$current_msgid] = $current_msgstr;
    }
    
    // Build MO file
    $mo = pack('Iiiiiii', 0x950412de, 0, count($entries), 28, 28 + count($entries) * 8, 0, 28 + count($entries) * 16);
    
    $ids = '';
    $strs = '';
    $offsets = [];
    
    foreach ($entries as $id => $str) {
        if (empty($id)) continue;
        
        $offsets[] = [strlen($ids), strlen($id), strlen($strs), strlen($str)];
        $ids .= $id . "\0";
        $strs .= $str . "\0";
    }
    
    foreach ($offsets as $offset) {
        $mo .= pack('ii', $offset[1], $offset[0]);
    }
    
    foreach ($offsets as $offset) {
        $mo .= pack('ii', $offset[3], $offset[2]);
    }
    
    $mo .= $ids . $strs;
    
    file_put_contents($mo_file, $mo);
    echo "✅ Compilado: $mo_file\n";
}

// Compilar español
$po_file = __DIR__ . '/languages/cf7todolibarr-es_ES.po';
$mo_file = __DIR__ . '/languages/cf7todolibarr-es_ES.mo';

po_to_mo($po_file, $mo_file);

echo "\n✅ Traducciones compiladas correctamente\n";
