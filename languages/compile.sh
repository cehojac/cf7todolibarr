#!/bin/bash
# Script para compilar traducciones .po a .mo
# Uso: bash compile.sh

echo "🌍 Compilando traducciones..."

# Compilar español
if [ -f "cf7todolibarr-es_ES.po" ]; then
    msgfmt -o cf7todolibarr-es_ES.mo cf7todolibarr-es_ES.po
    echo "✅ Español compilado: cf7todolibarr-es_ES.mo"
else
    echo "❌ Error: cf7todolibarr-es_ES.po no encontrado"
fi

echo ""
echo "✅ Proceso completado"
