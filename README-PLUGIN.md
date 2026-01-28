# Contact Form 7 to Dolibarr

![Version](https://img.shields.io/badge/version-1.0.0-blue.svg)
![WordPress](https://img.shields.io/badge/WordPress-5.0%2B-blue.svg)
![PHP](https://img.shields.io/badge/PHP-8.0%2B-purple.svg)
![License](https://img.shields.io/badge/license-GPL2%2B-green.svg)

**Integración perfecta entre Contact Form 7 y Dolibarr CRM/ERP**

Envía automáticamente los datos de tus formularios Contact Form 7 a Dolibarr mediante su API REST. Crea prospectos, clientes, proveedores o contactos directamente desde WordPress.

---

## 🌟 Características

- ✅ **Integración automática** con Contact Form 7
- ✅ **Múltiples tipos de entidad**: Prospects, Clientes, Proveedores, Contactos
- ✅ **Mapeo de campos flexible** con editor visual JSON
- ✅ **Test de conexión** integrado
- ✅ **Multiidioma**: Español, Francés, Alemán, Italiano, Portugués
- ✅ **Logging detallado** para debugging
- ✅ **Seguridad empresarial** con Antonella Framework
- ✅ **Interfaz moderna** y fácil de usar

---

## 📋 Requisitos

- WordPress 5.0 o superior
- PHP 8.0 o superior
- Contact Form 7 (plugin activo)
- Dolibarr 10.0 o superior con API REST habilitada
- Composer (para desarrollo)

---

## 🚀 Instalación

### Opción 1: Instalación Manual

1. Descarga el plugin
2. Sube la carpeta a `/wp-content/plugins/`
3. Ejecuta `composer install` en el directorio del plugin
4. Activa el plugin desde WordPress Admin

### Opción 2: Desde Composer

```bash
composer require cehojac/cf7-to-dolibarr
```

---

## ⚙️ Configuración

### 1. Configurar Dolibarr

1. Ve a **Dolibarr → Home → Setup → Modules**
2. Activa el módulo **API/Web services**
3. Ve a **Home → Setup → Users**
4. Selecciona tu usuario y genera una **API Key (DOLAPIKEY)**

### 2. Configurar el Plugin

1. Ve a **WordPress Admin → CF7 to Dolibarr**
2. Completa los campos:
   - **Dolibarr URL**: URL completa de tu instancia
   - **API Key**: La clave generada en Dolibarr
   - **Entity Type**: Tipo de entidad a crear
   - **Field Mapping**: Mapeo de campos (opcional)
3. Haz clic en **Test Dolibarr Connection** para verificar
4. Guarda la configuración

### 3. Tipos de Entidad Disponibles

| Tipo | Descripción | Uso Recomendado |
|------|-------------|-----------------|
| **Prospect/Lead** | Prospectos (client=2) | Formularios de contacto general |
| **Customer** | Clientes (client=1) | Clientes confirmados |
| **Supplier** | Proveedores (client=4) | Registro de proveedores |
| **Contact** | Contactos individuales | Contactos sin empresa |

---

## 🎨 Editor Visual de JSON

El plugin incluye un editor visual para crear el mapeo de campos sin escribir JSON manualmente:

1. Haz clic en **🎨 Open Visual JSON Editor**
2. Agrega campos simples o grupos anidados
3. Ve el preview en tiempo real
4. Haz clic en **USAR JSON** para aplicar

**Ejemplo de mapeo:**
```json
{
  "your-name": "name",
  "your-email": "email",
  "your-phone": "phone",
  "your-company": "company",
  "your-message": "note_private"
}
```

---

## 🌍 Idiomas Soportados

- 🇬🇧 English (default)
- 🇪🇸 Español
- 🇫🇷 Français
- 🇩🇪 Deutsch
- 🇮🇹 Italiano
- 🇵🇹 Português

Para compilar traducciones (solo en modo debug):
1. Edita los archivos `.po` en `/languages/`
2. Haz clic en **Compile Translations (.mo)**

---

## 🔧 Desarrollo

### Estructura del Proyecto

```
cf7todolibarr/
├── src/
│   ├── Controllers/
│   │   └── CF7Controller.php      # Controlador principal
│   ├── Services/
│   │   └── DolibarrService.php    # Servicio API Dolibarr
│   └── Config.php                  # Configuración del plugin
├── languages/                      # Traducciones
├── composer.json                   # Dependencias
└── cf7todolibarr.php              # Archivo principal
```

### Desarrollado con Antonella Framework

Este plugin está construido sobre [Antonella Framework](https://antonellaframework.com), un framework MVC para WordPress con seguridad empresarial.

**Características del framework:**
- Arquitectura MVC
- PSR-4 Autoloading
- Seguridad CSRF
- Sanitización automática
- Control de permisos
- Logging integrado

---

## 📝 Logging y Debug

El plugin registra todas las operaciones en el log de WordPress:

```bash
# Ver logs en Docker
docker logs wp-antonella | grep "CF7→Dolibarr"

# Buscar errores
docker logs wp-antonella | grep "CF7→Dolibarr.*Error"
```

**Tipos de logs:**
- `✅` Operaciones exitosas
- `❌` Errores
- `⚠️` Advertencias
- `ℹ️` Información

---

## 🐛 Troubleshooting

### El formulario no envía datos a Dolibarr

1. Verifica que Contact Form 7 esté activo
2. Prueba la conexión con el botón **Test Connection**
3. Revisa los logs de WordPress
4. Verifica que la API de Dolibarr esté habilitada

### Error "API not found"

- Verifica que la URL de Dolibarr sea correcta
- Asegúrate de que el módulo API esté activo en Dolibarr
- Comprueba que la API Key sea válida

### Los campos no se mapean correctamente

- Usa el editor visual de JSON
- Verifica los nombres de los campos en CF7
- Consulta la documentación de la API de Dolibarr

---

## 📚 Documentación

- **Plugin**: [https://carlos-herrera.com/plugins/cf7-to-dolibarr](https://carlos-herrera.com/plugins/cf7-to-dolibarr)
- **Antonella Framework**: [https://antonellaframework.com](https://antonellaframework.com)
- **Dolibarr API**: [https://wiki.dolibarr.org/index.php/REST_API](https://wiki.dolibarr.org/index.php/REST_API)

---

## 👨‍💻 Autor

**Carlos Herrera**
- Website: [https://carlos-herrera.com](https://carlos-herrera.com)
- Email: hi@carlos-herrera.com

---

## 📄 Licencia

GPL2+ - Ver [LICENSE](LICENSE) para más detalles.

---

## 🙏 Agradecimientos

- **Antonella Framework** - Framework base
- **Contact Form 7** - Plugin de formularios
- **Dolibarr** - CRM/ERP open source

---

**¿Te gusta este plugin? ⭐ Dale una estrella en GitHub!**

Desarrollado con ❤️ usando [Antonella Framework](https://antonellaframework.com)
