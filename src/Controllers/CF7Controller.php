<?php

namespace CFTODOLI\Controllers;

use CFTODOLI\Security;
use CFTODOLI\Services\DolibarrService;

class CF7Controller
{
    public static function handle_cf7_submission($contact_form)
    {
        error_log('[CF7→Dolibarr] Hook triggered');
        
        $submission = \WPCF7_Submission::get_instance();
        
        if (!$submission) {
            error_log('[CF7→Dolibarr] No submission instance found');
            return;
        }

        $posted_data = $submission->get_posted_data();
        
        if (empty($posted_data)) {
            error_log('[CF7→Dolibarr] Posted data is empty');
            return;
        }

        $form_id = $contact_form->id();
        $form_title = $contact_form->title();
        
        error_log('[CF7→Dolibarr] Processing form: ' . $form_title . ' (ID: ' . $form_id . ')');
        error_log('[CF7→Dolibarr] Posted data: ' . print_r($posted_data, true));

        try {
            $dolibarr = new DolibarrService();
            $result = $dolibarr->send_to_dolibarr($posted_data, $form_id, $form_title);
            
            if (is_wp_error($result)) {
                error_log('[CF7→Dolibarr] ❌ Error: ' . $result->get_error_message());
            } else {
                error_log('[CF7→Dolibarr] ✅ Success: Data sent to Dolibarr. Response: ' . print_r($result, true));
            }
            
        } catch (\Exception $e) {
            error_log('[CF7→Dolibarr] ❌ Exception: ' . $e->getMessage());
            error_log('[CF7→Dolibarr] Stack trace: ' . $e->getTraceAsString());
        }
    }

