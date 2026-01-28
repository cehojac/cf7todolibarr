<?php
namespace CFTODOLI;
/**
 * Plugin Name: Contact Form 7 to Dolibarr
 * Plugin URI: https://carlos-herrera.com/plugins/cf7-to-dolibarr
 * Description: Sends Contact Form 7 submissions to Dolibarr CRM/ERP via REST API. Developed with Antonella Framework.
 * Version: 1.0.0
 * Author: Carlos Herrera
 * Author URI: https://carlos-herrera.com
 * License: GPL2+
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: cf7todolibarr
 * Domain Path: /languages
 * Requires at least: 5.0
 * Tested up to: 6.4
 * Requires PHP: 8.0
 * 
 * Developed with Antonella Framework
 * Framework URI: https://antonellaframework.com
 */

defined('ABSPATH') or die(exit());

if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    $loader = require __DIR__ . '/vendor/autoload.php';
    $antonella = new Start;
} else {
    add_action('admin_notices', function() {
        echo '<div class="notice notice-error"><p><strong>Antonella Framework:</strong> Dependencies missing. Please run <code>composer install</code> in the plugin directory.</p></div>';
    });
    return;
}

// Cargar traducciones del plugin
add_action('plugins_loaded', function() {
    load_plugin_textdomain('cf7todolibarr', false, dirname(plugin_basename(__FILE__)) . '/languages');
});


