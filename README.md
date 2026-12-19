# Buhoc PrestaShop 9 Compatibility Checker · Módulo gratuito para PrestaShop

¿Qué fallará al pasar tu tienda a **PrestaShop 9**? Este módulo se instala en
tu tienda **actual** (PrestaShop **1.6, 1.7, 8 o 9**) y revisa el código de cada
módulo, el tema, los overrides y el servidor. En un minuto tienes la lista de lo
que hay que actualizar, sustituir o revisar antes de migrar.

**Solo lee:** no cambia nada en la tienda.

Módulo gratuito y de código abierto (licencia MIT) de [Buhoc](https://www.buhoc.com).

📄 **Guía en PDF dentro del módulo** (español e inglés): `docs/readme_es.pdf` y `docs/readme_en.pdf`, enlazadas desde el pie de la configuración.

📖 **Guía completa, instalación paso a paso y preguntas frecuentes:** [www.buhoc.com/comprobar-compatibilidad-prestashop-9/](https://www.buhoc.com/comprobar-compatibilidad-prestashop-9/)

🚚 **Guía para migrar a PrestaShop 9:** [www.buhoc.com/migrar-prestashop-9/](https://www.buhoc.com/migrar-prestashop-9/)

## Demostración en vídeo

[![Comprobar la compatibilidad con PrestaShop 9](https://www.buhoc.com/wp-content/uploads/2026/12/miniatura-ps9check.jpg)](https://www.buhoc.com/videos-prestashop/comprobar-compatibilidad-prestashop-9/)

[Ver cómo revisar módulos, servidor y overrides antes de migrar en 1 min 24 s](https://www.buhoc.com/videos-prestashop/comprobar-compatibilidad-prestashop-9/)

## Qué comprueba

**Módulos** (lee su código, no los ejecuta):

- Compatibilidad declarada: si el módulo dice que solo llega a 1.7 u 8,
  PrestaShop 9 no lo instalará.
- Llamadas a **métodos y clases que ya no existen** en PrestaShop 9, como
  `Tools::jsonEncode`, `Tools::displayPrice` o `addJquery`.
- **Hooks que PrestaShop 9 ya no ejecuta** (`displayHomeTab`, `displayPayment`…).
- Módulos de pago de 1.6 sin el hook `paymentOptions`.
- Funciones **eliminadas en PHP 8** (`each`, `create_function`, `mysql_*`…) y
  obsoletas (`utf8_encode`, `strftime`).
- `ObjectModel` con `__get()` sin tipos (error fatal en PrestaShop 9.2) y uso
  del servicio `twig`, privado en PrestaShop 9.
- Funciones de PHP usadas como modificadores en plantillas Smarty.
- Módulos nativos que PrestaShop 9 ya no incluye.

**Tema:** temas de 1.6 (no sirven en PrestaShop 9) y versión máxima declarada en
`theme.yml`.

**Overrides:** cada archivo de `override/`, avisando si la clase sobrescrita ya
no existe en PrestaShop 9.

**Servidor y tienda:** versión de PHP, extensiones que pide PrestaShop 9, límite
de memoria, multitienda y volumen de datos a migrar.

Cada problema indica el archivo y la línea. Los módulos que no funcionarán o hay
que revisar llevan una anotación para el cliente: debe proporcionar una
actualización compatible con PrestaShop 9 o consultar una alternativa de compra.

**Nota para el cliente:** un resumen en HTML con estilos para pegar en un email
o en una nota de ticket (SupportPal u otro). Incluye la versión instalada, la
última versión de PrestaShop (consultada en GitHub), una línea de presupuesto
para completar, la forma de trabajo (entorno de desarrollo, un mes aproximado,
paso a producción tras las pruebas con una hora de parada), el tema y los
módulos con problemas. Se copia con formato, como código HTML o se descarga.

Los módulos oficiales gratuitos (PayPal, Redsys, Stripe, Correos, Packlink…)
llevan su propia anotación y su propia lista en la nota, porque no hay que
pedírselos al cliente. La lista de esos módulos se puede editar.

La nota tiene su propia pestaña, aparte del informe técnico. No incluye los
módulos del tema actual (los que declara su theme.yml y, con Warehouse, los
módulos iqit), porque se renuevan con el tema; el informe técnico sí los muestra.

Los textos de las anotaciones y de la nota se editan en el panel, por idioma,
para escribirlos como habla cada agencia o tienda con sus clientes. Admiten
`{current}`, `{latest}` y `{theme}`, y se pueden restaurar los de por defecto.

El informe también se descarga de dos formas:

- **Excel con los módulos con problemas:** módulo, versión, resultado y
  anotación de cada módulo instalado que no funcionará, hay que revisar o ya no
  incluye PrestaShop 9. Está pensado para enviarlo al cliente.
- **CSV completo:** una fila por módulo, con todos sus problemas y su
  ubicación, además del tema y los overrides.

### Pregúntale a Claude qué se romperá

En PrestaShop **8.2 o superior** con PHP 8.1, el módulo funciona con el
servidor MCP oficial de PrestaShop
(módulo «PrestaShop MCP Server», que viene con PrestaShop 9.2). Con la tienda
conectada a Claude, puedes pedirle en lenguaje normal «¿qué fallará si paso a
PrestaShop 9?» y usará estas herramientas:

| Herramienta | Qué hace |
|---|---|
| `buhocps9check-compatibility_report` | Informe completo: servidor, tema, overrides y módulos instalados con problemas. |
| `buhocps9check-module_check` | Todos los problemas de un módulo, con archivo y línea. |
| `buhocps9check-migration_plan` (prompt) | Pide a Claude un plan de migración ordenado por prioridad. |

Son de solo lectura: Claude puede consultar el análisis, pero no cambiar nada.
Si el servidor MCP no ve las herramientas, entra en su configuración y vuelve a
detectar los módulos compatibles.

### De dónde salen los datos

Las listas de clases, métodos y hooks retirados no están escritas a mano: salen
de comparar el código de PrestaShop **1.6.1.24** y **1.7.8.11** con el de
**9.2.1**. Las herramientas están en `tools/`.

### Límites

El análisis busca problemas conocidos en el código; no puede ejecutar los
módulos. Un módulo sin problemas detectados también conviene probarlo en una
copia de la tienda antes de migrar.

## Requisitos

- PrestaShop **1.6.1 a 9.x** (probado en 1.6.1.24, 1.7.8.11 y 9.2.1).
- PHP 5.6 o superior.
- Para usarlo desde Claude: PrestaShop 8.2 o superior, PHP 8.1 y el módulo
  PrestaShop MCP Server.

## Aviso de instalación

Al instalar o actualizar, el módulo envía a buhoc.com el dominio de la tienda,
su nombre y las versiones del módulo, de PrestaShop y de PHP. Así sabemos
cuántas tiendas lo usan. No envía datos de productos, clientes ni pedidos.
Espera como mucho 3 segundos y, si no hay conexión, la instalación sigue
igual. El código está en `sendInstallNotice()`.

## Instalación

1. Descarga `buhocps9check-x.y.z.zip` desde
   [Releases](https://github.com/Buhoc/buhocps9check/releases). No uses el
   botón «Download ZIP» de GitHub: crea una carpeta con otro nombre y
   PrestaShop no reconoce el módulo.
2. En el back office, ve a **Módulos → Gestor de módulos → Subir un módulo**
   (en 1.6: **Módulos y servicios → Añadir nuevo módulo**).
3. Pulsa **Configurar** en «Buhoc Comprobador de compatibilidad con PrestaShop 9»
   y después **Analizar mi tienda**.

## Idiomas

Inglés y español incluidos.

---

## English

Install notice: on install and upgrade the module sends buhoc.com the shop domain and name and the module, PrestaShop and PHP versions, so we know how many shops use it. No product, customer or order data is sent.

**Buhoc PrestaShop 9 Compatibility Checker** is a free module you install on
your **current** shop (PrestaShop **1.6, 1.7, 8 or 9**) to find out what will
break when you move to PrestaShop 9. It is read-only.

- **Modules:** declared maximum version, calls to classes and methods removed in
  PrestaShop 9, hooks PrestaShop 9 no longer runs, 1.6 payment modules, PHP
  functions removed or deprecated in PHP 8, untyped `ObjectModel::__get()`,
  the private `twig` service, PHP functions used as Smarty modifiers, and native
  modules PrestaShop 9 no longer ships.
- **Theme:** 1.6 themes and the maximum version declared in `theme.yml`.
- **Overrides:** flags overrides of classes removed in PrestaShop 9.
- **Server:** PHP version, required extensions, memory limit, multistore and
  data volume.
- File and line for every finding, with a recommendation for modules that will break.
- A styled HTML note for the client (email or helpdesk ticket) with installed and latest PrestaShop version, budget line, way of working, theme and modules with problems. All notes and texts are editable per language.
- Excel export of the modules with problems (module, version, result, note) to share with your client, plus a full CSV with one row per module.
- **Ask Claude:** on PrestaShop 8.2+ with PHP 8.1 it works with the official
  PrestaShop MCP Server module (included with PrestaShop 9.2). It
  adds the read-only tools `buhocps9check-compatibility_report` and
  `buhocps9check-module_check`, and the prompt `buhocps9check-migration_plan`,
  so Claude can tell you what will break and draft a migration plan.

The removed classes, methods and hooks come from comparing the code of
PrestaShop 1.6.1.24 and 1.7.8.11 with 9.2.1 (see `tools/`). It reads the code
and cannot run modules, so still test them on a copy of the shop.

Install the zip from [Releases](https://github.com/Buhoc/buhocps9check/releases),
not GitHub's "Download ZIP". Works on PrestaShop 1.6.1 to 9.x with PHP 5.6+.
MIT licensed.

PDF guide in English and Spanish inside the module (`docs/readme_en.pdf`), linked from the configuration footer.

Full guide (in Spanish): https://www.buhoc.com/comprobar-compatibilidad-prestashop-9/

Migration guide (in Spanish): https://www.buhoc.com/migrar-prestashop-9/

---

Desarrollado por [Buhoc](https://www.buhoc.com) · Módulos para PrestaShop.
