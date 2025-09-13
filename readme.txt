=== Gerador de Anúncios para Afiliados ===
Contributors: seunome
Donate link: https://seusite.com/doacao
Tags: anúncios, afiliados, marketing, produtos, grid, csv, importação
Requires at least: 5.6
Tested up to: 6.4
Stable tag: 1.0.0
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Crie e gerencie anúncios em grid para programas de afiliados com importação CSV.

== Descrição ==

Gerador de Anúncios para Afiliados é um plugin WordPress que permite criar belos grids de produtos para seus programas de afiliados. Com interface intuitiva e sistema de importação por CSV, você pode gerenciar centenas de anúncios de forma eficiente.

**Recursos principais:**

* Criação manual de anúncios com preview em tempo real
* Importação em massa via arquivo CSV
* Múltiplos templates (grid, carrossel, lista)
* Shortcodes para inserção fácil em posts/páginas
* Widget para áreas de widget
* Totalmente responsivo
* Personalização de cores e estilos
* Suporte a imagens, GIFs e vídeos

== Instalação ==

1. Faça o upload do plugin para a pasta `/wp-content/plugins/`
2. Ative o plugin através do menu 'Plugins' no WordPress
3. Acesse o menu 'Anúncios Afiliados' para começar a usar

== Perguntas Frequentes ==

= Como importar produtos via CSV? =
Acesse a aba "Importar CSV" no painel do plugin, faça o download do template, preencha com seus produtos e faça o upload.

= Posso usar diferentes layouts? =
Sim, o plugin inclui templates para grid de 2, 3 ou 4 colunas, carrossel e lista.

= Os anúncios são responsivos? =
Sim, todos os templates são totalmente responsivos e se adaptam a dispositivos móveis.

= Posso personalizar as cores? =
Sim, na aba "Configurações" você pode personalizar cores do botão, fundo, texto e bordas.

== Changelog ==

= 1.0.0 =
* Versão inicial do plugin
* Sistema de criação manual de anúncios
* Importação por CSV
* 5 templates diferentes
* Shortcode e widget
* Personalização de cores

== Upgrade Notice ==

= 1.0.0 =
Versão inicial do plugin.

== Informações Adicionais ==

Para suporte, visite: https://seusite.com/suporte
Para documentação completa: https://seusite.com/documentacao


Estrutura do projeto

meu-plugin-anuncios-afiliados/
│
├── meu-plugin-anuncios-afiliados.php          # Arquivo principal do plugin
├── readme.txt                                 # Documentação do plugin
├── uninstall.php                              # Script de desinstalação
│
├── includes/
│   ├── class-database.php                     # Classe para operações com o banco
│   ├── class-csv-processor.php                # Processador de importação CSV
│   ├── class-shortcode-generator.php          # Gerador de shortcodes
│   ├── class-ad-templates.php                 # Sistema de templates
│   └── class-ajax-handler.php                 # Manipulador de requisições AJAX
│
├── admin/
│   ├── css/
│   │   └── admin-style.css                    # Estilos da área administrativa
│   ├── js/
│   │   └── admin-script.js                    # Scripts da área administrativa
│   ├── partials/
│   │   ├── admin-display.php                  # Página principal de admin
│   │   ├── import-csv.php                     # Interface de importação
│   │   ├── ad-settings.php                    # Configurações
│   │   └── ad-templates.php                   # Gerenciador de templates
│   └── class-admin.php                        # Classe principal da admin
│
├── public/
│   ├── css/
│   │   └── public-style.css                   # Estilos para o frontend
│   ├── js/
│   │   └── public-script.js                   # Scripts para o frontend
│   ├── partials/
│   │   └── ad-display.php                     # Template de exibição
│   └── class-public.php                       # Classe para o frontend
│
├── templates/
│   ├── grid-2-colunas.php                     # Template: Grid 2 colunas
│   ├── grid-3-colunas.php                     # Template: Grid 3 colunas
│   ├── grid-4-colunas.php                     # Template: Grid 4 colunas
│   ├── carousel.php                           # Template: Carousel
│   └── list.php                               # Template: Lista
│
├── assets/
│   ├── images/                                # Imagens e ícones
│   ├── js/                                    # Bibliotecas JS específicas
│   └── css/                                   # Bibliotecas CSS específicas
│
└── languages/
    ├── meu-plugin-pt_BR.po                    # Traduções Português Brasil
    └── meu-plugin-pt_BR.mo                    # Traduções compiladas

