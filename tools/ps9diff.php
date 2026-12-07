<?php
// Compara las clases legacy, sus métodos públicos y los hooks de una versión antigua con PrestaShop 9.
// Uso: php ps9diff.php <raíz antigua> <raíz 9> > salida.json
[$_, $old, $new] = $argv;

function parseClasses(string $root): array
{
    $classes = [];
    foreach (['classes', 'controllers'] as $dir) {
        if (!is_dir("$root/$dir")) {
            continue;
        }
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$root/$dir", FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            if ($f->getExtension() !== 'php') {
                continue;
            }
            $code = file_get_contents($f->getPathname());
            $tokens = token_get_all($code);
            $current = null;
            $depth = 0;
            $classDepth = -1;
            $n = count($tokens);
            for ($i = 0; $i < $n; $i++) {
                $t = $tokens[$i];
                if ($t === '{' || (is_array($t) && in_array($t[0], [T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES], true))) {
                    $depth++;
                    continue;
                }
                if ($t === '}') {
                    $depth--;
                    if ($current !== null && $depth === $classDepth) {
                        $current = null;
                    }
                    continue;
                }
                if (!is_array($t)) {
                    continue;
                }
                if (in_array($t[0], [T_CLASS, T_INTERFACE, T_TRAIT], true) && $current === null) {
                    // nombre
                    $j = $i + 1;
                    while ($j < $n && is_array($tokens[$j]) && $tokens[$j][0] === T_WHITESPACE) {
                        $j++;
                    }
                    if (!is_array($tokens[$j]) || $tokens[$j][0] !== T_STRING) {
                        continue;
                    }
                    $name = preg_replace('/Core$/', '', $tokens[$j][1]);
                    $parent = null;
                    for ($k = $j + 1; $k < $n && $tokens[$k] !== '{'; $k++) {
                        if (is_array($tokens[$k]) && $tokens[$k][0] === T_EXTENDS) {
                            for ($m = $k + 1; $m < $n; $m++) {
                                if (is_array($tokens[$m]) && in_array($tokens[$m][0], [T_STRING, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED], true)) {
                                    $parent = preg_replace('/Core$/', '', ltrim($tokens[$m][1], '\\'));
                                    break;
                                }
                            }
                        }
                    }
                    $current = strtolower($name);
                    $classDepth = $depth;
                    $classes[$current] = $classes[$current] ?? ['name' => $name, 'parent' => $parent ? strtolower($parent) : null, 'methods' => [], 'file' => substr($f->getPathname(), strlen($root) + 1)];
                    continue;
                }
                if ($t[0] === T_FUNCTION && $current !== null && $depth === $classDepth + 1) {
                    // visibilidad: mirar hacia atrás
                    $public = true;
                    $static = false;
                    for ($b = $i - 1; $b >= 0; $b--) {
                        $p = $tokens[$b];
                        if (is_array($p) && in_array($p[0], [T_WHITESPACE, T_ABSTRACT, T_FINAL], true)) {
                            continue;
                        }
                        if (is_array($p) && $p[0] === T_STATIC) {
                            $static = true;
                            continue;
                        }
                        if (is_array($p) && in_array($p[0], [T_PRIVATE, T_PROTECTED], true)) {
                            $public = false;
                            continue;
                        }
                        if (is_array($p) && $p[0] === T_PUBLIC) {
                            continue;
                        }
                        break;
                    }
                    $j = $i + 1;
                    while ($j < $n && is_array($tokens[$j]) && $tokens[$j][0] === T_WHITESPACE) {
                        $j++;
                    }
                    if ($tokens[$j] === '&') {
                        $j++;
                        while ($j < $n && is_array($tokens[$j]) && $tokens[$j][0] === T_WHITESPACE) {
                            $j++;
                        }
                    }
                    if (is_array($tokens[$j]) && $public) {
                        $classes[$current]['methods'][strtolower($tokens[$j][1])] = ['name' => $tokens[$j][1], 'static' => $static];
                    }
                }
            }
        }
    }

    return $classes;
}

function hasMethod(array $classes, string $class, string $method): bool
{
    $seen = 0;
    while ($class !== null && isset($classes[$class]) && $seen++ < 20) {
        if (isset($classes[$class]['methods'][$method])) {
            return true;
        }
        $class = $classes[$class]['parent'];
    }
    // Ancestro fuera de classes/ (Symfony, src/): no se puede saber, se da por existente.
    return $class !== null && !isset($classes[$class]);
}

function hooks(string $root): array
{
    $out = [];
    foreach (glob("$root/install*/data/xml/hook.xml") as $f) {
        preg_match_all('#<name>([^<]+)</name>#', file_get_contents($f), $m);
        foreach ($m[1] as $h) {
            $out[strtolower($h)] = $h;
        }
    }

    return $out;
}

$a = parseClasses($old);
$b = parseClasses($new);
$removedClasses = [];
$removedMethods = [];
foreach ($a as $key => $cls) {
    if (!isset($b[$key])) {
        if (!class_exists($cls['name'], false)) {
            $removedClasses[$cls['name']] = $cls['file'];
        }
        continue;
    }
    foreach ($cls['methods'] as $mkey => $meta) {
        if (!hasMethod($b, $key, $mkey)) {
            $removedMethods[] = ['class' => $cls['name'], 'method' => $meta['name'], 'static' => $meta['static']];
        }
    }
}

$ha = hooks($old);
$hb = hooks($new);
$removedHooks = array_values(array_diff_key($ha, $hb));

$mods = static fn ($r) => array_map('basename', glob("$r/modules/*", GLOB_ONLYDIR));

echo json_encode([
    'removed_classes' => $removedClasses,
    'removed_methods' => $removedMethods,
    'removed_hooks_candidates' => $removedHooks,
    'modules_old' => $mods($old),
    'modules_new' => $mods($new),
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
