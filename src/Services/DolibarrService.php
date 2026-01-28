<?php

namespace CFTODOLI\Services;

class DolibarrService
{
    private $api_url;
    private $api_key;
    private $entity_type;
    private $field_mapping;

    public function __construct()
    {
        $base_url = get_option('cf7doli_dolibarr_url', '');
        $this->api_url = rtrim($base_url, '/');
        
        if (!str_contains($this->api_url, '/api/index.php')) {
            $this->api_url .= '/api/index.php';
        }
        
        $this->api_key = get_option('cf7doli_dolibarr_key', '');
        $this->entity_type = get_option('cf7doli_entity_type', 'thirdparty');
        
        error_log('[CF7→Dolibarr] Entity type configured: ' . $this->entity_type);
        
        $mapping_json = get_option('cf7doli_field_mapping', '');
        $this->field_mapping = !empty($mapping_json) ? json_decode($mapping_json, true) : [];
    }

    public function test_connection()
    {
        if (empty($this->api_url) || empty($this->api_key)) {
            return new \WP_Error('missing_config', __('Dolibarr URL and API Key must be configured', 'cf7todolibarr'));
        }

        $test_url = $this->api_url . '/status';
        error_log('[CF7→Dolibarr] Testing connection to: ' . $test_url);

        $response = wp_remote_get($test_url, [
            'headers' => [
                'DOLAPIKEY' => $this->api_key,
                'Accept' => 'application/json'
            ],
            'timeout' => 15
        ]);

        if (is_wp_error($response)) {
            error_log('[CF7→Dolibarr] Connection error: ' . $response->get_error_message());
            return $response;
        }

        $code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        error_log('[CF7→Dolibarr] Response code: ' . $code);
        error_log('[CF7→Dolibarr] Response body: ' . $body);

        if ($code !== 200) {
            return new \WP_Error('connection_failed', 'HTTP ' . $code . ': ' . ($data['error']['message'] ?? $body));
        }

        if (isset($data['success']['dolibarr_version'])) {
            $data['version'] = $data['success']['dolibarr_version'];
        }

        return $data;
    }

    public function send_to_dolibarr($posted_data, $form_id, $form_title)
    {
        if (empty($this->api_url) || empty($this->api_key)) {
            return new \WP_Error('missing_config', __('Dolibarr not configured', 'cf7todolibarr'));
        }

        $mapped_data = $this->map_fields($posted_data);
        
        $endpoint = $this->get_endpoint_for_entity();
        $payload = $this->build_payload($mapped_data, $form_id, $form_title);
        
        $full_url = $this->api_url . '/' . $endpoint;
        
        error_log('[CF7→Dolibarr] Sending to: ' . $full_url);
        error_log('[CF7→Dolibarr] Payload: ' . json_encode($payload, JSON_PRETTY_PRINT));

        $response = wp_remote_post($full_url, [
            'headers' => [
                'DOLAPIKEY' => $this->api_key,
                'Content-Type' => 'application/json',
                'Accept' => 'application/json'
            ],
            'body' => json_encode($payload),
            'timeout' => 30
        ]);

        if (is_wp_error($response)) {
            error_log('[CF7→Dolibarr] WP Error: ' . $response->get_error_message());
            return $response;
        }

        $code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
        
        error_log('[CF7→Dolibarr] Response code: ' . $code);
        error_log('[CF7→Dolibarr] Response body: ' . $body);

        if ($code < 200 || $code >= 300) {
            $error_message = $data['error']['message'] ?? $body;
            
            if ($code === 501 && str_contains($error_message, 'API not found')) {
                $error_message .= ' - The "' . $this->entity_type . '" endpoint is not available. Try changing Entity Type to "Third Party" in plugin settings.';
            }
            
            return new \WP_Error('api_error', 'Dolibarr API Error: ' . $error_message);
        }

        return $data;
    }

    private function map_fields($posted_data)
    {
        if (empty($this->field_mapping)) {
            return $posted_data;
        }

        $mapped = [];
        foreach ($this->field_mapping as $cf7_field => $doli_field) {
            if (isset($posted_data[$cf7_field])) {
                $mapped[$doli_field] = $posted_data[$cf7_field];
            }
        }

        foreach ($posted_data as $key => $value) {
            if (!isset($this->field_mapping[$key])) {
                $mapped[$key] = $value;
            }
        }

        return $mapped;
    }

    private function get_endpoint_for_entity()
    {
        $endpoints = [
            'thirdparty' => 'thirdparties',
            'contact' => 'contacts',
            'lead' => 'leads'
        ];

        return $endpoints[$this->entity_type] ?? 'thirdparties';
    }

    private function build_payload($data, $form_id, $form_title)
    {
        switch ($this->entity_type) {
            case 'thirdparty':
                return $this->build_thirdparty_payload($data, $form_id, $form_title);
            
            case 'contact':
                return $this->build_contact_payload($data, $form_id, $form_title);
            
            case 'lead':
                return $this->build_lead_payload($data, $form_id, $form_title);
            
            default:
                return $this->build_thirdparty_payload($data, $form_id, $form_title);
        }
    }

