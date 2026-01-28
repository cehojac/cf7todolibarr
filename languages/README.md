# 🌍 Traducciones / Translations

Este plugin está preparado para ser traducido a múltiples idiomas.

## Idiomas disponibles / Available languages

- ✅ **Español (España)** - `es_ES` - 100% traducido
- ✅ **Francés (Francia)** - `fr_FR` - 100% traducido
- ✅ **Alemán (Alemania)** - `de_DE` - 100% traducido
- ✅ **Italiano (Italia)** - `it_IT` - 100% traducido
- ✅ **Portugués (Portugal)** - `pt_PT` - 100% traducido
- 🇬🇧 **English** - Default language

---

## 📝 Cómo compilar las traducciones

El plugin incluye archivos `.po` (editables) que deben compilarse a `.mo` (binarios) para que WordPress los use.

### Opción 1: Usando WP-CLI (Recomendado)

```bash
# Dentro del contenedor Docker o servidor con WP-CLI
wp i18n make-mo languages/
```

### Opción 2: Usando el script incluido

```bash
# Desde la raíz del plugin
php build-mo.php
```

### Opción 3: Usando Poedit (GUI)

1. Descarga [Poedit](https://poedit.net/)
2. Abre el archivo `cf7todolibarr-es_ES.po`
3. Guarda (automáticamente genera el `.mo`)

### Opción 4: Usando msgfmt (Linux/Mac)

```bash
msgfmt -o languages/cf7todolibarr-es_ES.mo languages/cf7todolibarr-es_ES.po
```

---

## 🔧 Cómo agregar un nuevo idioma

### 1. Copia el archivo plantilla

```bash
cp languages/cf7todolibarr.pot languages/cf7todolibarr-{locale}.po
```

Ejemplos de locales:
- Francés: `fr_FR`
- Alemán: `de_DE`
- Italiano: `it_IT`
- Portugués (Brasil): `pt_BR`

### 2. Edita las traducciones

Abre el archivo `.po` con un editor de texto o Poedit y traduce las cadenas:

```po
msgid "Dolibarr URL"
msgstr "URL de Dolibarr"
```

### 3. Compila a .mo

Usa cualquiera de los métodos anteriores para generar el archivo `.mo`.

### 4. Activa el idioma en WordPress

WordPress detectará automáticamente el idioma según la configuración en:
- **Settings → General → Site Language**

---

## 📋 Estructura de archivos

```
languages/
├── cf7todolibarr.pot          # Plantilla (no editar)
├── cf7todolibarr-es_ES.po     # Español (editable)
├── cf7todolibarr-es_ES.mo     # Español (compilado)
└── README.md                  # Este archivo
```

---

## 🛠️ Para desarrolladores

### Actualizar el archivo .pot

Cuando agregues nuevas cadenas traducibles al código:

```bash
# Usando WP-CLI
wp i18n make-pot . languages/cf7todolibarr.pot

# O manualmente busca todas las funciones __(), _e(), esc_html__(), etc.
```

### Funciones de traducción usadas

```php
__('Text', 'cf7todolibarr')                    // Retorna traducción
_e('Text', 'cf7todolibarr')                    // Echo traducción
esc_html__('Text', 'cf7todolibarr')            // Retorna traducción escapada
esc_html_e('Text', 'cf7todolibarr')            // Echo traducción escapada
esc_attr__('Text', 'cf7todolibarr')            // Para atributos HTML
sprintf(__('Text %s', 'cf7todolibarr'), $var)  // Con variables
```

### Text Domain

El text domain del plugin es: **`cf7todolibarr`**

Debe coincidir con:
- El slug del plugin
- El prefijo de los archivos de traducción
- El parámetro en las funciones de traducción

---

## 📞 Contribuir con traducciones

¿Quieres agregar un nuevo idioma? 

1. Fork el repositorio
2. Crea el archivo `.po` para tu idioma
3. Traduce las cadenas
4. Compila el `.mo`
5. Envía un Pull Request

---

**Gracias por ayudar a hacer este plugin accesible en más idiomas! 🌍**
