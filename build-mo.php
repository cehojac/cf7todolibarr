<?php
/**
 * Compilador simple de archivos .po a .mo
 * Uso: php build-mo.php
 */

class SimpleMOCompiler {
    public function compile($po_file, $mo_file) {
        $entries = $this->parse_po($po_file);
        $this->write_mo($mo_file, $entries);
        echo "✅ Compilado: $mo_file (" . count($entries) . " traducciones)\n";
    }
    
    private function parse_po($file) {
        $content = file_get_contents($file);
        $lines = explode("\n", $content);
        $entries = [];
        $msgid = '';
        $msgstr = '';
        $state = null;
        
        foreach ($lines as $line) {
            $line = trim($line);
            
            if (empty($line) || $line[0] === '#') {
                if ($msgid !== '' && $msgstr !== '') {
                    $entries[$msgid] = $msgstr;
                }
                $msgid = '';
                $msgstr = '';
                $state = null;
                continue;
            }
            
            if (preg_match('/^msgid\s+"(.*)"\s*$/', $line, $m)) {
                if ($msgid !== '' && $msgstr !== '') {
                    $entries[$msgid] = $msgstr;
                }
                $msgid = $this->unescape($m[1]);
                $msgstr = '';
                $state = 'msgid';
            } elseif (preg_match('/^msgstr\s+"(.*)"\s*$/', $line, $m)) {
                $msgstr = $this->unescape($m[1]);
                $state = 'msgstr';
            } elseif (preg_match('/^"(.*)"\s*$/', $line, $m)) {
                if ($state === 'msgid') {
                    $msgid .= $this->unescape($m[1]);
                } elseif ($state === 'msgstr') {
                    $msgstr .= $this->unescape($m[1]);
                }
            }
        }
        
        if ($msgid !== '' && $msgstr !== '') {
            $entries[$msgid] = $msgstr;
        }
        
        unset($entries['']);
        
        return $entries;
    }
    
    private function unescape($str) {
        return stripcslashes($str);
    }
    
    private function write_mo($file, $entries) {
        ksort($entries);
        
        $offsets = [];
        $ids = '';
        $strings = '';
        
        foreach ($entries as $id => $str) {
            $offsets[] = [strlen($ids), strlen($id), strlen($strings), strlen($str)];
            $ids .= $id . "\0";
            $strings .= $str . "\0";
        }
        
        $keystart = 7 * 4 + count($entries) * 4 * 4;
        $valuestart = $keystart + strlen($ids);
        
        $out = pack('Iiiiiii',
            0x950412de,
            0,
            count($entries),
            28,
            28 + count($entries) * 8,
            0,
            28 + count($entries) * 16
        );
        
        foreach ($offsets as $v) {
            $out .= pack('ii', $v[1], $v[0] + $keystart);
        }
        
        foreach ($offsets as $v) {
            $out .= pack('ii', $v[3], $v[2] + $valuestart);
        }
        
        $out .= $ids . $strings;
        
        file_put_contents($file, $out);
    }
}

$compiler = new SimpleMOCompiler();
$compiler->compile(
    __DIR__ . '/languages/cf7todolibarr-es_ES.po',
    __DIR__ . '/languages/cf7todolibarr-es_ES.mo'
);

echo "\n✅ Proceso completado\n";
