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
    const GUIDE_URL = 'https://www.buhoc.com/migrar-prestashop-9/';
    const PARTNER_URL = 'https://www.factoriadigital.com/gestion/aff.php?aff=300';

    public function __construct()
    {
        $this->name = 'buhocps9check';
        $this->tab = 'administration';
        $this->version = '1.2.0';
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
        return parent::install();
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

    public function getContent()
    {
        $scan = Tools::isSubmit('submitBuhocps9checkScan') || Tools::isSubmit('submitBuhocps9checkCsv')
            || Tools::isSubmit('submitBuhocps9checkXlsx');
        $report = null;
        if ($scan) {
            @set_time_limit(300);
            $report = $this->buildReport();
            if (Tools::isSubmit('submitBuhocps9checkCsv')) {
                $this->download($this->csvContent($report), 'text/csv; charset=UTF-8', 'csv');
            }
            if (Tools::isSubmit('submitBuhocps9checkXlsx')) {
                $this->download($this->xlsxContent($report), 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'xlsx');
            }
        }

        $this->context->controller->addCSS($this->_path . 'views/css/admin.css');
        $this->context->controller->addJS($this->_path . 'views/js/admin.js');

        $this->context->smarty->assign(array('bpc' => array(
            'logo' => $this->_path . 'logo.png?v=' . $this->version,
            'shop' => Configuration::get('PS_SHOP_NAME'),
            'version' => $this->version,
            'action' => $this->configureUrl(),
            'report' => $report,
            'guide_url' => self::GUIDE_URL,
            'partner_url' => self::PARTNER_URL,
            'ps_version' => _PS_VERSION_,
            'mcp' => version_compare(_PS_VERSION_, '8.2.0', '>=') && version_compare(PHP_VERSION, '8.1.0', '>='),
            'mcp_installed' => Module::isInstalled('ps_mcp_server') && Module::isEnabled('ps_mcp_server'),
        )));

        return $this->display(__FILE__, 'views/templates/admin/report.tpl');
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
        $counts = array('blocked' => 0, 'review' => 0, 'retired' => 0, 'probable' => 0, 'ready' => 0, 'native' => 0);
        foreach ($modules as &$module) {
            foreach ($module['issues'] as &$issue) {
                $issue['message'] = vsprintf($messages[$issue['code']], $issue['params']);
            }
            unset($issue);
            $module['status_label'] = $messages['status_' . $module['status']];
            $module['note'] = isset($messages['action_' . $module['status']]) ? $messages['action_' . $module['status']] : '';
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
        );
    }

    /**
     * Textos del informe. Se traducen aquí, en el archivo principal, para que PrestaShop los encuentre.
     *
     * @return array
     */
    private function messages()
    {
        return array(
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
            'action_blocked' => $this->l('Check whether the developer has released an update compatible with PrestaShop 9. If there is none, the module will have to be adapted or replaced.'),
            'action_review' => $this->l('It may work with limitations. Check whether the developer has released an update compatible with PrestaShop 9.'),
            'action_retired' => $this->l('PrestaShop 9 no longer includes it. If you use it, look for an alternative module.'),
            'action_disabled' => $this->l('It is disabled in the current shop: if it is no longer used, it does not need to be migrated.'),
            'xlsx_sheet' => $this->l('Modules'),
            'xlsx_module' => $this->l('Module'),
            'xlsx_version' => $this->l('Version'),
            'xlsx_result' => $this->l('Result'),
            'xlsx_note' => $this->l('Note'),
        );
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
            if (!$module['installed'] || !isset($styles[$module['status']])) {
                continue;
            }
            $note = $module['note'] . ($module['active'] ? '' : ' ' . $messages['action_disabled']);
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