    public static function admin_settings_page()
    {
        $dolibarr_url = get_option('cf7doli_dolibarr_url', '');
        $dolibarr_key = get_option('cf7doli_dolibarr_key', '');
        $entity_type = get_option('cf7doli_entity_type', 'thirdparty');
        $field_mapping = get_option('cf7doli_field_mapping', '');
        
        ?>
        <div class="wrap">
            <h1><?php echo esc_html__('⚙️ CF7 to Dolibarr Settings', 'cf7todolibarr'); ?></h1>
            
            <?php if(isset($_POST['submit_cf7doli_config'])): ?>
            <div class="notice notice-success"><p><?php echo esc_html__('✅ Settings saved successfully', 'cf7todolibarr'); ?></p></div>
            <?php endif; ?>
            
            <form method="post" action="">
                <?php Security::nonce_field('cf7doli_config_action', 'cf7doli_nonce'); ?>
                
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="cf7doli_dolibarr_url"><?php echo esc_html__('Dolibarr URL', 'cf7todolibarr'); ?></label>
                        </th>
                        <td>
                            <input type="url" 
                                   id="cf7doli_dolibarr_url" 
                                   name="cf7doli_dolibarr_url" 
                                   value="<?php echo esc_attr($dolibarr_url); ?>" 
                                   class="regular-text" 
                                   placeholder="https://your-dolibarr.com" 
                                   required />
                            <p class="description"><?php echo esc_html__('Full URL to your Dolibarr instance (without trailing slash)', 'cf7todolibarr'); ?></p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="cf7doli_dolibarr_key"><?php echo esc_html__('API Key (DOLAPIKEY)', 'cf7todolibarr'); ?></label>
                        </th>
                        <td>
                            <input type="password" 
                                   id="cf7doli_dolibarr_key" 
                                   name="cf7doli_dolibarr_key" 
                                   value="<?php echo esc_attr($dolibarr_key); ?>" 
                                   class="regular-text" 
                                   placeholder="Your Dolibarr API Key" 
                                   required />
                            <p class="description"><?php echo esc_html__('Generate this in Dolibarr: Home → Setup → Modules → API/Web services', 'cf7todolibarr'); ?></p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="cf7doli_entity_type"><?php echo esc_html__('Dolibarr Entity Type', 'cf7todolibarr'); ?></label>
                        </th>
                        <td>
                            <select id="cf7doli_entity_type" name="cf7doli_entity_type">
                                <option value="thirdparty_prospect" <?php selected($entity_type, 'thirdparty_prospect'); ?>><?php echo esc_html__('Third Party - Prospect/Lead (client=2)', 'cf7todolibarr'); ?></option>
                                <option value="thirdparty_customer" <?php selected($entity_type, 'thirdparty_customer'); ?>><?php echo esc_html__('Third Party - Customer (client=1)', 'cf7todolibarr'); ?></option>
                                <option value="thirdparty_supplier" <?php selected($entity_type, 'thirdparty_supplier'); ?>><?php echo esc_html__('Third Party - Supplier (client=4)', 'cf7todolibarr'); ?></option>
                                <option value="contact" <?php selected($entity_type, 'contact'); ?>><?php echo esc_html__('Contact', 'cf7todolibarr'); ?></option>
                            </select>
                            <p class="description"><?php echo esc_html__('Select the type of entity to create in Dolibarr when a form is submitted', 'cf7todolibarr'); ?></p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="cf7doli_field_mapping"><?php echo esc_html__('Field Mapping (JSON)', 'cf7todolibarr'); ?></label>
                        </th>
                        <td>
                            <button type="button" id="cf7doli-toggle-editor" class="button" style="margin-bottom: 10px;">
                                🎨 <?php echo esc_html__('Open Visual JSON Editor', 'cf7todolibarr'); ?>
                            </button>
                            <textarea id="cf7doli_field_mapping" 
                                      name="cf7doli_field_mapping" 
                                      rows="8" 
                                      class="large-text code"
                                      placeholder='{"your-name":"name","your-email":"email","your-phone":"phone"}'><?php echo esc_textarea($field_mapping); ?></textarea>
                            <p class="description"><?php echo esc_html__('Map CF7 field names to Dolibarr fields (JSON format). Leave empty for auto-mapping.', 'cf7todolibarr'); ?></p>
                        </td>
                    </tr>
                </table>
                
                <p class="submit">
                    <input type="submit" 
                           name="submit_cf7doli_config" 
                           class="button-primary" 
                           value="<?php echo esc_attr__('💾 Save Settings', 'cf7todolibarr'); ?>" />
                </p>
            </form>
            
            <hr />
            
            <h2><?php echo esc_html__('📋 Test Connection', 'cf7todolibarr'); ?></h2>
            <p>
                <button type="button" id="cf7doli-test-connection" class="button"><?php echo esc_html__('Test Dolibarr Connection', 'cf7todolibarr'); ?></button>
                <span id="cf7doli-test-result"></span>
            </p>
            
            
            <?php if (defined('WP_DEBUG') && WP_DEBUG): ?>
            <hr style="margin: 30px 0;" />
            
            <h2>🌍 <?php echo esc_html__('Translations', 'cf7todolibarr'); ?> <small style="color: #999;">(Debug Mode)</small></h2>
            <p>
                <button type="button" id="cf7doli-compile-translations" class="button"><?php echo esc_html__('Compile Translations (.mo)', 'cf7todolibarr'); ?></button>
                <span id="cf7doli-compile-result"></span>
            </p>
            <p class="description"><?php echo esc_html__('Click this button to compile .po files to .mo format after editing translations.', 'cf7todolibarr'); ?></p>
            <?php endif; ?>
            
            <script>
            document.getElementById('cf7doli-test-connection').addEventListener('click', function() {
                var btn = this;
                var result = document.getElementById('cf7doli-test-result');
                btn.disabled = true;
                result.innerHTML = '⏳ Testing...';
                
                fetch('<?php echo esc_url(admin_url('admin-ajax.php')); ?>', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                    body: 'action=cf7doli_test_connection&nonce=<?php echo wp_create_nonce('cf7doli_test'); ?>'
                })
                .then(r => r.json())
                .then(data => {
                    btn.disabled = false;
                    if (data.success) {
                        result.innerHTML = '✅ ' + data.data.message;
                        result.style.color = 'green';
                    } else {
                        result.innerHTML = '❌ ' + data.data;
                        result.style.color = 'red';
                    }
                })
                .catch(err => {
                    btn.disabled = false;
                    result.innerHTML = '❌ Error: ' + err.message;
                    result.style.color = 'red';
                });
            });
            
