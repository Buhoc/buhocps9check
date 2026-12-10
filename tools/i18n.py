"""Genera translations/es.php del módulo. Uso: python3 tools/i18n.py (desde la raíz del módulo).

Clave de PrestaShop: strtolower('<{modulo}prestashop>' + archivo sin extensión) + '_' + md5(texto tal como está en el código).
"""
import hashlib, re, sys

MOD = 'buhocps9check'
ES = {
    # buhocps9check.php
    'Buhoc PrestaShop 9 Compatibility Checker': 'Buhoc Comprobador de compatibilidad con PrestaShop 9',
    'Checks your modules, theme, overrides and server before migrating to PrestaShop 9. Read-only. Free module by Buhoc.':
        'Comprueba tus módulos, tema, overrides y servidor antes de migrar a PrestaShop 9. Solo lee, no cambia nada. Módulo gratuito de Buhoc.',
    '%1$s products, %2$s combinations, %3$s customers, %4$s orders, %5$s languages':
        '%1$s productos, %2$s combinaciones, %3$s clientes, %4$s pedidos, %5$s idiomas',
    'Enabled': 'Activada',
    'Disabled': 'Desactivada',
    'All present': 'Todas presentes',
    'PrestaShop version': 'Versión de PrestaShop',
    'PHP version of this server': 'Versión de PHP de este servidor',
    'MySQL / MariaDB': 'MySQL / MariaDB',
    'PHP extensions missing for PrestaShop 9': 'Extensiones de PHP que faltan para PrestaShop 9',
    'PHP memory limit': 'Límite de memoria de PHP',
    'Multistore': 'Multitienda',
    'Data to migrate': 'Datos a migrar',
    'Coming from 1.6, the theme and every non-native module change: a clean install with data import is the safest way.':
        'Desde 1.6 cambian el tema y todos los módulos no nativos: lo más seguro es una instalación limpia con importación de datos.',
    'A clean install of PrestaShop 9 with data import avoids the intermediate upgrades.':
        'Una instalación limpia de PrestaShop 9 con importación de datos evita las actualizaciones intermedias.',
    'This shop already runs PrestaShop 9. The report still helps to check modules before installing them.':
        'Esta tienda ya funciona con PrestaShop 9. El informe sirve igualmente para revisar módulos antes de instalarlos.',
    'PrestaShop 9 needs PHP 8.1 to 8.5. The new shop must run on a PHP version in that range.':
        'PrestaShop 9 necesita PHP 8.1 a 8.5. La tienda nueva debe funcionar con una versión de PHP de ese rango.',
    'Check that the new server runs a MySQL or MariaDB version supported by PrestaShop 9.':
        'Comprueba que el servidor nuevo tenga una versión de MySQL o MariaDB admitida por PrestaShop 9.',
    'PrestaShop 9 needs these extensions. Make sure the new server has them.':
        'PrestaShop 9 necesita estas extensiones. Asegúrate de que el servidor nuevo las tenga.',
    'PrestaShop 9 needs at least 256M.': 'PrestaShop 9 necesita al menos 256M.',
    'PrestaShop 1.6 themes do not work in PrestaShop 9. You will need a new theme.':
        'Los temas de PrestaShop 1.6 no funcionan en PrestaShop 9. Necesitarás un tema nuevo.',
    'Native theme: PrestaShop 9 includes Classic and Hummingbird.': 'Tema nativo: PrestaShop 9 incluye Classic y Hummingbird.',
    'The theme does not say up to which version it is compatible. Ask its author for a PrestaShop 9 version.':
        'El tema no indica hasta qué versión es compatible. Pide a su autor una versión para PrestaShop 9.',
    'The theme declares compatibility only up to %s. You need a PrestaShop 9 version or a new theme.':
        'El tema declara compatibilidad solo hasta %s. Necesitas una versión para PrestaShop 9 o un tema nuevo.',
    'The theme declares compatibility with PrestaShop 9 (up to %s).': 'El tema declara compatibilidad con PrestaShop 9 (hasta %s).',
    'The theme configuration could not be read. Check it by hand.': 'No se ha podido leer la configuración del tema. Revísalo a mano.',
    'Overrides %s, a class that does not exist in PrestaShop 9.': 'Sobrescribe %s, una clase que no existe en PrestaShop 9.',
    'Overrides the controller %s. Method signatures changed in PrestaShop 9: review it.':
        'Sobrescribe el controlador %s. En PrestaShop 9 cambiaron las firmas de los métodos: revísalo.',
    'Overrides the class %s. Review it against PrestaShop 9 before migrating.':
        'Sobrescribe la clase %s. Revísalo frente a PrestaShop 9 antes de migrar.',
    'Declares compatibility only up to PrestaShop %s: PrestaShop 9 will refuse to install this version. Look for an update.':
        'Declara compatibilidad solo hasta PrestaShop %s: PrestaShop 9 no instalará esta versión. Busca una actualización.',
    'Does not declare a maximum PrestaShop version.': 'No declara una versión máxima de PrestaShop.',
    'Uses the hook %s, which PrestaShop 9 no longer runs. That part of the module will not show.':
        'Usa el hook %s, que PrestaShop 9 ya no ejecuta. Esa parte del módulo no se mostrará.',
    'PrestaShop 1.6 payment module: since 1.7 payment modules need the paymentOptions hook.':
        'Módulo de pago de PrestaShop 1.6: desde 1.7 los módulos de pago necesitan el hook paymentOptions.',
    'Calls %s, which does not exist in PrestaShop 9.': 'Llama a %s, que no existe en PrestaShop 9.',
    'Uses the class %s, which does not exist in PrestaShop 9.': 'Usa la clase %s, que no existe en PrestaShop 9.',
    'Uses %s, removed from PHP 8: fatal error on the new server.': 'Usa %s, eliminada en PHP 8: error fatal en el servidor nuevo.',
    'Uses %s, deprecated in PHP 8: it still works, with warnings.': 'Usa %s, obsoleta en PHP 8: sigue funcionando, con avisos.',
    'Its ObjectModel declares __get() without types: fatal error in PrestaShop 9.2.':
        'Su ObjectModel declara __get() sin tipos: error fatal en PrestaShop 9.2.',
    'Reads the twig service from the container, which is private in PrestaShop 9.':
        'Lee el servicio twig del contenedor, que es privado en PrestaShop 9.',
    'Template uses the PHP function %s as a modifier: deprecated in Smarty 4, it shows warnings.':
        'Una plantilla usa la función de PHP %s como modificador: obsoleto en Smarty 4, muestra avisos.',
    'Very large module: only the first %s files were analysed.': 'Módulo muy grande: solo se han analizado los primeros %s archivos.',
    'Will not work': 'No funcionará',
    'Review': 'Revisar',
    'Not included in PrestaShop 9': 'No incluido en PrestaShop 9',
    'No problems found': 'Sin problemas detectados',
    'Ready': 'Listo',
    'Native': 'Nativo',
    'This module': 'Este módulo',
    # report.tpl
    'BUHOC · MIGRATION': 'BUHOC · MIGRACIÓN',
    'PrestaShop 9 compatibility': 'Compatibilidad con PrestaShop 9',
    'What will break when you move to PrestaShop 9?': '¿Qué fallará al pasar a PrestaShop 9?',
    'The analysis reads the code of every module, your theme, your overrides and the server. It changes nothing in the shop. On shops with many modules it can take a minute.':
        'El análisis lee el código de cada módulo, tu tema, tus overrides y el servidor. No cambia nada en la tienda. Con muchos módulos puede tardar un minuto.',
    'Analysing…': 'Analizando…',
    'Analyse again': 'Analizar de nuevo',
    'Analyse my shop': 'Analizar mi tienda',
    'Download CSV': 'Descargar CSV',
    'Blocking problems': 'Problemas que bloquean',
    'Modules to review': 'Módulos para revisar',
    'Native modules not in PrestaShop 9': 'Módulos nativos que no están en PrestaShop 9',
    'Modules without problems': 'Módulos sin problemas',
    'Counts cover installed modules. Analysis of %1$s. Data: %2$s.': 'Los totales cuentan los módulos instalados. Análisis del %1$s. Datos: %2$s.',
    'Server and shop': 'Servidor y tienda',
    'Theme': 'Tema',
    'Overrides': 'Overrides',
    'No overrides: nothing to move.': 'Sin overrides: nada que trasladar.',
    'Modules': 'Módulos',
    'With problems': 'Con problemas',
    'Installed': 'Instalados',
    'All, including not installed': 'Todos, también los no instalados',
    'Module': 'Módulo',
    'Version': 'Versión',
    'Result': 'Resultado',
    'Details': 'Detalles',
    'Not installed': 'No instalado',
    'Where': 'Dónde',
    'PrestaShop 9 no longer ships this native module. Look for an alternative if you use it.':
        'PrestaShop 9 ya no incluye este módulo nativo. Si lo usas, busca una alternativa.',
    'PrestaShop 9 installs its own version.': 'PrestaShop 9 instala su propia versión.',
    'Declares compatibility with PrestaShop 9 and no problems were found in its code.':
        'Declara compatibilidad con PrestaShop 9 y no se han encontrado problemas en su código.',
    'No problems found in its code. Test it in a copy of the shop.': 'No se han encontrado problemas en su código. Pruébalo en una copia de la tienda.',
    'No modules with problems.': 'Ningún módulo con problemas.',
    'The analysis looks for known problems in the code: it cannot run the modules. A module without problems found should still be tested in a copy of the shop.':
        'El análisis busca problemas conocidos en el código: no puede ejecutar los módulos. Un módulo sin problemas detectados también conviene probarlo en una copia de la tienda.',
    'Ready to migrate?': '¿Listo para migrar?',
    'Our guide explains step by step how to move to PrestaShop 9 without losing products, customers or orders, and what to do with each problem in this report.':
        'Nuestra guía explica paso a paso cómo pasar a PrestaShop 9 sin perder productos, clientes ni pedidos, y qué hacer con cada problema de este informe.',
    'We recommend Factoría Digital.': 'Recomendamos Factoría Digital.',
    'Hosting specialised in PrestaShop, with servers in Spain optimised for PrestaShop and automatic backups. It is the team we trust to migrate shops to PrestaShop 9.':
        'Hosting especializado en PrestaShop, con servidores en España optimizados para PrestaShop y copias de seguridad automáticas. Es el equipo en el que confiamos para migrar tiendas a PrestaShop 9.',
    'Read the migration guide': 'Leer la guía de migración',
    'Factoría Digital (affiliate link)': 'Factoría Digital (enlace de afiliado)',
    'Developed by': 'Desarrollado por',
    'Ask Claude what will break': 'Pregúntale a Claude qué fallará',
    'This module adds two tools to PrestaShop MCP Server, the official PrestaShop module that connects AI assistants such as Claude to your shop. Ask your assistant «What will break if I migrate to PrestaShop 9?» or use the «Plan my migration to PrestaShop 9» prompt.':
        'Este módulo añade dos herramientas a PrestaShop MCP Server, el módulo oficial de PrestaShop que conecta asistentes de IA como Claude con tu tienda. Pregúntale a tu asistente «¿Qué fallará si migro a PrestaShop 9?» o usa la instrucción «Plan my migration to PrestaShop 9».',
    'PrestaShop MCP Server is installed: the tools are available. If your assistant does not see them, run the tool discovery in its configuration.':
        'PrestaShop MCP Server está instalado: las herramientas ya están disponibles. Si tu asistente no las ve, lanza el descubrimiento de herramientas desde su configuración.',
    'PrestaShop MCP Server is not installed. It is available in the PrestaShop Marketplace for PrestaShop 8.2 and later.':
        'PrestaShop MCP Server no está instalado. Lo encontrarás en el Marketplace de PrestaShop, para PrestaShop 8.2 y posteriores.',
    'PrestaShop 9 Compatibility Checker': 'Comprobador de compatibilidad con PrestaShop 9',
    'You must provide us with an update compatible with PrestaShop 9. If there is none, you can ask us for an alternative module to buy instead.':
        'Debe proporcionarnos una actualización compatible con PrestaShop 9. Si no la hay, nos puede consultar para darle una alternativa de compra de este módulo.',
    'PrestaShop update': 'Actualización de PrestaShop',
    'Update of your shop to PrestaShop %s': 'Actualización de su tienda a PrestaShop %s',
    'Installed PrestaShop version': 'Versión de PrestaShop instalada',
    'Proposed version': 'Versión propuesta',
    'PrestaShop %s (latest version available)': 'PrestaShop %s (última versión disponible)',
    'Current theme': 'Tema actual',
    'Analysis date': 'Fecha del análisis',
    'We have analysed your shop, which runs PrestaShop {current}. We propose updating it to PrestaShop {latest}, the latest version available. Below you will find how we work and the modules you need to provide us.':
        'Hemos analizado su tienda, que funciona con PrestaShop {current}. Le proponemos actualizarla a PrestaShop {latest}, la última versión disponible. A continuación le explicamos cómo trabajamos y qué módulos nos debe proporcionar.',
    'The budget for the update is: ________ €': 'El presupuesto de la actualización es de: ________ €',
    'How we work': 'Forma de trabajo',
    'We work in a development environment, a separate copy of the shop, so the current shop is not affected or interrupted and keeps selling as usual.':
        'Trabajamos en un entorno de desarrollo, una copia aparte de la tienda, para no perjudicar ni obstaculizar el funcionamiento de la tienda actual, que sigue vendiendo con normalidad.',
    'The work takes about one month from the acceptance of the budget.':
        'El plazo es de un mes aproximadamente desde la aceptación del presupuesto.',
    'The move to production is done once all the necessary tests have been carried out.':
        'El paso a producción se realiza una vez hechas todas las pruebas necesarias.',
    'On the day of the switch, the shop in production is stopped for about one hour to copy the latest data (orders, customers, stock, etc.) and move to production.':
        'El día del cambio, la tienda en producción queda parada durante una hora aproximadamente para copiar los últimos datos (pedidos, clientes, stock, etc.) y pasar a producción.',
    'Theme': 'Tema',
    'Your shop uses the theme «{theme}». We will install the latest version of the Warehouse theme to replace it, adapting it to the current style of your shop.':
        'Su tienda usa el tema «{theme}». Instalaremos la última versión del tema Warehouse para sustituirlo, adaptándolo al estilo actual de la tienda.',
    'Your shop already uses the Warehouse theme. We will update it to its latest version compatible with PrestaShop {latest}.':
        'Su tienda ya usa el tema Warehouse. Lo actualizaremos a su última versión compatible con PrestaShop {latest}.',
    'Modules the client must provide us': 'Módulos que nos debe proporcionar el cliente',
    'The {count} modules of the current theme will not be used because they will be replaced by the modules of the Warehouse theme we will install, so they are not in the module list.':
        'Los {count} módulos propios del tema actual no se usarán porque serán sustituidos por los módulos propios del tema Warehouse que instalaremos, por eso no aparecen en la lista de módulos.',
    'The {count} modules of the Warehouse theme will be updated together with it, so they are not in the module list.':
        'Los {count} módulos propios del tema Warehouse se actualizarán junto con él, por eso no aparecen en la lista de módulos.',
    'Client note: modules of the theme when it is already Warehouse': 'Nota para el cliente: módulos del tema cuando ya es Warehouse',
    'No installed module has known problems with PrestaShop 9.': 'Ningún módulo instalado tiene problemas conocidos con PrestaShop 9.',
    'The other {count} installed modules have no known problems or belong to the PrestaShop core, so they will be updated or replaced by the version of the current branch.':
        'Los otros {count} módulos instalados no tienen problemas conocidos o pertenecen al core de PrestaShop, por tanto serán actualizados o sustituidos por la versión de la rama actual.',
    'Note for the client': 'Nota para el cliente',
    'A summary ready to paste in an email or in a SupportPal ticket note: current and proposed version, budget line to fill in, how we work, theme and modules with problems.':
        'Resumen listo para pegar en un email o en una nota de ticket de SupportPal: versión actual y propuesta, línea de presupuesto para completar, forma de trabajo, tema y módulos con problemas.',
    'Copied': 'Copiado',
    'Copy for email or ticket': 'Copiar para email o ticket',
    'Copy HTML code': 'Copiar código HTML',
    'Download HTML': 'Descargar HTML',
    'HTML code': 'Código HTML',
    'Note for modules that will not work': 'Anotación para los módulos que no funcionarán',
    'Note for modules to review': 'Anotación para los módulos a revisar',
    'Note for native modules not included in PrestaShop 9': 'Anotación para los módulos nativos que PrestaShop 9 no incluye',
    'Text added to disabled modules': 'Texto que se añade a los módulos desactivados',
    'Client note: introduction': 'Nota para el cliente: introducción',
    'Client note: budget line': 'Nota para el cliente: línea de presupuesto',
    'Client note: how we work (one point per line)': 'Nota para el cliente: forma de trabajo (un punto por línea)',
    'Client note: theme is not Warehouse': 'Nota para el cliente: el tema no es Warehouse',
    'Client note: theme is already Warehouse': 'Nota para el cliente: el tema ya es Warehouse',
    'Default texts restored.': 'Se han restaurado los textos por defecto.',
    'Texts saved.': 'Textos guardados.',
    'Notes and client note texts': 'Textos de las anotaciones y de la nota para el cliente',
    'Write them as you talk to your clients. They are saved for the language %s; leave a text as it is to keep the default one.':
        'Escríbelos como hablas con tus clientes. Se guardan para el idioma %s; deja un texto como está para mantener el de por defecto.',
    'You can use {current} for the installed PrestaShop version, {latest} for the latest version available, {theme} for the current theme and {count} for the number of modules.':
        'Puedes usar {current} para la versión de PrestaShop instalada, {latest} para la última versión disponible, {theme} para el tema actual y {count} para el número de módulos.',
    'Client note: modules of the current theme': 'Nota para el cliente: módulos del tema actual (no es Warehouse)',
    'Client note: title of the module list': 'Nota para el cliente: título de la lista de módulos',
    'Client note: text after the module list': 'Nota para el cliente: texto después de la lista de módulos',
    'Technical report': 'Informe técnico',
    'Note for official free modules (PayPal, Redsys…)': 'Anotación para los módulos oficiales gratuitos (PayPal, Redsys…)',
    'Client note: title of the official free modules list': 'Nota para el cliente: título de la lista de módulos oficiales gratuitos',
    'Free module: we will review it to obtain it and configure it for the update.':
        'Módulo gratuito: revisaremos para obtenerlo y configurarlo para la actualización.',
    'Official free modules that we will review': 'Módulos oficiales gratuitos que revisaremos nosotros',
    'Official free module': 'Oficial gratuito',
    'Official free modules (technical name, one per line)': 'Módulos oficiales gratuitos (nombre técnico, uno por línea)',
    'If one of these modules will not work or must be reviewed, it gets the note for official free modules and goes to its own list in the client note, instead of being asked from the client.':
        'Si uno de estos módulos no funcionará o hay que revisarlo, lleva la anotación de los módulos oficiales gratuitos y pasa a su propia lista en la nota, en lugar de pedírselo al cliente.',
    'Theme module': 'Módulo del tema',
    'Your browser did not allow copying. Select the note and copy it with Ctrl+C or Cmd+C.':
        'El navegador no ha permitido copiar. Selecciona la nota y cópiala con Ctrl+C o Cmd+C.',
    'Edited': 'Editado',
    'Save texts': 'Guardar textos',
    'Restore default texts': 'Restaurar textos por defecto',
    'PrestaShop 9 no longer includes it. If you use it, look for an alternative module.':
        'PrestaShop 9 ya no lo incluye. Si se usa, buscar un módulo alternativo.',
    'It is disabled in the current shop: if it is no longer used, it does not need to be migrated.':
        'Está desactivado en la tienda actual: si ya no se usa, no hace falta migrarlo.',
    'Modules': 'Módulos',
    'Module': 'Módulo',
    'Version': 'Versión',
    'Result': 'Resultado',
    'Note': 'Anotación',
    'Installed modules with problems: module, version, result and note. Ready to send to your client.':
        'Módulos instalados con problemas: módulo, versión, resultado y anotación. Listo para enviar al cliente.',
    'Excel: modules with problems': 'Excel: módulos con problemas',
    'Every module in one row, with all its problems and where they are.':
        'Cada módulo en una fila, con todos sus problemas y dónde están.',
    'Full CSV': 'CSV completo',
}

SOURCES = (('buhocps9check.php', r"\$this->l\('((?:[^'\\]|\\.)*)'\)"),
           ('views/templates/admin/report.tpl', r"\{l s='((?:[^'\\]|\\.)*)'"))

lines, missing = [], []
for path, pattern in SOURCES:
    src = path.rsplit('/', 1)[-1].rsplit('.', 1)[0]
    for raw in dict.fromkeys(re.findall(pattern, open(path, encoding='utf-8').read())):
        text = raw.replace("\\'", "'")
        if text not in ES:
            missing.append(text)
            continue
        key = ('<{%s}prestashop>%s' % (MOD, src)).lower() + '_' + hashlib.md5(raw.encode('utf-8')).hexdigest()
        lines.append("$_MODULE['%s'] = '%s';" % (key, ES[text].replace('\\', '\\\\').replace("'", "\\'")))

if missing:
    sys.exit('Sin traducir:\n' + '\n'.join(missing))
open('translations/es.php', 'w', encoding='utf-8').write(
    '<?php\n\nglobal $_MODULE;\n$_MODULE = array();\n' + '\n'.join(sorted(lines)) + '\n')
print(len(lines), 'textos')
