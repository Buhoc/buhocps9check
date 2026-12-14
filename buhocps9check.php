<?php
/**
 * Buhoc PrestaShop 9 Compatibility Checker
 *
 * Se instala en la tienda actual (PrestaShop 1.6, 1.7, 8 o 9) y comprueba qué fallará al
 * migrar a PrestaShop 9: módulos, tema, overrides y servidor. Solo lee: no cambia nada.
 *
 * Las listas de clases, métodos y hooks retirados (data/ps9.php) salen de comparar el
 * código de PrestaShop 1.6.1.24 y 1.7.8.11 con el de PrestaShop 9.2.1.
 *
 * Escrito para PHP 5.6 o superior, porque se instala en tiendas antiguas.
 *
 * @author    Buhoc <https://www.buhoc.com>
 * @copyright Buhoc
 * @license   MIT
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

require_once dirname(__FILE__) . '/classes/BuhocPs9Scanner.php';
require_once dirname(__FILE__) . '/classes/BuhocPs9Xlsx.php';

// Herramientas para el MCP oficial de PrestaShop (src/). Solo existen a partir de PHP 8.1.
if (version_compare(PHP_VERSION, '8.1.0', '>=')) {
    spl_autoload_register(function ($class) {
        $prefix = 'Buhoc\\Module\\Ps9Check\\';
        if (strpos($class, $prefix) === 0) {
            $file = dirname(__FILE__) . '/src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
            if (is_file($file)) {
                require_once $file;
            }
        }
    });
}

class Buhocps9check extends Module
{
    const NOTICE_URL = 'https://www.buhoc.com/wp-json/buhoc/v1/aviso';

    const GUIDE_URL = 'https://www.buhoc.com/migrar-prestashop-9/';
    const PARTNER_URL = 'https://www.factoriadigital.com/gestion/aff.php?aff=300';
    const LATEST_KEY = 'BUHOCPS9CHECK_LATEST';
    // Versión usada si no se puede consultar GitHub: la de los datos del análisis.
    const FALLBACK_VERSION = '9.2.1';
    // Textos editables desde el panel, por idioma. Vacío = texto por defecto.
    const TEXT_PREFIX = 'BUHOCPS9CHECK_TXT_';
    const FREE_KEY = 'BUHOCPS9CHECK_FREE_MODULES';
    // Módulos oficiales gratuitos de pasarelas, transportistas y servicios: el proveedor publica la versión
    // nueva sin coste. Se puede ampliar desde el panel.
    const FREE_MODULES = 'paypal braintreeofficial ps_checkout stripe_official redsys bizum mollie amazonpay sequra aplazame alma scalapay paycomet adyenofficial monei klarnapayments klarnaofficial payplug hipay_enterprise ps_accounts ps_eventbus ps_mbo ps_facebook psxmarketingwithgoogle ps_metrics correosoficial packlink sendcloud mondialrelay colissimo boxtalconnect mailchimppro klaviyops doofinder smartsupp';
    const TEXTS = array('action_blocked', 'action_review', 'action_retired', 'action_free', 'action_disabled',
        'note_intro', 'note_budget', 'note_work', 'note_theme_replace', 'note_theme_update', 'note_theme_modules', 'note_theme_modules_update',
        'note_modules_title', 'note_free_title', 'note_modules_ok');
    const RELEASES_URL = 'https://api.github.com/repos/PrestaShop/PrestaShop/releases?per_page=40';

    public function __construct()
    {
        $this->name = 'buhocps9check';
        $this->tab = 'administration';
        $this->version = '1.6.4';
        $this->author = 'Buhoc';
        $this->need_instance = 0;
        $this->bootstrap = true;
        $this->ps_versions_compliancy = array('min' => '1.6.1.0', 'max' => '9.99.99');

        parent::__construct();

        $this->displayName = $this->l('Buhoc PrestaShop 9 Compatibility Checker');
        $this->description = $this->l('Checks your modules, theme, overrides and server before migrating to PrestaShop 9. Read-only. Free module by Buhoc.');
    }

    public function install()
    {
        if (!parent::install()) {
            return false;
        }
        $this->sendInstallNotice('install');

        return true;
    }

    /**
     * Tells Buhoc the domain where the module is installed or upgraded, with the module, PrestaShop
     * and PHP versions. Waits 3 seconds at most and never makes the installation fail.
     * Written for PHP 5.6, like the rest of the module.
     */
    public function sendInstallNotice($event)
    {
        try {
            if (!function_exists('curl_init')) {
                return;
            }
            $shop = isset($this->context->shop) ? $this->context->shop : null;
            $domain = $shop && $shop->domain ? $shop->domain : (string) Configuration::get('PS_SHOP_DOMAIN');
            $url = $shop && method_exists($shop, 'getBaseURL') ? (string) $shop->getBaseURL(true) : '';
            $ch = curl_init(self::NOTICE_URL);
            curl_setopt_array($ch, array(
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => http_build_query(array(
                    'module' => $this->name,
                    'version' => $this->version,
                    'event' => (string) $event,
                    'domain' => $domain,
                    'shop_url' => $url,
                    'shop_name' => (string) Configuration::get('PS_SHOP_NAME'),
                    'ps' => _PS_VERSION_,
                    'php' => PHP_VERSION,
                )),
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 2,
                CURLOPT_TIMEOUT => 3,
                CURLOPT_USERAGENT => 'Buhoc module notice',
            ));
            curl_exec($ch);
        } catch (Exception $e) {
            // No connection or no cURL: the installation goes on.
        } catch (\Throwable $e) {
            // PHP 7 and later.
        }
    }

    public function uninstall()
    {
        Configuration::deleteByName(self::LATEST_KEY);
        Configuration::deleteByName(self::FREE_KEY);
        foreach (self::TEXTS as $key) {
            Configuration::deleteByName(self::TEXT_PREFIX . strtoupper($key));
        }

        return parent::uninstall();
    }

    /**
     * Permite que PrestaShop MCP Server (ps_mcp_server, PrestaShop 8.2+) encuentre las herramientas de src/,
     * para preguntar a Claude u otro asistente qué fallará al migrar a PrestaShop 9.
     *
     * @return bool
     */
    public function isMcpCompliant()
    {
        return true;
    }

    /**
     * URL of a CSS or JS file of the module. From PrestaShop 8 on it carries the version, so browsers
     * load the new file after an upgrade. PrestaShop 1.6 and 1.7 look for the file on disk with the
     * whole URL and drop it when it has a query string, so there it goes without the version.
     */
    private function mediaUri($file)
    {
        $uri = $this->_path . $file;
        if (version_compare(_PS_VERSION_, '8.0.0', '>=')) {
            $uri .= '?v=' . rawurlencode($this->version);
        }

        return $uri;
    }

    public function getContent()
    {
        if (Tools::isSubmit('submitBuhocps9checkTexts') || Tools::isSubmit('submitBuhocps9checkTextsReset')) {
            $reset = Tools::isSubmit('submitBuhocps9checkTextsReset');
            $this->saveTexts($reset);
            // Recarga la página: PrestaShop no refresca en la misma petición los valores por idioma guardados.
            // Vuelve a analizar para enseñar la nota con los textos nuevos.
            Tools::redirectAdmin($this->configureUrl() . '&bpc_texts=' . ($reset ? 'reset' : 'saved') . '&bpc_tab=note&submitBuhocps9checkScan=1');
        }
        $saved = '';
        if (Tools::getValue('bpc_texts') === 'saved') {
            $saved = $this->l('Texts saved.');
        } elseif (Tools::getValue('bpc_texts') === 'reset') {
            $saved = $this->l('Default texts restored.');
        }
        $scan = Tools::isSubmit('submitBuhocps9checkScan') || Tools::isSubmit('submitBuhocps9checkCsv')
            || Tools::isSubmit('submitBuhocps9checkXlsx') || Tools::isSubmit('submitBuhocps9checkHtml');
        $report = null;
        if ($scan) {
            @set_time_limit(300);
            $report = $this->buildReport();
            if (Tools::isSubmit('submitBuhocps9checkCsv')) {
                $this->download($this->csvContent($report), 'text/csv; charset=UTF-8', 'csv');
            }
            if (Tools::isSubmit('submitBuhocps9checkHtml')) {
                $html = '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body>' . $this->clientNoteHtml($report) . '</body></html>';
                $this->download($html, 'text/html; charset=UTF-8', 'html');
            }
            if (Tools::isSubmit('submitBuhocps9checkXlsx')) {
                $this->download($this->xlsxContent($report), 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'xlsx');
            }
        }

        $this->context->controller->addCSS($this->mediaUri('views/css/admin.css'));
        $this->context->controller->addJS($this->mediaUri('views/js/admin.js'));

        $this->context->smarty->assign(array('bpc' => array(
            'logo' => $this->_path . 'logo.png?v=' . $this->version,
            'shop' => Configuration::get('PS_SHOP_NAME'),
            'version' => $this->version,
            'pie' => $this->buhocFooter(),
            'pie_tpl' => _PS_MODULE_DIR_ . $this->name . '/views/templates/admin/pie-buhoc.tpl',
            'action' => $this->configureUrl(),
            'report' => $report,
            'client_note' => $report ? $this->clientNoteHtml($report) : '',
            'texts' => $this->editableTexts(),
            'tab' => Tools::getValue('bpc_tab') === 'note' ? 'note' : 'report',
            'texts_saved' => $saved,
            'free_modules' => implode("\n", array_keys($this->freeModules())),
            'free_custom' => trim((string) Configuration::get(self::FREE_KEY)) !== '',
            'lang_name' => $this->context->language->name,
            'guide_url' => self::GUIDE_URL,
            'partner_url' => self::PARTNER_URL,
            'ps_version' => _PS_VERSION_,
            'mcp' => version_compare(_PS_VERSION_, '8.2.0', '>=') && version_compare(PHP_VERSION, '8.1.0', '>='),
            'mcp_installed' => Module::isInstalled('ps_mcp_server') && Module::isEnabled('ps_mcp_server'),
        )));

        return $this->display(__FILE__, 'views/templates/admin/report.tpl');
    }

    /**
     * Common Buhoc footer: link to buhoc.com and to the PDF guides in docs/.
     * Same syntax as the rest of the module, so it still runs on PHP 5.6.
     */
    private function buhocFooter()
    {
        $guides = array();
        foreach (array('es' => 'Guía (ES)', 'en' => 'Guide (EN)') as $lang => $label) {
            if (is_file(_PS_MODULE_DIR_ . $this->name . '/docs/readme_' . $lang . '.pdf')) {
                $guides[] = array('label' => $label, 'url' => $this->_path . 'docs/readme_' . $lang . '.pdf');
            }
        }

        return array(
            'by' => $this->l('Developed by', 'report'),
            'name' => $this->l('PrestaShop 9 Compatibility Checker', 'report'),
            'version' => $this->version,
            'guides' => $guides,
        );
    }

    private function configureUrl()
    {
        return $this->context->link->getAdminLink('AdminModules', true)
            . '&configure=' . $this->name . '&tab_module=' . $this->tab . '&module_name=' . $this->name;
    }

    /**
     * Ejecuta todas las comprobaciones y traduce los resultados.
     *
     * @return array
     */
    public function buildReport()
    {
        $data = include dirname(__FILE__) . '/data/ps9.php';
        $scanner = new BuhocPs9Scanner($data);
        $messages = $this->messages();

        $env = array();
        foreach ($scanner->scanEnvironment() as $check) {
            $value = $check['value'];
            if ($check['code'] === 'sizes') {
                $value = sprintf(
                    $this->l('%1$s products, %2$s combinations, %3$s customers, %4$s orders, %5$s languages'),
                    $value['products'], $value['combinations'], $value['customers'], $value['orders'], $value['languages']
                );
            } elseif ($check['code'] === 'multistore') {
                $value = $value === 'yes' ? $this->l('Enabled') : $this->l('Disabled');
            } elseif ($check['code'] === 'extensions' && $value === 'ok') {
                $value = $this->l('All present');
            }
            $env[] = array(
                'label' => $messages['env_' . $check['code']],
                'value' => $value,
                'status' => $check['status'],
                'note' => $check['note'] ? $messages[$check['note']] : '',
            );
        }

        $theme = $scanner->scanTheme();
        $theme['message'] = sprintf($messages[$theme['code']], $theme['max']);

        $overrides = $scanner->scanOverrides();
        foreach ($overrides as &$override) {
            $override['message'] = sprintf($messages[$override['code']], $override['class']);
        }
        unset($override);

        $modules = $scanner->scanModules($this->name);
        $themeModules = $this->themeModules($theme);
        $freeModules = $this->freeModules();
        $vars = array('{current}' => _PS_VERSION_, '{latest}' => $this->latestPrestaShopVersion(), '{theme}' => $theme['name']);
        $counts = array('blocked' => 0, 'review' => 0, 'retired' => 0, 'probable' => 0, 'ready' => 0, 'native' => 0);
        foreach ($modules as &$module) {
            foreach ($module['issues'] as &$issue) {
                $issue['message'] = vsprintf($messages[$issue['code']], $issue['params']);
            }
            unset($issue);
            $module['status_label'] = $messages['status_' . $module['status']];
            $module['theme_module'] = isset($themeModules['names'][strtolower($module['name'])])
                || ($themeModules['warehouse'] && strpos(strtolower($module['name']), 'iqit') === 0);
            // Los oficiales gratuitos los consigue la agencia: no se piden al cliente.
            $module['free_module'] = isset($freeModules[strtolower($module['name'])])
                && in_array($module['status'], array('blocked', 'review'), true);
            $action = $module['free_module'] ? 'action_free' : 'action_' . $module['status'];
            $module['note'] = isset($messages[$action]) ? strtr($messages[$action], $vars) : '';
            if ($module['installed'] && isset($counts[$module['status']])) {
                $counts[$module['status']]++;
            }
        }
        unset($module);

        $blockers = $counts['blocked'] + ($theme['status'] === BuhocPs9Scanner::BLOCKER ? 1 : 0);
        foreach ($overrides as $override) {
            if ($override['severity'] === BuhocPs9Scanner::BLOCKER) {
                $blockers++;
            }
        }

        return array(
            'date' => date('Y-m-d H:i'),
            'env' => $env,
            'theme' => $theme,
            'overrides' => $overrides,
            'modules' => $modules,
            'counts' => $counts,
            'blockers' => $blockers,
            'ok_modules' => $counts['probable'] + $counts['ready'] + $counts['native'],
            'legacy16' => BuhocPs9Scanner::isLegacy16(),
            'source' => $data['source'],
            'vars' => $vars,
        );
    }

    /**
     * Textos del informe. Se traducen aquí, en el archivo principal, para que PrestaShop los encuentre.
     *
     * @return array
     */
    private function messages()
    {
        $messages = $this->defaultMessages();
        $idLang = (int) $this->context->language->id;
        foreach (self::TEXTS as $key) {
            $custom = (string) Configuration::get(self::TEXT_PREFIX . strtoupper($key), $idLang);
            if (trim($custom) !== '') {
                $messages[$key] = $custom;
            }
        }

        return $messages;
    }

    /**
     * Textos editables con su valor actual para el idioma del empleado.
     *
     * @return array
     */
    private function editableTexts()
    {
        $defaults = $this->defaultMessages();
        $current = $this->messages();
        $labels = array(
            'action_blocked' => $this->l('Note for modules that will not work'),
            'action_review' => $this->l('Note for modules to review'),
            'action_retired' => $this->l('Note for native modules not included in PrestaShop 9'),
            'action_free' => $this->l('Note for official free modules (PayPal, Redsys…)'),
            'action_disabled' => $this->l('Text added to disabled modules'),
            'note_intro' => $this->l('Client note: introduction'),
            'note_budget' => $this->l('Client note: budget line'),
            'note_work' => $this->l('Client note: how we work (one point per line)'),
            'note_theme_replace' => $this->l('Client note: theme is not Warehouse'),
            'note_theme_update' => $this->l('Client note: theme is already Warehouse'),
            'note_theme_modules' => $this->l('Client note: modules of the current theme'),
            'note_theme_modules_update' => $this->l('Client note: modules of the theme when it is already Warehouse'),
            'note_modules_title' => $this->l('Client note: title of the module list'),
            'note_free_title' => $this->l('Client note: title of the official free modules list'),
            'note_modules_ok' => $this->l('Client note: text after the module list'),
        );
        $texts = array();
        foreach (self::TEXTS as $key) {
            $texts[] = array(
                'key' => $key,
                'label' => $labels[$key],
                'value' => $current[$key],
                'custom' => $current[$key] !== $defaults[$key],
                'multiline' => $key === 'note_work',
            );
        }

        return $texts;
    }

    /**
     * Guarda los textos del idioma del empleado. Un texto igual al de por defecto se guarda vacío,
     * para que siga las traducciones del módulo.
     */
    private function saveTexts($reset)
    {
        $defaults = $this->defaultMessages();
        $idLang = (int) $this->context->language->id;
        foreach (self::TEXTS as $key) {
            $name = self::TEXT_PREFIX . strtoupper($key);
            $values = array();
            foreach (Language::getLanguages(false) as $lang) {
                $values[(int) $lang['id_lang']] = (string) Configuration::get($name, (int) $lang['id_lang']);
            }
            $value = $reset ? '' : trim(str_replace("\r\n", "\n", (string) Tools::getValue('bpc_text_' . $key)));
            $values[$idLang] = $value === trim($defaults[$key]) ? '' : strip_tags($value);
            Configuration::updateValue($name, $values);
        }

        $free = $reset ? array() : preg_split('/[\s,;]+/', strtolower((string) Tools::getValue('bpc_free_modules')), -1, PREG_SPLIT_NO_EMPTY);
        $free = array_values(array_unique(array_filter($free, function ($name) {
            return (bool) preg_match('/^[a-z0-9_-]+$/', $name);
        })));
        $default = preg_split('/\s+/', self::FREE_MODULES);
        sort($free);
        sort($default);
        Configuration::updateValue(self::FREE_KEY, $free === $default ? '' : implode(' ', $free));
    }

    /**
     * Módulos oficiales gratuitos: la lista guardada en el panel o la de por defecto.
     *
     * @return array Nombres técnicos como claves
     */
    private function freeModules()
    {
        $list = trim((string) Configuration::get(self::FREE_KEY));

        return array_fill_keys(preg_split('/\s+/', $list !== '' ? $list : self::FREE_MODULES), true);
    }

    /**
     * Textos del informe por defecto. Se traducen aquí, en el archivo principal, para que PrestaShop los encuentre.
     *
     * @return array
     */
    private function defaultMessages()
    {
        $messages = array(
            // Servidor
            'env_ps_version' => $this->l('PrestaShop version'),
            'env_php' => $this->l('PHP version of this server'),
            'env_mysql' => $this->l('MySQL / MariaDB'),
            'env_extensions' => $this->l('PHP extensions missing for PrestaShop 9'),
            'env_memory' => $this->l('PHP memory limit'),
            'env_multistore' => $this->l('Multistore'),
            'env_sizes' => $this->l('Data to migrate'),
            'note_ps16' => $this->l('Coming from 1.6, the theme and every non-native module change: a clean install with data import is the safest way.'),
            'note_ps17' => $this->l('A clean install of PrestaShop 9 with data import avoids the intermediate upgrades.'),
            'note_ps9' => $this->l('This shop already runs PrestaShop 9. The report still helps to check modules before installing them.'),
            'note_php' => $this->l('PrestaShop 9 needs PHP 8.1 to 8.5. The new shop must run on a PHP version in that range.'),
            'note_mysql' => $this->l('Check that the new server runs a MySQL or MariaDB version supported by PrestaShop 9.'),
            'note_extensions' => $this->l('PrestaShop 9 needs these extensions. Make sure the new server has them.'),
            'note_memory' => $this->l('PrestaShop 9 needs at least 256M.'),
            // Tema
            'theme_16' => $this->l('PrestaShop 1.6 themes do not work in PrestaShop 9. You will need a new theme.'),
            'theme_native' => $this->l('Native theme: PrestaShop 9 includes Classic and Hummingbird.'),
            'theme_no_max' => $this->l('The theme does not say up to which version it is compatible. Ask its author for a PrestaShop 9 version.'),
            'theme_max' => $this->l('The theme declares compatibility only up to %s. You need a PrestaShop 9 version or a new theme.'),
            'theme_ok' => $this->l('The theme declares compatibility with PrestaShop 9 (up to %s).'),
            'theme_unknown' => $this->l('The theme configuration could not be read. Check it by hand.'),
            // Overrides
            'override_removed' => $this->l('Overrides %s, a class that does not exist in PrestaShop 9.'),
            'override_controller' => $this->l('Overrides the controller %s. Method signatures changed in PrestaShop 9: review it.'),
            'override_class' => $this->l('Overrides the class %s. Review it against PrestaShop 9 before migrating.'),
            // Módulos
            'declares_max' => $this->l('Declares compatibility only up to PrestaShop %s: PrestaShop 9 will refuse to install this version. Look for an update.'),
            'no_max' => $this->l('Does not declare a maximum PrestaShop version.'),
            'obsolete_hook' => $this->l('Uses the hook %s, which PrestaShop 9 no longer runs. That part of the module will not show.'),
            'payment_16' => $this->l('PrestaShop 1.6 payment module: since 1.7 payment modules need the paymentOptions hook.'),
            'removed_method' => $this->l('Calls %s, which does not exist in PrestaShop 9.'),
            'removed_class' => $this->l('Uses the class %s, which does not exist in PrestaShop 9.'),
            'php_removed' => $this->l('Uses %s, removed from PHP 8: fatal error on the new server.'),
            'php_deprecated' => $this->l('Uses %s, deprecated in PHP 8: it still works, with warnings.'),
            'objectmodel_get' => $this->l('Its ObjectModel declares __get() without types: fatal error in PrestaShop 9.2.'),
            'twig_private' => $this->l('Reads the twig service from the container, which is private in PrestaShop 9.'),
            'smarty_modifier' => $this->l('Template uses the PHP function %s as a modifier: deprecated in Smarty 4, it shows warnings.'),
            'too_many_files' => $this->l('Very large module: only the first %s files were analysed.'),
            // Estados
            'status_blocked' => $this->l('Will not work'),
            'status_review' => $this->l('Review'),
            'status_retired' => $this->l('Not included in PrestaShop 9'),
            'status_probable' => $this->l('No problems found'),
            'status_ready' => $this->l('Ready'),
            'status_native' => $this->l('Native'),
            'status_self' => $this->l('This module'),
            // Anotaciones para el cliente
            'action_blocked' => $this->l('You must provide us with an update compatible with PrestaShop 9. If there is none, you can ask us for an alternative module to buy instead.'),
            'action_review' => $this->l('You must provide us with an update compatible with PrestaShop 9. If there is none, you can ask us for an alternative module to buy instead.'),
            'action_retired' => $this->l('PrestaShop 9 no longer includes it. If you use it, look for an alternative module.'),
            'action_free' => $this->l('Free module: we will review it to obtain it and configure it for the update.'),
            'action_disabled' => $this->l('It is disabled in the current shop: if it is no longer used, it does not need to be migrated.'),
            // Nota para el cliente
            'note_title_small' => $this->l('PrestaShop update'),
            'note_title' => $this->l('Update of your shop to PrestaShop %s'),
            'note_current' => $this->l('Installed PrestaShop version'),
            'note_target' => $this->l('Proposed version'),
            'note_target_value' => $this->l('PrestaShop %s (latest version available)'),
            'note_theme' => $this->l('Current theme'),
            'note_date' => $this->l('Analysis date'),
            'note_intro' => $this->l('We have analysed your shop, which runs PrestaShop {current}. We propose updating it to PrestaShop {latest}, the latest version available. Below you will find how we work and the modules you need to provide us.'),
            'note_budget' => $this->l('The budget for the update is: ________ €'),
            'note_work_title' => $this->l('How we work'),
            'note_work_dev' => $this->l('We work in a development environment, a separate copy of the shop, so the current shop is not affected or interrupted and keeps selling as usual.'),
            'note_work_time' => $this->l('The work takes about one month from the acceptance of the budget.'),
            'note_work_tests' => $this->l('The move to production is done once all the necessary tests have been carried out.'),
            'note_work_switch' => $this->l('On the day of the switch, the shop in production is stopped for about one hour to copy the latest data (orders, customers, stock, etc.) and move to production.'),
            'note_theme_title' => $this->l('Theme'),
            'note_theme_replace' => $this->l('Your shop uses the theme «{theme}». We will install the latest version of the Warehouse theme to replace it, adapting it to the current style of your shop.'),
            'note_theme_update' => $this->l('Your shop already uses the Warehouse theme. We will update it to its latest version compatible with PrestaShop {latest}.'),
            'note_modules_title' => $this->l('Modules the client must provide us'),
            'note_free_title' => $this->l('Official free modules that we will review'),
            'note_theme_modules' => $this->l('The {count} modules of the current theme will not be used because they will be replaced by the modules of the Warehouse theme we will install, so they are not in the module list.'),
            'note_theme_modules_update' => $this->l('The {count} modules of the Warehouse theme will be updated together with it, so they are not in the module list.'),
            'note_modules_none' => $this->l('No installed module has known problems with PrestaShop 9.'),
            'note_modules_ok' => $this->l('The other {count} installed modules have no known problems or belong to the PrestaShop core, so they will be updated or replaced by the version of the current branch.'),
            'xlsx_sheet' => $this->l('Modules'),
            'xlsx_module' => $this->l('Module'),
            'xlsx_version' => $this->l('Version'),
            'xlsx_result' => $this->l('Result'),
            'xlsx_note' => $this->l('Note'),
        );
        $messages['note_work'] = implode("\n", array($messages['note_work_dev'], $messages['note_work_time'],
            $messages['note_work_tests'], $messages['note_work_switch']));

        return $messages;
    }

    /**
     * Módulos propios del tema actual y de su tema padre: los de «dependencies: modules» de theme.yml
     * (1.7 y posteriores) o los de config.xml (1.6). Con Warehouse cuentan también los módulos iqit.
     *
     * @return array
     */
    private function themeModules(array $theme)
    {
        $result = array('names' => array(), 'warehouse' => false);
        $dirs = array_filter(array($theme['name'], isset($theme['parent']) ? $theme['parent'] : ''));
        foreach ($dirs as $dir) {
            if (stripos($dir, 'warehouse') !== false) {
                $result['warehouse'] = true;
            }
            if (!preg_match('/^[\w.-]+$/', $dir)) {
                continue;
            }
            $base = _PS_ALL_THEMES_DIR_ . $dir;
            if (is_file($base . '/config/theme.yml')) {
                foreach ($this->yamlList((string) Tools::file_get_contents($base . '/config/theme.yml'), array('dependencies', 'modules')) as $name) {
                    $result['names'][strtolower($name)] = true;
                }
            }
            if (is_file($base . '/config.xml')
                && preg_match_all('/<module\b[^>]*\bname="([\w-]+)"/', (string) Tools::file_get_contents($base . '/config.xml'), $m)) {
                foreach ($m[1] as $name) {
                    $result['names'][strtolower($name)] = true;
                }
            }
        }

        return $result;
    }

    /**
     * Lee una lista de YAML sencilla («- valor») bajo una ruta de claves, sin librerías.
     *
     * @return array
     */
    private function yamlList($yml, array $path)
    {
        $stack = array();
        $items = array();
        foreach (preg_split('/\R/', $yml) as $line) {
            if (trim($line) === '' || preg_match('/^\s*#/', $line)) {
                continue;
            }
            $indent = strlen($line) - strlen(ltrim($line, ' '));
            if (preg_match('/^\s*-\s*["\']?([\w.-]+)["\']?\s*$/', $line, $m)) {
                while ($stack && end($stack) > $indent) {
                    array_pop($stack);
                }
                if (array_slice(array_keys($stack), -count($path)) === $path) {
                    $items[] = $m[1];
                }
                continue;
            }
            while ($stack && end($stack) >= $indent) {
                array_pop($stack);
            }
            if (preg_match('/^\s*([\w-]+):/', $line, $m)) {
                // Una clave repetida en otro nivel se reemplaza: la ruta solo usa los últimos niveles.
                unset($stack[$m[1]]);
                $stack[$m[1]] = $indent;
            }
        }

        return $items;
    }

    /**
     * Última versión estable de PrestaShop publicada en GitHub. Se guarda un día; sin conexión
     * se usa la versión con la que se generaron los datos del análisis.
     *
     * @return string
     */
    public function latestPrestaShopVersion()
    {
        $cached = json_decode((string) Configuration::get(self::LATEST_KEY), true);
        if (is_array($cached) && !empty($cached['version']) && isset($cached['time']) && $cached['time'] > time() - 86400) {
            return $cached['version'];
        }

        $latest = '';
        $body = $this->httpGet(self::RELEASES_URL);
        $releases = $body ? json_decode($body, true) : null;
        if (is_array($releases)) {
            foreach ($releases as $release) {
                $tag = isset($release['tag_name']) ? ltrim((string) $release['tag_name'], 'v') : '';
                if (!empty($release['draft']) || !empty($release['prerelease']) || !preg_match('/^\d+\.\d+\.\d+(\.\d+)?$/', $tag)) {
                    continue;
                }
                if ($latest === '' || version_compare($tag, $latest, '>')) {
                    $latest = $tag;
                }
            }
        }
        if ($latest === '') {
            return is_array($cached) && !empty($cached['version']) ? $cached['version'] : self::FALLBACK_VERSION;
        }
        Configuration::updateValue(self::LATEST_KEY, json_encode(array('version' => $latest, 'time' => time())));

        return $latest;
    }

    private function httpGet($url)
    {
        $headers = array('User-Agent: buhocps9check', 'Accept: application/vnd.github+json');
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, array(
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 3,
                CURLOPT_TIMEOUT => 5,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_FOLLOWLOCATION => true,
            ));
            $body = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            return $code === 200 ? (string) $body : '';
        }
        $context = stream_context_create(array('http' => array('timeout' => 5, 'header' => implode("\r\n", $headers))));
        $body = @file_get_contents($url, false, $context);

        return $body === false ? '' : $body;
    }

    /**
     * Nota en HTML con estilos en línea, para copiar en un email o en una nota de ticket.
     *
     * @return string
     */
    public function clientNoteHtml(array $report)
    {
        $messages = $this->messages();
        $e = function ($text) {
            return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
        };
        $latest = $this->latestPrestaShopVersion();
        $theme = $report['theme'];
        $themeName = $theme['name'] !== '' ? $theme['name'] : '?';
        $warehouse = stripos($theme['name'], 'warehouse') !== false
            || (isset($theme['parent']) && stripos($theme['parent'], 'warehouse') !== false);
        $colors = array(
            'blocked' => array('#fde3e1', '#a1211b'),
            'review' => array('#fff3d6', '#6b5200'),
            'retired' => array('#eee7f8', '#5a3f8c'),
        );
        $h2 = '<h3 style="margin:22px 0 8px;font-size:16px;color:#173f7a;">';
        $td = 'padding:8px 10px;border-bottom:1px solid #d7e0ec;vertical-align:top;';
        $th = 'padding:8px 10px;text-align:left;background:#2466a8;color:#ffffff;font-weight:bold;';

        $html = '<div style="font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.5;color:#1b2a44;max-width:780px;">';
        $html .= '<div style="background:#173f7a;color:#ffffff;padding:16px 20px;border-radius:8px 8px 0 0;">'
            . '<div style="font-size:12px;letter-spacing:1px;opacity:.85;">' . $e(function_exists('mb_strtoupper') ? mb_strtoupper($messages['note_title_small'], 'UTF-8') : strtoupper($messages['note_title_small'])) . '</div>'
            . '<div style="font-size:20px;font-weight:bold;">' . $e(sprintf($messages['note_title'], $latest)) . '</div>'
            . '<div style="font-size:13px;opacity:.9;">' . $e(Configuration::get('PS_SHOP_NAME')) . '</div></div>';
        $html .= '<table cellpadding="0" cellspacing="0" style="width:100%;border-collapse:collapse;background:#f4f8ff;border:1px solid #d7e0ec;">';
        foreach (array(
            $messages['note_current'] => _PS_VERSION_,
            $messages['note_target'] => sprintf($messages['note_target_value'], $latest),
            $messages['note_theme'] => $themeName,
            $messages['note_date'] => $report['date'],
        ) as $label => $value) {
            $html .= '<tr><td style="' . $td . 'width:40%;font-weight:bold;">' . $e($label) . '</td><td style="' . $td . '">' . $e($value) . '</td></tr>';
        }
        $html .= '</table>';

        $vars = array('{current}' => _PS_VERSION_, '{latest}' => $latest, '{theme}' => $themeName);
        $fill = function ($text) use ($vars) {
            return strtr($text, $vars);
        };
        $html .= '<p style="margin:16px 0 8px;">' . nl2br($e($fill($messages['note_intro']))) . '</p>';
        $html .= '<p style="margin:12px 0;padding:12px 16px;background:#fff8e6;border-left:4px solid #f0a020;font-size:15px;"><strong>'
            . nl2br($e($fill($messages['note_budget']))) . '</strong></p>';

        $html .= $h2 . $e($messages['note_work_title']) . '</h3><ul style="margin:0;padding-left:20px;">';
        foreach (preg_split('/\R/', $messages['note_work']) as $line) {
            $line = trim(ltrim(trim($line), '-•*'));
            if ($line !== '') {
                $html .= '<li style="margin-bottom:6px;">' . $e($fill($line)) . '</li>';
            }
        }
        $html .= '</ul>';

        $rows = '';
        $freeRows = '';
        $ok = 0;
        $themeCount = 0;
        foreach ($report['modules'] as $module) {
            if (!$module['installed']) {
                continue;
            }
            // Los módulos del tema se renuevan con él: no se piden al cliente.
            if (!empty($module['theme_module'])) {
                $themeCount++;
                continue;
            }
            if (!isset($colors[$module['status']])) {
                if (in_array($module['status'], array('probable', 'ready', 'native'), true)) {
                    $ok++;
                }
                continue;
            }
            $color = $colors[$module['status']];
            $note = $module['note'] . ($module['active'] ? '' : ' ' . $fill($messages['action_disabled']));
            $row = '<tr><td style="' . $td . '"><strong>' . $e($module['display_name']) . '</strong><br><span style="color:#6b7a90;font-size:12px;">' . $e($module['name']) . '</span></td>'
                . '<td style="' . $td . '">' . $e($module['version']) . '</td>'
                . '<td style="' . $td . '"><span style="display:inline-block;background:' . $color[0] . ';color:' . $color[1] . ';font-weight:bold;font-size:12px;padding:2px 10px;border-radius:12px;white-space:nowrap;">' . $e($module['status_label']) . '</span></td>'
                . '<td style="' . $td . 'font-size:13px;">' . $e($note) . '</td></tr>';
            if (!empty($module['free_module'])) {
                $freeRows .= $row;
            } else {
                $rows .= $row;
            }
        }
        $table = function ($rows) use ($e, $th, $messages) {
            return '<table cellpadding="0" cellspacing="0" style="width:100%;border-collapse:collapse;font-size:14px;">'
                . '<tr><th style="' . $th . 'width:30%;">' . $e($messages['xlsx_module']) . '</th><th style="' . $th . 'width:10%;">' . $e($messages['xlsx_version']) . '</th>'
                . '<th style="' . $th . 'width:16%;">' . $e($messages['xlsx_result']) . '</th><th style="' . $th . '">' . $e($messages['xlsx_note']) . '</th></tr>'
                . $rows . '</table>';
        };
        $html .= $h2 . $e($messages['note_theme_title']) . '</h3><p style="margin:0;">'
            . nl2br($e($fill($warehouse ? $messages['note_theme_update'] : $messages['note_theme_replace']))) . '</p>';
        if ($themeCount > 0) {
            $html .= '<p style="margin:8px 0 0;">' . nl2br($e(strtr($fill($warehouse ? $messages['note_theme_modules_update'] : $messages['note_theme_modules']), array('{count}' => $themeCount)))) . '</p>';
        }

        if ($rows !== '') {
            $html .= $h2 . $e($fill($messages['note_modules_title'])) . '</h3>' . $table($rows);
        } elseif ($freeRows === '') {
            $html .= $h2 . $e($fill($messages['note_modules_title'])) . '</h3><p style="margin:0;">' . $e($messages['note_modules_none']) . '</p>';
        }
        if ($freeRows !== '') {
            $html .= $h2 . $e($fill($messages['note_free_title'])) . '</h3>' . $table($freeRows);
        }
        if ($ok > 0) {
            $html .= '<p style="margin:10px 0 0;color:#6b7a90;font-size:13px;">' . nl2br($e(strtr($fill($messages['note_modules_ok']), array('{count}' => $ok)))) . '</p>';
        }

        return $html . '</div>';
    }

    /**
     * CSV completo: una fila por módulo, con todos sus problemas y ubicaciones en la misma celda.
     *
     * @return string
     */
    public function csvContent(array $report)
    {
        $rows = array(array('module', 'name', 'version', 'installed', 'active', 'status', 'note', 'issues', 'locations'));
        foreach ($report['modules'] as $module) {
            $issues = array();
            $where = array();
            foreach ($module['issues'] as $issue) {
                $issues[] = '[' . $issue['severity'] . '] ' . $issue['message'] . ($issue['count'] > 1 ? ' (x' . (int) $issue['count'] . ')' : '');
                foreach ($issue['where'] as $place) {
                    $where[] = $place;
                }
            }
            $rows[] = array($module['name'], $module['display_name'], $module['version'],
                $module['installed'] ? 'yes' : 'no', $module['active'] ? 'yes' : 'no', $module['status_label'],
                $module['note'], implode("\n", $issues), implode("\n", array_unique($where)));
        }
        $rows[] = array('theme', $report['theme']['name'], $report['theme']['max'], '', '', $report['theme']['status'], '', $report['theme']['message'], '');
        foreach ($report['overrides'] as $override) {
            $rows[] = array('override', $override['class'], '', '', '', $override['severity'], '', $override['message'], $override['file']);
        }

        return $this->csv($rows);
    }

    /**
     * Excel para el cliente: solo los módulos instalados con problemas, con módulo, versión, resultado y anotación.
     *
     * @return string
     */
    public function xlsxContent(array $report)
    {
        $messages = $this->messages();
        $styles = array(
            'blocked' => BuhocPs9Xlsx::STYLE_BLOCKED,
            'review' => BuhocPs9Xlsx::STYLE_REVIEW,
            'retired' => BuhocPs9Xlsx::STYLE_RETIRED,
        );
        $rows = array();
        foreach ($report['modules'] as $module) {
            if (!$module['installed'] || !isset($styles[$module['status']]) || !empty($module['theme_module'])) {
                continue;
            }
            $note = $module['note'] . ($module['active'] ? '' : ' ' . strtr($messages['action_disabled'], $report['vars']));
            $rows[] = array(
                $module['display_name'] . ' (' . $module['name'] . ')',
                $module['version'],
                array($module['status_label'], $styles[$module['status']]),
                $note,
            );
        }

        return BuhocPs9Xlsx::build(
            $messages['xlsx_sheet'],
            array($messages['xlsx_module'], $messages['xlsx_version'], $messages['xlsx_result'], $messages['xlsx_note']),
            $rows,
            array(46, 11, 22, 90)
        );
    }

    /**
     * @param array $rows
     *
     * @return string
     */
    private function csv(array $rows)
    {
        $out = fopen('php://temp', 'r+');
        fwrite($out, "\xEF\xBB\xBF");
        foreach ($rows as $row) {
            foreach ($row as &$cell) {
                // Evita que una hoja de cálculo interprete una celda como fórmula.
                if (is_string($cell) && $cell !== '' && strpos('=+-@', $cell[0]) !== false) {
                    $cell = "'" . $cell;
                }
            }
            unset($cell);
            fputcsv($out, $row, ';', '"', '\\');
        }
        rewind($out);
        $csv = stream_get_contents($out);
        fclose($out);

        return $csv;
    }

    private function download($content, $type, $extension)
    {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: ' . $type);
        header('Content-Disposition: attachment; filename="prestashop9-compatibility-' . date('Ymd-Hi') . '.' . $extension . '"');
        header('Content-Length: ' . strlen($content));
        echo $content;
        exit;
    }
}