    private function build_thirdparty_payload($data, $form_id, $form_title)
    {
        $name = $data['company'] ?? $data['name'] ?? $data['your-name'] ?? 'CF7 Lead';
        $email = $data['email'] ?? $data['your-email'] ?? '';
        $phone = $data['phone'] ?? $data['your-phone'] ?? $data['telephone'] ?? '';
        
        $note_private = 'Source: Contact Form 7' . "\n";
        $note_private .= 'Form: ' . $form_title . ' (ID: ' . $form_id . ')' . "\n";
        $note_private .= 'Date: ' . date('Y-m-d H:i:s') . "\n";
        
        $code_client = 'CF7-' . strtoupper(substr(md5($email . time()), 0, 8));
        
        // Determinar el tipo de tercero según la configuración
        $entity_type = $this->entity_type;
        $client_value = '2'; // Default: Prospect
        $fournisseur_value = 0;
        $prospect_value = 1;
        
        if ($entity_type === 'thirdparty_customer') {
            $client_value = '1'; // Cliente
            $prospect_value = 0;
        } elseif ($entity_type === 'thirdparty_supplier') {
            $client_value = '4'; // Proveedor
            $fournisseur_value = 1;
            $prospect_value = 0;
        } elseif ($entity_type === 'thirdparty_prospect' || $entity_type === 'thirdparty') {
            $client_value = '2'; // Prospect/Lead
            $prospect_value = 1;
        }
        
        $payload = [
            'name' => $name,
            'email' => $email,
            'client' => $client_value,
            'status' => '1',
            'code_client' => $code_client,
            'note_private' => $note_private
        ];
        
        // Agregar campos específicos según el tipo
        if ($prospect_value) {
            $payload['prospect'] = $prospect_value;
            $payload['fk_prospectlevel'] = 'PL_MEDIUM';
        }
        
        if ($fournisseur_value) {
            $payload['fournisseur'] = $fournisseur_value;
        }

        if (!empty($phone)) {
            $payload['phone'] = $phone;
        }

        if (isset($data['address'])) {
            $payload['address'] = $data['address'];
        }

        if (isset($data['zip'])) {
            $payload['zip'] = $data['zip'];
        }

        if (isset($data['town']) || isset($data['city'])) {
            $payload['town'] = $data['town'] ?? $data['city'];
        }

        if (isset($data['country'])) {
            $payload['country_code'] = strtoupper($data['country']);
        } else {
            $payload['country_code'] = 'ES';
        }

        if (isset($data['message']) || isset($data['your-message'])) {
            $message = $data['message'] ?? $data['your-message'];
            $payload['note_private'] .= "\n--- Message ---\n" . $message . "\n";
        }

        $excluded_fields = ['name', 'your-name', 'email', 'your-email', 'phone', 'your-phone', 'telephone', 'company', 'address', 'zip', 'town', 'city', 'country', 'message', 'your-message'];
        
        $extra_data = '';
        foreach ($data as $key => $value) {
            if (!in_array($key, $excluded_fields) && !str_starts_with($key, 'acceptance-') && !str_starts_with($key, '_')) {
                if (is_string($value) || is_numeric($value)) {
                    $label = ucfirst(str_replace(['-', '_'], ' ', $key));
                    $extra_data .= $label . ': ' . $value . "\n";
                }
            }
        }
        
        if (!empty($extra_data)) {
            $payload['note_private'] .= "\n--- Additional Data ---\n" . $extra_data;
        }

        return $payload;
    }

    private function build_contact_payload($data, $form_id, $form_title)
    {
        $names = $this->parse_name($data['name'] ?? $data['your-name'] ?? '');
        
        $payload = [
            'firstname' => $names['firstname'],
            'lastname' => $names['lastname'],
            'email' => $data['email'] ?? $data['your-email'] ?? '',
            'phone_pro' => $data['phone'] ?? $data['your-phone'] ?? '',
            'note_private' => 'Source: Contact Form 7 (Form ID: ' . $form_id . ' - ' . $form_title . ')'
        ];

        if (isset($data['company'])) {
            $payload['socid'] = 0;
        }

        if (isset($data['message']) || isset($data['your-message'])) {
            $message = $data['message'] ?? $data['your-message'];
            $payload['note_private'] .= "\n\nMessage:\n" . $message;
        }

        return $payload;
    }

    private function build_lead_payload($data, $form_id, $form_title)
    {
        $payload = [
            'ref' => 'CF7-' . $form_id . '-' . time(),
            'ref_ext' => 'Form: ' . $form_title,
            'description' => 'Lead from Contact Form 7',
            'amount' => 0,
            'percent' => 0
        ];

        if (isset($data['name']) || isset($data['your-name'])) {
            $payload['description'] .= "\nName: " . ($data['name'] ?? $data['your-name']);
        }

        if (isset($data['email']) || isset($data['your-email'])) {
            $payload['description'] .= "\nEmail: " . ($data['email'] ?? $data['your-email']);
        }

        if (isset($data['phone']) || isset($data['your-phone'])) {
            $payload['description'] .= "\nPhone: " . ($data['phone'] ?? $data['your-phone']);
        }

        if (isset($data['message']) || isset($data['your-message'])) {
            $payload['description'] .= "\n\nMessage:\n" . ($data['message'] ?? $data['your-message']);
        }

        return $payload;
    }

    private function parse_name($full_name)
    {
        $parts = explode(' ', trim($full_name), 2);
        
        return [
            'firstname' => $parts[0] ?? '',
            'lastname' => $parts[1] ?? ''
        ];
    }
}