            // Compilar traducciones
            document.getElementById('cf7doli-compile-translations').addEventListener('click', function() {
                var btn = this;
                var result = document.getElementById('cf7doli-compile-result');
                btn.disabled = true;
                result.innerHTML = '⏳ Compilando...';
                
                fetch('<?php echo esc_url(admin_url('admin-ajax.php')); ?>', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                    body: 'action=cf7doli_compile_translations&nonce=<?php echo wp_create_nonce('cf7doli_compile'); ?>'
                })
                .then(r => r.json())
                .then(data => {
                    btn.disabled = false;
                    if (data.success) {
                        result.innerHTML = '✅ ' + data.data.message;
                        result.style.color = 'green';
                    } else {
                        result.innerHTML = '❌ ' + data.data;
                        result.style.color = 'red';
                    }
                })
                .catch(err => {
                    btn.disabled = false;
                    result.innerHTML = '❌ Error: ' + err.message;
                    result.style.color = 'red';
                });
            });
            </script>
            
            <!-- Modal del Editor Visual de JSON -->
            <div id="cf7doli-json-modal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.8); z-index:100000; overflow-y:auto;">
                <div style="max-width: 1400px; margin: 40px auto; background: #f8fafc; border-radius: 20px; padding: 30px; position: relative;">
                    <button onclick="closeJSONEditor()" style="position: absolute; top: 20px; right: 20px; background: #ef4444; color: white; border: none; padding: 10px 20px; border-radius: 8px; cursor: pointer; font-weight: bold;">✕ Cerrar</button>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-top: 20px;">
                        
                        <!-- Panel izquierdo: Editor -->
                        <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.05);">
                            <div style="margin-bottom: 20px;">
                                <h2 style="font-size: 24px; font-weight: 800; color: #1e293b; margin: 0;">Visual JSON Editor 🚀</h2>
                                <p style="color: #64748b; font-style: italic; font-size: 14px; margin-top: 5px;">Crea estructuras complejas sin tocar una sola llave.</p>
                            </div>
                            
                            <div id="json-editor-container" style="margin-bottom: 20px;"></div>

                            <div style="display: flex; gap: 10px;">
                                <button onclick="addField(document.getElementById('json-editor-container'))" style="flex: 1; background: #2563eb; color: white; padding: 15px; border: none; border-radius: 12px; font-weight: bold; cursor: pointer; box-shadow: 0 4px 15px rgba(37,99,235,0.3);">+ Dato Simple</button>
                                <button onclick="addGroup(document.getElementById('json-editor-container'))" style="flex: 1; background: #9333ea; color: white; padding: 15px; border: none; border-radius: 12px; font-weight: bold; cursor: pointer; box-shadow: 0 4px 15px rgba(147,51,234,0.3);">+ Crear Grupo { }</button>
                            </div>
                        </div>

                        <!-- Panel derecho: Preview -->
                        <div style="background: #1e293b; border-radius: 15px; padding: 25px; box-shadow: 0 10px 40px rgba(0,0,0,0.3);">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; padding: 0 10px;">
                                <div style="display: flex; gap: 8px;">
                                    <div style="width: 12px; height: 12px; border-radius: 50%; background: #ef4444;"></div>
                                    <div style="width: 12px; height: 12px; border-radius: 50%; background: #eab308;"></div>
                                    <div style="width: 12px; height: 12px; border-radius: 50%; background: #22c55e;"></div>
                                </div>
                                <button onclick="copyJSONToTextarea()" style="font-size: 11px; font-family: monospace; color: #94a3b8; border: 1px solid #334155; background: transparent; padding: 5px 15px; border-radius: 6px; cursor: pointer;">USAR JSON</button>
                            </div>
                            <pre id="json-editor-preview" style="color: #93c5fd; font-family: monospace; font-size: 13px; overflow: auto; max-height: 500px; line-height: 1.6; margin: 0;"></pre>
                        </div>

                    </div>
                </div>
            </div>

            <script>
            // Abrir/Cerrar modal
            document.getElementById('cf7doli-toggle-editor').addEventListener('click', function() {
                document.getElementById('cf7doli-json-modal').style.display = 'block';
                loadExistingJSON();
            });

            function closeJSONEditor() {
                document.getElementById('cf7doli-json-modal').style.display = 'none';
            }

            function loadExistingJSON() {
                const textarea = document.getElementById('cf7doli_field_mapping');
                const container = document.getElementById('json-editor-container');
                container.innerHTML = '';
                
                try {
                    if (textarea.value.trim()) {
                        const json = JSON.parse(textarea.value);
                        buildEditorFromJSON(json, container);
                    } else {
                        addField(container);
                    }
                } catch(e) {
                    addField(container);
                }
                renderJSON();
            }

            function buildEditorFromJSON(obj, container) {
                Object.keys(obj).forEach(key => {
                    if (typeof obj[key] === 'object' && !Array.isArray(obj[key])) {
                        const groupWrap = document.createElement('div');
                        groupWrap.className = 'nest-level';
                        groupWrap.style.borderLeft = '3px solid #60a5fa';
                        groupWrap.style.marginLeft = '1rem';
                        groupWrap.style.paddingLeft = '1rem';
                        groupWrap.style.marginTop = '15px';
                        groupWrap.style.marginBottom = '15px';
                        
                        groupWrap.innerHTML = `
                            <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 10px; background: #f3e8ff; padding: 10px; border-radius: 8px;">
                                <input type="text" value="${key}" class="key-input" style="font-weight: bold; color: #7c3aed; background: transparent; outline: none; width: 100%; border: none;" oninput="renderJSON()">
                                <button onclick="this.parentElement.parentElement.remove(); renderJSON()" style="color: #c084fc; background: none; border: none; cursor: pointer;">✕</button>
                            </div>
                            <div class="sub-fields" style="margin-left: 15px;"></div>
                            <div style="display: flex; gap: 10px; margin-top: 10px; margin-left: 15px;">
                                <button onclick="addField(this.parentElement.previousElementSibling)" style="font-size: 10px; text-transform: uppercase; letter-spacing: 0.05em; font-weight: bold; color: #2563eb; background: none; border: none; cursor: pointer;">+ Campo</button>
                                <button onclick="addGroup(this.parentElement.previousElementSibling)" style="font-size: 10px; text-transform: uppercase; letter-spacing: 0.05em; font-weight: bold; color: #9333ea; background: none; border: none; cursor: pointer;">+ Grupo</button>
                            </div>
                        `;
                        container.appendChild(groupWrap);
                        buildEditorFromJSON(obj[key], groupWrap.querySelector('.sub-fields'));
                    } else {
                        const row = document.createElement('div');
                        row.style.display = 'flex';
                        row.style.gap = '8px';
                        row.style.alignItems = 'center';
                        row.style.background = '#f9fafb';
                        row.style.padding = '8px';
                        row.style.borderRadius = '8px';
                        row.style.border = '1px solid #e5e7eb';
                        row.style.marginBottom = '8px';
                        
                        const type = typeof obj[key] === 'number' ? 'number' : (typeof obj[key] === 'boolean' ? 'bool' : 'text');
                        
                        row.innerHTML = `
                            <input type="text" value="${key}" placeholder="Nombre" class="key-input" style="width: 33%; padding: 8px; border-radius: 6px; border: 1px solid #d1d5db; font-size: 13px; outline: none;" oninput="renderJSON()">
                            <select class="type-input" style="padding: 8px; background: white; border-radius: 6px; border: 1px solid #d1d5db; font-size: 12px;" onchange="renderJSON()">
                                <option value="text" ${type === 'text' ? 'selected' : ''}>Texto</option>
                                <option value="number" ${type === 'number' ? 'selected' : ''}>Número</option>
                                <option value="bool" ${type === 'bool' ? 'selected' : ''}>Si/No</option>
                            </select>
                            <input type="text" value="${obj[key]}" placeholder="Valor" class="value-input" style="width: 100%; padding: 8px; border-radius: 6px; border: 1px solid #d1d5db; font-size: 13px; outline: none;" oninput="renderJSON()">
                            <button onclick="this.parentElement.remove(); renderJSON()" style="color: #d1d5db; background: none; border: none; cursor: pointer;">✕</button>
                        `;
                        container.appendChild(row);
                    }
                });
            }

            function addField(container) {
                const row = document.createElement('div');
                row.style.display = 'flex';
                row.style.gap = '8px';
                row.style.alignItems = 'center';
                row.style.background = '#f9fafb';
                row.style.padding = '8px';
                row.style.borderRadius = '8px';
                row.style.border = '1px solid #e5e7eb';
                row.style.marginBottom = '8px';
                row.style.animation = 'fadeIn 0.2s ease-out';
                
                row.innerHTML = `
                    <input type="text" placeholder="Nombre" class="key-input" style="width: 33%; padding: 8px; border-radius: 6px; border: 1px solid #d1d5db; font-size: 13px; outline: none;" oninput="renderJSON()">
                    <select class="type-input" style="padding: 8px; background: white; border-radius: 6px; border: 1px solid #d1d5db; font-size: 12px;" onchange="renderJSON()">
                        <option value="text">Texto</option>
                        <option value="number">Número</option>
                        <option value="bool">Si/No</option>
                    </select>
                    <input type="text" placeholder="Valor" class="value-input" style="width: 100%; padding: 8px; border-radius: 6px; border: 1px solid #d1d5db; font-size: 13px; outline: none;" oninput="renderJSON()">
                    <button onclick="this.parentElement.remove(); renderJSON()" style="color: #d1d5db; background: none; border: none; cursor: pointer; font-size: 16px;">✕</button>
                `;
                container.appendChild(row);
                renderJSON();
            }

            function addGroup(container) {
                const groupWrap = document.createElement('div');
                groupWrap.className = 'nest-level';
                groupWrap.style.borderLeft = '3px solid #60a5fa';
                groupWrap.style.marginLeft = '1rem';
                groupWrap.style.paddingLeft = '1rem';
                groupWrap.style.marginTop = '15px';
                groupWrap.style.marginBottom = '15px';
                groupWrap.style.animation = 'fadeIn 0.2s ease-out';
                
                groupWrap.innerHTML = `
                    <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 10px; background: #f3e8ff; padding: 10px; border-radius: 8px;">
                        <input type="text" placeholder="Nombre del Grupo" class="key-input" style="font-weight: bold; color: #7c3aed; background: transparent; outline: none; width: 100%; border: none;" oninput="renderJSON()">
                        <button onclick="this.parentElement.parentElement.remove(); renderJSON()" style="color: #c084fc; background: none; border: none; cursor: pointer; font-size: 16px;">✕</button>
                    </div>
                    <div class="sub-fields" style="margin-left: 15px;"></div>
                    <div style="display: flex; gap: 10px; margin-top: 10px; margin-left: 15px;">
                        <button onclick="addField(this.parentElement.previousElementSibling)" style="font-size: 10px; text-transform: uppercase; letter-spacing: 0.05em; font-weight: bold; color: #2563eb; background: none; border: none; cursor: pointer;">+ Campo</button>
                        <button onclick="addGroup(this.parentElement.previousElementSibling)" style="font-size: 10px; text-transform: uppercase; letter-spacing: 0.05em; font-weight: bold; color: #9333ea; background: none; border: none; cursor: pointer;">+ Grupo</button>
                    </div>
                `;
                container.appendChild(groupWrap);
                renderJSON();
            }

            function getObjectData(container) {
                let data = {};
                const children = Array.from(container.children);
                
                children.forEach(child => {
                    if (child.style.display === 'flex' && child.querySelector('.value-input')) {
                        const key = child.querySelector('.key-input').value.trim();
                        const val = child.querySelector('.value-input').value;
                        const type = child.querySelector('.type-input').value;
                        
                        if (key) {
                            if (type === 'number') data[key] = val === "" ? 0 : Number(val);
                            else if (type === 'bool') data[key] = (val.toLowerCase() === 'si' || val.toLowerCase() === 'true' || val === '1');
                            else data[key] = val;
                        }
                    } else if (child.classList.contains('nest-level')) {
                        const key = child.querySelector('.key-input').value.trim();
                        const subContainer = child.querySelector('.sub-fields');
                        if (key) {
                            data[key] = getObjectData(subContainer);
                        }
                    }
                });
                return data;
            }

            function renderJSON() {
                const data = getObjectData(document.getElementById('json-editor-container'));
                document.getElementById('json-editor-preview').textContent = JSON.stringify(data, null, 4);
            }

            function copyJSONToTextarea() {
                const json = document.getElementById('json-editor-preview').textContent;
                document.getElementById('cf7doli_field_mapping').value = json;
                closeJSONEditor();
                alert('✅ JSON copiado al campo de configuración');
            }

            // Animación CSS
            const style = document.createElement('style');
            style.textContent = '@keyframes fadeIn { from { opacity: 0; transform: translateX(-10px); } to { opacity: 1; transform: translateX(0); } }';
            document.head.appendChild(style);
            </script>
            
            <hr style="margin: 40px 0 20px 0;" />
            
            <div style="text-align: center; padding: 20px; background: #f9f9f9; border-radius: 8px; margin-top: 20px;">
                <p style="margin: 0 0 10px 0; color: #666; font-size: 14px;">
                    <strong>Contact Form 7 to Dolibarr</strong> v1.0.0
                </p>
                <p style="margin: 0 0 10px 0; color: #666; font-size: 13px;">
                    Developed by <a href="https://carlos-herrera.com" target="_blank" style="color: #0073aa; text-decoration: none;"><strong>Carlos Herrera</strong></a>
                </p>
                <p style="margin: 0; color: #999; font-size: 12px;">
                    Built with <a href="https://antonellaframework.com" target="_blank" style="color: #0073aa; text-decoration: none;">Antonella Framework</a> 
                    | <a href="https://carlos-herrera.com/plugins/cf7-to-dolibarr" target="_blank" style="color: #0073aa; text-decoration: none;">Documentation</a>
                </p>
            </div>
        </div>
        <?php
    }

    public static function save_settings()
    {
        Security::check_user_capability('manage_options');
        
        try {
            Security::verify_nonce('cf7doli_nonce', 'cf7doli_config_action');
            
            $dolibarr_url = Security::sanitize_input($_POST['cf7doli_dolibarr_url'] ?? '', 'url');
            $dolibarr_key = Security::sanitize_input($_POST['cf7doli_dolibarr_key'] ?? '', 'text');
            $entity_type = Security::sanitize_input($_POST['cf7doli_entity_type'] ?? 'thirdparty', 'text');
            $field_mapping = Security::sanitize_input($_POST['cf7doli_field_mapping'] ?? '', 'textarea');
            
            if (empty($dolibarr_url) || empty($dolibarr_key)) {
                throw new \Exception('Dolibarr URL and API Key are required');
            }
            
            update_option('cf7doli_dolibarr_url', rtrim($dolibarr_url, '/'));
            update_option('cf7doli_dolibarr_key', $dolibarr_key);
            update_option('cf7doli_entity_type', $entity_type);
            update_option('cf7doli_field_mapping', $field_mapping);
            
        } catch (\Exception $e) {
            error_log('CF7 to Dolibarr Settings Error: ' . $e->getMessage());
        }
    }

    public static function ajax_test_connection()
    {
        if (!wp_verify_nonce($_POST['nonce'] ?? '', 'cf7doli_test')) {
            wp_send_json_error('Invalid nonce');
        }
        
        Security::check_user_capability('manage_options');
        
        try {
            $dolibarr = new DolibarrService();
            $result = $dolibarr->test_connection();
            
            if (is_wp_error($result)) {
                wp_send_json_error($result->get_error_message());
            } else {
                $version = $result['version'] ?? $result['success']['dolibarr_version'] ?? 'unknown';
                $environment = $result['success']['environment'] ?? 'unknown';
                $message = sprintf(
                    __('Connection successful! Dolibarr v%s (%s)', 'cf7todolibarr'),
                    $version,
                    $environment
                );
                wp_send_json_success(['message' => $message, 'data' => $result]);
            }
        } catch (\Exception $e) {
            wp_send_json_error($e->getMessage());
        }
    }

    public static function ajax_compile_translations()
    {
        if (!wp_verify_nonce($_POST['nonce'] ?? '', 'cf7doli_compile')) {
            wp_send_json_error('Invalid nonce');
        }
        
        Security::check_user_capability('manage_options');
        
        try {
            $plugin_dir = dirname(dirname(__DIR__));
            $languages_dir = $plugin_dir . '/languages';
            
            // Buscar todos los archivos .po
            $po_files = glob($languages_dir . '/cf7todolibarr-*.po');
            
            if (empty($po_files)) {
                wp_send_json_error('No se encontraron archivos .po');
            }
            
            $compiled = [];
            $errors = [];
            
            foreach ($po_files as $po_file) {
                $mo_file = str_replace('.po', '.mo', $po_file);
                $locale = basename($po_file, '.po');
                $locale = str_replace('cf7todolibarr-', '', $locale);
                
                if (self::compile_po_to_mo($po_file, $mo_file)) {
                    $compiled[] = $locale . ' (' . filesize($mo_file) . ' bytes)';
                } else {
                    $errors[] = $locale;
                }
            }
            
            if (!empty($compiled)) {
                $message = 'Compilados: ' . implode(', ', $compiled);
                if (!empty($errors)) {
                    $message .= ' | Errores: ' . implode(', ', $errors);
                }
                wp_send_json_success(['message' => $message]);
            } else {
                wp_send_json_error('Error al compilar todas las traducciones');
            }
        } catch (\Exception $e) {
            wp_send_json_error($e->getMessage());
        }
    }

    private static function compile_po_to_mo($input, $output)
    {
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
        
        unset($hash['']);
        ksort($hash);
        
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
        
        $mo = pack('Iiiiiii', 0x950412de, 0, count($hash), 28, 28 + count($hash) * 8, 0, 28 + count($hash) * 16);
        
        foreach ($offsets as $v) {
            $mo .= pack('ii', $v[1], $v[0] + $keystart);
        }
        
        foreach ($offsets as $v) {
            $mo .= pack('ii', $v[3], $v[2] + $valuestart);
        }
        
        $mo .= $ids . $strs;
        
        return file_put_contents($output, $mo) !== false;
    }
}
