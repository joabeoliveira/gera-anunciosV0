<?php
/**
 * Processador de importação CSV
 * 
 * @package AnunciosAfiliados
 */

// Prevenir acesso direto
if (!defined('ABSPATH')) {
    exit;
}

class Affiliate_Ads_CSV_Processor {
    
    private static $instance = null;
    private $allowed_mime_types = array(
        'text/csv',
        'text/plain',
        'application/csv',
        'text/comma-separated-values',
        'application/excel',
        'application/vnd.ms-excel',
        'application/vnd.msexcel',
        'text/anytext',
        'application/octet-stream',
        'application/txt'
    );
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Processar upload de arquivo CSV
     */
    public function process_upload($file) {
        if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            return new WP_Error('invalid_upload', 'Arquivo inválido ou não enviado.');
        }
        
        // Verificar tipo de arquivo
        $filetype = wp_check_filetype($file['name']);
        if (!in_array($filetype['type'], $this->allowed_mime_types)) {
            return new WP_Error('invalid_type', 'Tipo de arquivo não permitido. Use CSV.');
        }
        
        // Verificar erro de upload
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return new WP_Error('upload_error', 'Erro no upload do arquivo.');
        }
        
        // Ler arquivo CSV
        $data = $this->read_csv_file($file['tmp_name']);
        if (is_wp_error($data)) {
            return $data;
        }
        
        // Validar dados
        $validation = $this->validate_csv_data($data);
        if (is_wp_error($validation)) {
            return $validation;
        }
        
        // Importar anúncios
        return $this->import_ads($data);
    }
    
    /**
     * Ler arquivo CSV
     */
    private function read_csv_file($file_path) {
        if (!file_exists($file_path)) {
            return new WP_Error('file_not_found', 'Arquivo não encontrado.');
        }
        
        $handle = fopen($file_path, 'r');
        if (!$handle) {
            return new WP_Error('file_open_error', 'Não foi possível abrir o arquivo.');
        }
        
        $data = array();
        $headers = array();
        $row_count = 0;
        
        while (($row = fgetcsv($handle, 1000, ',')) !== FALSE) {
            $row_count++;
            
            // Pular linhas vazias
            if (empty(array_filter($row))) {
                continue;
            }
            
            // Primeira linha são os headers
            if ($row_count === 1) {
                $headers = array_map('trim', $row);
                continue;
            }
            
            // Combinar headers com valores
            $row_data = array();
            foreach ($headers as $index => $header) {
                $value = isset($row[$index]) ? trim($row[$index]) : '';
                $row_data[$header] = $value;
            }
            
            $data[] = $row_data;
        }
        
        fclose($handle);
        
        if (empty($data)) {
            return new WP_Error('empty_file', 'O arquivo está vazio ou não contém dados válidos.');
        }
        
        return $data;
    }
    
    /**
     * Validar dados do CSV
     */
    private function validate_csv_data($data) {
        $required_fields = array('title', 'image_url', 'affiliate_url');
        $errors = array();
        
        foreach ($data as $index => $row) {
            $line = $index + 2; // +2 porque a primeira linha é header e index começa em 0
            
            // Verificar campos obrigatórios
            foreach ($required_fields as $field) {
                if (empty($row[$field])) {
                    $errors[] = "Linha {$line}: Campo '{$field}' é obrigatório.";
                }
            }
            
            // Validar URLs
            if (!empty($row['image_url']) && !filter_var($row['image_url'], FILTER_VALIDATE_URL)) {
                $errors[] = "Linha {$line}: URL da imagem inválida.";
            }
            
            if (!empty($row['affiliate_url']) && !filter_var($row['affiliate_url'], FILTER_VALIDATE_URL)) {
                $errors[] = "Linha {$line}: URL de afiliado inválida.";
            }
            
            if (!empty($row['video_url']) && !filter_var($row['video_url'], FILTER_VALIDATE_URL)) {
                $errors[] = "Linha {$line}: URL de vídeo inválida.";
            }
        }
        
        if (!empty($errors)) {
            return new WP_Error('validation_error', implode('<br>', $errors));
        }
        
        return true;
    }
    
    /**
     * Importar anúncios do CSV
     */
    private function import_ads($data) {
        $db = Affiliate_Ads_Database::get_instance();
        $imported = 0;
        $skipped = 0;
        $errors = array();
        
        foreach ($data as $index => $row) {
            $line = $index + 2;
            
            try {
                // Verificar se já existe pelo título
                $existing = $this->find_existing_ad($row['title']);
                if ($existing) {
                    $skipped++;
                    continue;
                }
                
                // Preparar dados para inserção
                $ad_data = array(
                    'title' => sanitize_text_field($row['title']),
                    'description' => sanitize_textarea_field($row['description'] ?? ''),
                    'image_url' => esc_url_raw($row['image_url']),
                    'video_url' => !empty($row['video_url']) ? esc_url_raw($row['video_url']) : '',
                    'affiliate_url' => esc_url_raw($row['affiliate_url']),
                    'button_text' => sanitize_text_field($row['button_text'] ?? 'Saiba mais'),
                    'sponsored_text' => sanitize_text_field($row['sponsored_text'] ?? 'Conteúdo Patrocinado'),
                    'group_id' => intval($row['group_id'] ?? 0),
                    'template' => sanitize_text_field($row['template'] ?? 'grid-3-colunas')
                );
                
                // Inserir no banco de dados
                $result = $db->insert_ad($ad_data);
                if ($result) {
                    $imported++;
                } else {
                    $errors[] = "Linha {$line}: Erro ao inserir no banco de dados.";
                }
                
            } catch (Exception $e) {
                $errors[] = "Linha {$line}: " . $e->getMessage();
            }
        }
        
        return array(
            'imported' => $imported,
            'skipped' => $skipped,
            'errors' => $errors
        );
    }
    
    /**
     * Verificar se anúncio já existe
     */
    private function find_existing_ad($title) {
        global $wpdb;
        $table = $wpdb->prefix . 'affiliate_ads';
        
        return $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM $table WHERE title = %s LIMIT 1", 
            sanitize_text_field($title)
        ));
    }
    
    /**
     * Gerar template CSV para download
     */
    public function generate_template() {
        $filename = 'template-anuncios-afiliados-' . date('Y-m-d') . '.csv';
        
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=' . $filename);
        
        $output = fopen('php://output', 'w');
        
        // Headers
        $headers = array(
            'title',
            'description',
            'image_url',
            'video_url',
            'affiliate_url',
            'button_text',
            'sponsored_text',
            'group_id',
            'template'
        );
        
        fputcsv($output, $headers);
        
        // Dados de exemplo
        $example = array(
            'Produto Exemplo',
            'Descrição do produto exemplo',
            'https://exemplo.com/imagem.jpg',
            'https://exemplo.com/video.mp4',
            'https://afiliado.com/link?ref=123',
            'Saiba mais',
            'Conteúdo Patrocinado',
            '1',
            'grid-3-colunas'
        );
        
        fputcsv($output, $example);
        
        fclose($output);
        exit;
    }
    
    /**
     * Validar arquivo antes do upload
     */
    public function validate_file($file) {
        if (!isset($file['tmp_name'])) {
            return new WP_Error('invalid_file', 'Arquivo inválido.');
        }
        
        // Verificar extensão
        $file_ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        if (strtolower($file_ext) !== 'csv') {
            return new WP_Error('invalid_extension', 'Apenas arquivos CSV são permitidos.');
        }
        
        // Verificar tamanho (máximo 2MB)
        if ($file['size'] > 2097152) {
            return new WP_Error('file_too_large', 'O arquivo deve ter no máximo 2MB.');
        }
        
        return true;
    }
}