"""Genera data/ps9.php del módulo buhocps9check a partir de las comparaciones reales 1.6/1.7 → 9.2.1."""
import json, re, sys, subprocess

# Uso: python3 gendata.py <salida data/ps9.php> <carpeta de trabajo>
# La carpeta de trabajo contiene diff16.json y diff17.json (de ps9diff.php) y el código de 9.2.1 en src9/ps.
out = sys.argv[1]
S = sys.argv[2]
d16 = json.load(open(S + '/diff16.json'))
d17 = json.load(open(S + '/diff17.json'))
src9 = S + '/src9/ps'

static = {}
for d in (d16, d17):
    for m in d['removed_methods']:
        if m['static']:
            static[(m['class'] + '::' + m['method']).lower()] = m['class'] + '::' + m['method']

classes = {}
for d in (d16, d17):
    for c in d['removed_classes']:
        classes[c.lower()] = c

# Hooks: lista oficial de obsoletos de PS9 + los que ya no aparecen en ningún sitio del código de PS9.
hook_php = open(src9 + '/classes/Hook.php', encoding='utf-8').read()
block = re.search(r'\$deprecated_hooks = \[(.*?)\];', hook_php, re.S).group(1)
hooks = {h.lower(): h for h in re.findall(r"'(\w+)' => \['from'", block)}
cands = set(d16['removed_hooks_candidates']) | set(d17['removed_hooks_candidates'])
for h in sorted(cands):
    r = subprocess.run(['grep', '-rlw', '--include=*.php', '--include=*.tpl', '--include=*.twig', '--include=*.yml', h,
                        src9 + '/classes', src9 + '/controllers', src9 + '/src', src9 + '/themes'], capture_output=True, text=True)
    if not r.stdout.strip():
        hooks[h.lower()] = h
hooks['displaypayment'] = 'displayPayment'  # Pago de 1.6: en 1.7+ se usa paymentOptions.
hooks['payment'] = 'payment'  # Alias de 1.6 de displayPayment; PS9 ya no lo tiene.
# Un alias de PS9 que apunta a un hook vigente sigue funcionando: no es obsoleto.
alias_xml = open(src9 + '/install/data/xml/hook_alias.xml', encoding='utf-8').read()
for alias, target in re.findall(r'<alias>(\w+)</alias>\s*<name>(\w+)</name>', alias_xml):
    if alias.lower() in hooks and target.lower() not in hooks:
        del hooks[alias.lower()]

for alias, target in re.findall(r'<alias>(\w+)</alias>\s*<name>(\w+)</name>', alias_xml):
    if target.lower() in hooks and alias.lower() not in hooks:
        hooks[alias.lower()] = alias

# Métodos de instancia retirados cuyo nombre ya no existe en NINGUNA clase de PS9
# (sin saber el tipo del objeto, solo así se evitan falsos avisos).
instance = {}
for d in (d16, d17):
    for m in d['removed_methods']:
        if m['static']:
            continue
        name = m['method']
        if name.lower() in instance or name.startswith('__') or len(name) < 8:
            continue
        r = subprocess.run(['grep', '-rliE', '--include=*.php', r'function\s+&?' + name + r'\s*\(',
                            src9 + '/classes', src9 + '/controllers', src9 + '/src'], capture_output=True, text=True)
        if not r.stdout.strip():
            instance[name.lower()] = m['class'] + '->' + name

native9 = sorted(d17['modules_new'])
retired = sorted((set(d16['modules_old']) | set(d17['modules_old'])) - set(native9))

# Modificadores Smarty disponibles en PS9: los de Smarty 4.5 y los que registra PrestaShop.
mods = set(re.findall(r"'modifier', '(\w+)'", open(src9 + '/config/smarty.config.inc.php').read()))
for f in ('smartyadmin.config.inc.php', 'smartyfront.config.inc.php'):
    mods |= set(re.findall(r"'modifier', '(\w+)'", open(src9 + '/config/' + f).read()))
import os
for f in os.listdir(src9 + '/vendor/smarty/smarty/libs/plugins'):
    m = re.match(r'modifier(?:compiler)?\.(\w+)\.php$', f)
    if m:
        mods.add(m.group(1))
mods |= {'escape', 'default', 'cat', 'lower', 'upper', 'nl2br', 'json_encode', 'count', 'truncate', 'replace',
         'string_format', 'strip_tags', 'date_format', 'regex_replace', 'spacify', 'wordwrap', 'indent',
         'capitalize', 'unescape', 'strip', 'round', 'substr', 'strlen', 'str_repeat', 'number_format'}


def php(v, ind=1):
    p = '    ' * ind
    if isinstance(v, dict):
        return 'array(\n' + ''.join(p + "'" + k + "' => " + php(x, ind + 1) + ',\n' for k, x in sorted(v.items())) + '    ' * (ind - 1) + ')'
    if isinstance(v, list):
        return 'array(\n' + ''.join(p + php(x, ind + 1) + ',\n' for x in v) + '    ' * (ind - 1) + ')'
    return "'" + str(v).replace('\\', '\\\\').replace("'", "\\'") + "'"


data = {
    'source': 'PrestaShop 1.6.1.24 / 1.7.8.11 → 9.2.1',
    'removed_static_methods': static,
    'removed_classes': classes,
    'removed_instance_methods': instance,
    'obsolete_hooks': hooks,
    'native_modules_ps9': native9,
    'retired_native_modules': retired,
    'smarty_modifiers': sorted(mods),
}
open(out, 'w').write('<?php\n/**\n * Datos generados comparando el código de PrestaShop 1.6.1.24 y 1.7.8.11 con el de\n * PrestaShop 9.2.1. No editar a mano: se regenera con tools/gendata.py.\n *\n * @author    Buhoc <https://www.buhoc.com>\n * @copyright Buhoc\n * @license   MIT\n */\nif (!defined(\'_PS_VERSION_\')) {\n    exit;\n}\n\nreturn ' + php(data) + ';\n')
print(len(static), 'métodos', len(classes), 'clases', len(hooks), 'hooks', len(native9), 'nativos', len(retired), 'retirados', len(mods), 'modificadores')
