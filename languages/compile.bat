@echo off
echo Compilando traducciones...
docker exec wp-antonella php /var/www/html/wp-content/plugins/cf7todolibarr/compile-mo.php
pause
