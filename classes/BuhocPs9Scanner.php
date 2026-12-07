<?php
/**
 * Buhoc PrestaShop 9 Compatibility Checker
 *
 * Analiza la tienda actual (PrestaShop 1.6, 1.7, 8 o 9) y avisa de lo que fallará al
 * migrar a PrestaShop 9: módulos, tema, overrides y servidor. Solo lee: no cambia nada.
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

class BuhocPs9Scanner
{
    const TARGET = '9.0.0';
    const MAX_FILE_SIZE = 1572864;
    const MAX_FILES = 4000;
    const MAX_FINDINGS = 25;

    /** Severidades */
    const BLOCKER = 'blocker';
    const WARNING = 'warning';
    const INFO = 'info';

    /** Funciones eliminadas de PHP 7 y 8: provocan un error fatal en PHP 8.1. */
    private static $phpRemoved = array(
        'each', 'create_function', 'ereg', 'eregi', 'ereg_replace', 'eregi_replace', 'split', 'spliti',
        'sql_regcase', 'money_format', 'get_magic_quotes_gpc', 'get_magic_quotes_runtime',
        'set_magic_quotes_runtime', 'hebrevc', 'convert_cyr_string', 'restore_include_path', 'fgetss',
        'gzgetss', 'image2wbmp', 'read_exif_data', 'ldap_sort', 'is_real', 'mysql_connect', 'mysql_query',
        'mysql_fetch_array', 'mysql_fetch_assoc', 'mysql_fetch_row', 'mysql_real_escape_string',
        'mysql_escape_string', 'mysql_num_rows', 'mysql_select_db', 'mysql_close', 'mysql_error',
        'mysql_insert_id', 'mysql_result', 'mysql_free_result', 'mysql_affected_rows', 'mcrypt_encrypt',
        'mcrypt_decrypt', 'mcrypt_create_iv', 'mcrypt_get_iv_size', 'mcrypt_module_open',
    );

    /** Funciones obsoletas en PHP 8.x: siguen funcionando, con avisos. */
    private static $phpDeprecated = array('utf8_encode', 'utf8_decode', 'strftime', 'gmstrftime');

    /** Carpetas que no se analizan: librerías de terceros, pruebas y recursos. */
    private static $skipDirs = array('vendor', 'node_modules', 'tests', 'test', '.git', '_dev', 'translations', 'mails');

    private $data;

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    public static function isLegacy16()
    {
        return version_compare(_PS_VERSION_, '1.7.0.0', '<');
    }

    /* ------------------------------------------------------------------ */
    /* Servidor y tienda                                                   */
    /* ------------------------------------------------------------------ */

    public function scanEnvironment()
    {
        $checks = array();
        $legacy = self::isLegacy16();
        $checks[] = array('code' => 'ps_version', 'value' => _PS_VERSION_,
            'status' => version_compare(_PS_VERSION_, self::TARGET, '>=') ? 'ok' : 'info',
            'note' => $legacy ? 'note_ps16' : (version_compare(_PS_VERSION_, self::TARGET, '>=') ? 'note_ps9' : 'note_ps17'));

        $php = PHP_VERSION;
        $checks[] = array('code' => 'php', 'value' => $php,
            'status' => version_compare($php, '8.1.0', '>=') ? 'ok' : 'warning',
            'note' => version_compare($php, '8.1.0', '>=') ? '' : 'note_php');

        $db = '';
        try {
            $db = (string) Db::getInstance()->getValue('SELECT VERSION()');
        } catch (Exception $e) {
            $db = '?';
        }
        $checks[] = array('code' => 'mysql', 'value' => $db, 'status' => 'info', 'note' => 'note_mysql');

        $required = array('curl', 'dom', 'fileinfo', 'gd', 'intl', 'json', 'mbstring', 'openssl', 'pdo_mysql', 'simplexml', 'zip', 'zlib');
        $missing = array();
        foreach ($required as $ext) {
            if (!extension_loaded($ext)) {
                $missing[] = $ext;
            }
        }
        $checks[] = array('code' => 'extensions', 'value' => $missing ? implode(', ', $missing) : 'ok',
            'status' => $missing ? 'warning' : 'ok', 'note' => $missing ? 'note_extensions' : '');

        $memory = (string) ini_get('memory_limit');
        $bytes = $this->bytes($memory);
        $checks[] = array('code' => 'memory', 'value' => $memory,
            'status' => ($bytes < 0 || $bytes >= 268435456) ? 'ok' : 'warning',
            'note' => ($bytes < 0 || $bytes >= 268435456) ? '' : 'note_memory');

        $checks[] = array('code' => 'multistore', 'value' => Shop::isFeatureActive() ? 'yes' : 'no', 'status' => 'info', 'note' => '');

        $sizes = array();
        foreach (array('product' => 'products', 'product_attribute' => 'combinations', 'customer' => 'customers', 'orders' => 'orders', 'lang' => 'languages') as $table => $label) {
            try {
                $sizes[$label] = (int) Db::getInstance()->getValue('SELECT COUNT(*) FROM `' . _DB_PREFIX_ . bqSQL($table) . '`');
            } catch (Exception $e) {
                $sizes[$label] = 0;
            }
        }
        $checks[] = array('code' => 'sizes', 'value' => $sizes, 'status' => 'info', 'note' => '');

        return $checks;
    }

    /* ------------------------------------------------------------------ */
    /* Tema                                                                */
    /* ------------------------------------------------------------------ */

    public function scanTheme()
    {
        $context = Context::getContext();
        $name = !empty($context->shop->theme_name) ? $context->shop->theme_name : (defined('_THEME_NAME_') ? _THEME_NAME_ : '');
        $result = array('name' => $name, 'status' => 'warning', 'code' => 'theme_unknown', 'max' => '');
        if (self::isLegacy16()) {
            $result['status'] = self::BLOCKER;
            $result['code'] = 'theme_16';

            return $result;
        }
        $file = _PS_ALL_THEMES_DIR_ . $name . '/config/theme.yml';
        if (!is_file($file)) {
            return $result;
        }
        $yml = (string) Tools::file_get_contents($file);
        $parent = '';
        if (preg_match('/^parent:\s*["\']?([\w.-]+)/m', $yml, $m)) {
            $parent = $m[1];
        }
        $to = '';
        if (preg_match('/compatibility:\s*\R(?:\s+\S.*\R)*?\s+to:\s*["\']?([^"\'\r\n]*)/', $yml, $m)) {
            $to = trim($m[1]);
        }
        $result['max'] = $to;
        $result['parent'] = $parent;
        if (in_array(strtolower($name), array('classic', 'hummingbird'), true)) {
            $result['status'] = 'ok';
            $result['code'] = 'theme_native';
        } elseif ($to === '' || $to === '~' || strtolower($to) === 'null') {
            $result['status'] = self::WARNING;
            $result['code'] = 'theme_no_max';
        } elseif (version_compare($to, self::TARGET, '<')) {
            $result['status'] = self::BLOCKER;
            $result['code'] = 'theme_max';
        } else {
            $result['status'] = 'ok';
            $result['code'] = 'theme_ok';
        }

        return $result;
    }

    /* ------------------------------------------------------------------ */
    /* Overrides                                                           */
    /* ------------------------------------------------------------------ */

    public function scanOverrides()
    {
        $out = array();
        $root = _PS_OVERRIDE_DIR_;
        if (!is_dir($root)) {
            return $out;
        }
        $removed = $this->data['removed_classes'];
        foreach ($this->files($root, array('php')) as $file) {
            if (basename($file) === 'index.php') {
                continue;
            }
            $class = basename($file, '.php');
            $code = self::BLOCKER;
            $msg = 'override_removed';
            if (!isset($removed[strtolower($class)])) {
                $code = self::WARNING;
                $msg = strpos(str_replace('\\', '/', $file), '/controllers/') !== false ? 'override_controller' : 'override_class';
            }
            $out[] = array('file' => substr($file, strlen(_PS_ROOT_DIR_) + 1), 'class' => $class, 'severity' => $code, 'code' => $msg);
        }

        return $out;
    }

    /* ------------------------------------------------------------------ */
    /* Módulos                                                             */
    /* ------------------------------------------------------------------ */

    public function scanModules($self)
    {
        $installed = array();
        $rows = Db::getInstance()->executeS('SELECT `name`, `active`, `version` FROM `' . _DB_PREFIX_ . 'module`');
        foreach ((array) $rows as $row) {
            $installed[strtolower($row['name'])] = $row;
        }
        $native9 = array_flip($this->data['native_modules_ps9']);
        $retired = array_flip($this->data['retired_native_modules']);

        $modules = array();
        foreach ((array) scandir(_PS_MODULE_DIR_) as $dir) {
            if ($dir[0] === '.' || !is_file(_PS_MODULE_DIR_ . $dir . '/' . $dir . '.php')) {
                continue;
            }
            $key = strtolower($dir);
            $main = (string) Tools::file_get_contents(_PS_MODULE_DIR_ . $dir . '/' . $dir . '.php');
            $info = $this->moduleInfo($dir, $main);
            $module = array(
                'name' => $dir,
                'display_name' => $info['display_name'],
                'author' => $info['author'],
                'version' => isset($installed[$key]['version']) ? $installed[$key]['version'] : $info['version'],
                'installed' => isset($installed[$key]),
                'active' => isset($installed[$key]) && (int) $installed[$key]['active'] === 1,
                'max' => $info['max'],
                'issues' => array(),
                'status' => 'probable',
            );
            $byPrestaShop = stripos($info['author'], 'prestashop') !== false;

            if ($key === strtolower($self)) {
                $module['status'] = 'self';
            } elseif (isset($native9[$dir]) && $byPrestaShop) {
                $module['status'] = 'native';
            } elseif (isset($retired[$dir]) && $byPrestaShop) {
                $module['status'] = 'retired';
            } else {
                $module['issues'] = $this->scanModuleCode($dir, $main, $info);
                $module['status'] = $this->verdict($module['issues'], $info['max']);
            }
            $modules[] = $module;
        }

        usort($modules, array($this, 'sortModules'));

        return $modules;
    }

    private function sortModules($a, $b)
    {
        $order = array('blocked' => 0, 'review' => 1, 'retired' => 2, 'probable' => 3, 'ready' => 4, 'native' => 5, 'self' => 6);
        if ($a['installed'] !== $b['installed']) {
            return $a['installed'] ? -1 : 1;
        }
        if ($order[$a['status']] !== $order[$b['status']]) {
            return $order[$a['status']] - $order[$b['status']];
        }

        return strcasecmp($a['display_name'], $b['display_name']);
    }

    private function verdict(array $issues, $max)
    {
        $worst = '';
        foreach ($issues as $issue) {
            if ($issue['severity'] === self::BLOCKER) {
                return 'blocked';
            }
            if ($issue['severity'] === self::WARNING) {
                $worst = 'review';
            }
        }
        if ($worst) {
            return $worst;
        }

        return ($max !== '' && $max !== '_PS_VERSION_' && version_compare($max, self::TARGET, '>=')) ? 'ready' : 'probable';
    }

    private function moduleInfo($dir, $main)
    {
        $info = array('display_name' => $dir, 'author' => '', 'version' => '', 'max' => '');
        if (preg_match('/displayName\s*=\s*\$this->(?:l|trans)\(\s*([\'"])((?:(?!\1)[^\\\\]|\\\\.)*)\1/', $main, $m)) {
            $info['display_name'] = stripslashes($m[2]);
        }
        if (preg_match('/->author\s*=\s*([\'"])([^\'"]*)\1/', $main, $m)) {
            $info['author'] = $m[2];
        }
        if (preg_match('/->version\s*=\s*([\'"])([^\'"]*)\1/', $main, $m)) {
            $info['version'] = $m[2];
        }
        if (preg_match('/ps_versions_compliancy\s*=\s*(?:array\s*\(|\[)(.*?)(?:\)|\])\s*;/s', $main, $m)) {
            if (preg_match('/[\'"]max[\'"]\s*=>\s*(?:([\'"])([^\'"]+)\1|(_PS_VERSION_))/', $m[1], $mm)) {
                $info['max'] = !empty($mm[3]) ? '_PS_VERSION_' : trim($mm[2]);
            }
        }

        return $info;
    }

    private function scanModuleCode($dir, $main, array $info)
    {
        $issues = array();
        $root = _PS_MODULE_DIR_ . $dir;

        // 1. Lo que declara el propio módulo.
        if ($info['max'] !== '' && $info['max'] !== '_PS_VERSION_' && version_compare($info['max'], self::TARGET, '<')) {
            $issues[] = $this->issue(self::BLOCKER, 'declares_max', array($info['max']));
        } elseif ($info['max'] === '') {
            $issues[] = $this->issue(self::INFO, 'no_max');
        }

        // 2. Hooks.
        $hooks = array();
        if (preg_match_all('/function\s+hook(\w+)\s*\(/i', $main, $m)) {
            foreach ($m[1] as $hook) {
                $hooks[strtolower($hook)] = $hook;
            }
        }
        foreach ($hooks as $lower => $hook) {
            if (isset($this->data['obsolete_hooks'][$lower])) {
                $issues[] = $this->issue(self::WARNING, 'obsolete_hook', array(lcfirst($hook)));
            }
        }
        if ((isset($hooks['payment']) || isset($hooks['displaypayment'])) && !isset($hooks['paymentoptions'])) {
            $issues[] = $this->issue(self::BLOCKER, 'payment_16');
        }

        // 3. Código PHP y plantillas.
        $ownMethods = array();
        $files = $this->files($root, array('php', 'tpl'));
        $phpCode = array();
        foreach ($files as $file) {
            if (substr($file, -4) === '.php' && filesize($file) <= self::MAX_FILE_SIZE) {
                $code = self::stripComments((string) Tools::file_get_contents($file));
                $phpCode[$file] = $code;
                if (preg_match_all('/function\s+&?\s*(\w+)\s*\(/', $code, $m)) {
                    foreach ($m[1] as $name) {
                        $ownMethods[strtolower($name)] = true;
                    }
                }
            }
        }
        $found = array();
        foreach ($phpCode as $file => $code) {
            $this->scanPhp(substr($file, strlen(_PS_MODULE_DIR_)), $code, $ownMethods, $found);
        }
        if (version_compare(_PS_VERSION_, '1.7.0.0', '>=')) {
            foreach ($files as $file) {
                if (substr($file, -4) === '.tpl' && filesize($file) <= self::MAX_FILE_SIZE) {
                    $this->scanTpl(substr($file, strlen(_PS_MODULE_DIR_)), (string) Tools::file_get_contents($file), $found);
                }
            }
        }
        foreach ($found as $item) {
            $issues[] = $item;
        }
        if (count($files) >= self::MAX_FILES) {
            $issues[] = $this->issue(self::INFO, 'too_many_files', array(self::MAX_FILES));
        }

        return $issues;
    }

    private function scanPhp($rel, $code, array $ownMethods, array &$found)
    {
        // En un archivo con namespace, «Tools» sin barra inicial solo es la clase global si se importa con «use Tools;».
        $namespaced = (bool) preg_match('/^\s*namespace\s+[\w\\\\]+\s*;/mi', $code);
        $globalImports = array();
        $localImports = array();
        if (preg_match_all('/^\s*use\s+\\\\?([\w\\\\]+?)(?:\s+as\s+(\w+))?\s*;/mi', $code, $m)) {
            foreach ($m[1] as $i => $name) {
                $short = strtolower($m[2][$i] ? $m[2][$i] : substr(strrchr('\\' . $name, '\\'), 1));
                if (strpos($name, '\\') === false) {
                    $globalImports[$short] = true;
                } else {
                    $localImports[$short] = true;
                }
            }
        }

        // Métodos estáticos y clases que ya no existen.
        if (preg_match_all('/(?<![\w\\\\$>])(\\\\?)([A-Z]\w*)::(\w+)\s*\(/', $code, $m, PREG_OFFSET_CAPTURE)) {
            foreach ($m[2] as $i => $cls) {
                if (!$this->isGlobal($cls[0], $m[1][$i][0] !== '', $namespaced, $globalImports, $localImports)) {
                    continue;
                }
                $class = preg_replace('/Core$/', '', $cls[0]);
                $key = strtolower($class . '::' . $m[3][$i][0]);
                if (isset($this->data['removed_static_methods'][$key])) {
                    $this->add($found, self::BLOCKER, 'removed_method', array($this->data['removed_static_methods'][$key]), $rel, $code, $cls[1]);
                } elseif (isset($this->data['removed_classes'][strtolower($class)])) {
                    $this->add($found, self::BLOCKER, 'removed_class', array($this->data['removed_classes'][strtolower($class)]), $rel, $code, $cls[1]);
                }
            }
        }
        if (preg_match_all('/\b(?:new|extends)\s+(\\\\?)([A-Z]\w*)\b(?!\\\\)/', $code, $m, PREG_OFFSET_CAPTURE)) {
            foreach ($m[2] as $i => $cls) {
                if (!$this->isGlobal($cls[0], $m[1][$i][0] !== '', $namespaced, $globalImports, $localImports)) {
                    continue;
                }
                $class = strtolower(preg_replace('/Core$/', '', $cls[0]));
                if (isset($this->data['removed_classes'][$class])) {
                    $this->add($found, self::BLOCKER, 'removed_class', array($this->data['removed_classes'][$class]), $rel, $code, $cls[1]);
                }
            }
        }

        // Métodos de instancia retirados, si el módulo no define uno con el mismo nombre.
        if (preg_match_all('/->(\w{8,})\s*\(/', $code, $m, PREG_OFFSET_CAPTURE)) {
            foreach ($m[1] as $call) {
                $lower = strtolower($call[0]);
                if (isset($this->data['removed_instance_methods'][$lower]) && !isset($ownMethods[$lower])) {
                    $this->add($found, self::BLOCKER, 'removed_method', array($this->data['removed_instance_methods'][$lower]), $rel, $code, $call[1]);
                }
            }
        }

        // Funciones de PHP eliminadas u obsoletas.
        $pattern = '/(?<![\w$>:\\\\])(?<!function )(?<!function  )(' . implode('|', array_merge(self::$phpRemoved, self::$phpDeprecated)) . ')\s*\(/i';
        if (preg_match_all($pattern, $code, $m, PREG_OFFSET_CAPTURE)) {
            foreach ($m[1] as $call) {
                $fn = strtolower($call[0]);
                if (isset($ownMethods[$fn])) {
                    continue;
                }
                $deprecated = in_array($fn, self::$phpDeprecated, true);
                $this->add($found, $deprecated ? self::WARNING : self::BLOCKER, $deprecated ? 'php_deprecated' : 'php_removed', array($fn . '()'), $rel, $code, $call[1]);
            }
        }
        if (preg_match_all('/function\s+__autoload\s*\(|\(\s*real\s*\)\s*\$/i', $code, $m, PREG_OFFSET_CAPTURE)) {
            foreach ($m[0] as $hit) {
                $this->add($found, self::BLOCKER, 'php_removed', array(stripos($hit[0], 'autoload') !== false ? '__autoload()' : '(real)'), $rel, $code, $hit[1]);
            }
        }

        // ObjectModel con __get() sin tipos: error fatal al cargar la clase en PrestaShop 9.2.
        if (preg_match('/extends\s+\\\\?ObjectModel\b/', $code) && preg_match('/function\s+__get\s*\(\s*\$\w+\s*\)(?!\s*:)/', $code, $hit, PREG_OFFSET_CAPTURE)) {
            $this->add($found, self::BLOCKER, 'objectmodel_get', array(), $rel, $code, $hit[0][1]);
        }

        // El servicio twig es privado en PrestaShop 9.
        if (preg_match_all('/->get\(\s*[\'"]twig[\'"]\s*\)/', $code, $m, PREG_OFFSET_CAPTURE)) {
            foreach ($m[0] as $hit) {
                $this->add($found, self::WARNING, 'twig_private', array(), $rel, $code, $hit[1]);
            }
        }
    }

    private function isGlobal($class, $leadingSlash, $namespaced, array $globalImports, array $localImports)
    {
        $lower = strtolower($class);
        if ($leadingSlash || isset($globalImports[$lower])) {
            return true;
        }
        if (isset($localImports[$lower]) || in_array($lower, array('self', 'static', 'parent'), true)) {
            return false;
        }

        return !$namespaced;
    }

    private function scanTpl($rel, $tpl, array &$found)
    {
        $allowed = array_flip($this->data['smarty_modifiers']);
        if (!preg_match_all('/\{[^{}\r\n]*\}/', $tpl, $tags, PREG_OFFSET_CAPTURE)) {
            return;
        }
        $seen = array();
        foreach ($tags[0] as $tag) {
            if (!preg_match_all('/(?<!\|)\|\s*@?([a-zA-Z_]\w*)/', $tag[0], $m)) {
                continue;
            }
            foreach ($m[1] as $modifier) {
                $lower = strtolower($modifier);
                if (isset($allowed[$lower]) || isset($seen[$lower]) || !function_exists($lower)) {
                    continue;
                }
                $seen[$lower] = true;
                $this->add($found, self::INFO, 'smarty_modifier', array($modifier), $rel, $tpl, $tag[1]);
            }
        }
    }

    /* ------------------------------------------------------------------ */
    /* Utilidades                                                          */
    /* ------------------------------------------------------------------ */

    private function issue($severity, $code, array $params = array())
    {
        return array('severity' => $severity, 'code' => $code, 'params' => $params, 'where' => array(), 'count' => 1);
    }

    /** Agrupa los hallazgos iguales y guarda hasta MAX_FINDINGS ubicaciones. */
    private function add(array &$found, $severity, $code, array $params, $file, $content, $offset)
    {
        $key = $code . '|' . implode('|', $params);
        if (!isset($found[$key])) {
            $found[$key] = $this->issue($severity, $code, $params);
            $found[$key]['count'] = 0;
        }
        $found[$key]['count']++;
        if (count($found[$key]['where']) < self::MAX_FINDINGS) {
            $line = $offset > 0 ? substr_count($content, "\n", 0, $offset) + 1 : 1;
            $found[$key]['where'][] = str_replace('\\', '/', $file) . ':' . $line;
        }
    }

    /**
     * Quita los comentarios, y vacía los textos entre comillas que parecen código, conservando los saltos
     * de línea: así no se avisa de código comentado ni de ejemplos guardados en un texto.
     */
    public static function stripComments($code)
    {
        if (!function_exists('token_get_all')) {
            return $code;
        }
        $out = '';
        foreach (@token_get_all($code) as $token) {
            if (is_array($token)) {
                if ($token[0] === T_COMMENT || $token[0] === T_DOC_COMMENT) {
                    $out .= str_repeat("\n", substr_count($token[1], "\n"));
                } elseif ($token[0] === T_CONSTANT_ENCAPSED_STRING && preg_match('/::|\(/', $token[1])) {
                    $out .= $token[1][0] . str_repeat("\n", substr_count($token[1], "\n")) . $token[1][0];
                } elseif ($token[0] === T_INLINE_HTML) {
                    $out .= preg_replace('/[^\n]/', ' ', $token[1]);
                } else {
                    $out .= $token[1];
                }
            } else {
                $out .= $token;
            }
        }

        return $out;
    }

    private function files($root, array $extensions)
    {
        $out = array();
        $stack = array(rtrim($root, '/\\'));
        while ($stack && count($out) < self::MAX_FILES) {
            $dir = array_pop($stack);
            $items = @scandir($dir);
            if (!$items) {
                continue;
            }
            foreach ($items as $item) {
                if ($item === '.' || $item === '..') {
                    continue;
                }
                $path = $dir . '/' . $item;
                if (is_dir($path)) {
                    if (!in_array(strtolower($item), self::$skipDirs, true) && !is_link($path)) {
                        $stack[] = $path;
                    }
                } elseif (in_array(strtolower(pathinfo($item, PATHINFO_EXTENSION)), $extensions, true)) {
                    $out[] = $path;
                    if (count($out) >= self::MAX_FILES) {
                        break;
                    }
                }
            }
        }
        sort($out);

        return $out;
    }

    private function bytes($value)
    {
        $value = trim($value);
        if ($value === '' || $value === '-1') {
            return -1;
        }
        $number = (float) $value;
        switch (strtolower(substr($value, -1))) {
            case 'g':
                $number *= 1024;
                // no break
            case 'm':
                $number *= 1024;
                // no break
            case 'k':
                $number *= 1024;
        }

        return (int) $number;
    }
}
