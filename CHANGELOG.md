# Historial de cambios

## 1.6.4 (14 de diciembre de 2026)

- Guía de instalación y uso en PDF, en español e inglés, dentro del módulo (`docs/`) y enlazada desde el pie de la configuración.
- Pie común de los módulos Buhoc, con enlace a buhoc.com en pestaña nueva.

## 1.6.3 (12 de diciembre de 2026)

- Corregido: en PrestaShop 1.6 y 1.7 la página del módulo salía sin estilos ni
  filtros, porque esas versiones no cargan un CSS o un JS con la versión en la
  URL. Desde PrestaShop 8 se sigue añadiendo la versión.

## 1.6.2

- La cabecera de la configuración muestra la versión del módulo, como en el resto de módulos Buhoc.

## 1.6.1

- Al instalar o actualizar, el módulo avisa a Buhoc del dominio de la tienda, su nombre y las versiones del módulo, PrestaShop y PHP, para saber cuántas tiendas lo usan. Espera 3 segundos como mucho y nunca hace fallar la instalación. No envía datos de productos, clientes ni pedidos.

## 1.6.0

- Los módulos oficiales gratuitos (PayPal, Redsys, Stripe, Correos, Packlink y otros) que no funcionarán o hay que revisar llevan su propia anotación: «Módulo gratuito: revisaremos para obtenerlo y configurarlo para la actualización.»
- En la nota para el cliente van en su propia lista, «Módulos oficiales gratuitos que revisaremos nosotros», en lugar de pedírselos al cliente. En el informe técnico llevan la etiqueta «Oficial gratuito».
- La lista de módulos oficiales gratuitos se edita en la pestaña de la nota, con un nombre técnico por línea, y se puede restaurar la de por defecto.

## 1.5.1

- Nuevo texto para los módulos del tema actual: no se usarán porque los sustituirán los módulos del tema Warehouse que se instalará. Si la tienda ya usa Warehouse, la nota dice que se actualizarán junto con él. Los dos textos son editables.

## 1.5.0

- El panel se divide en dos pestañas: «Informe técnico» y «Nota para el cliente». La nota y sus textos editables tienen su propia pestaña.
- Los botones de copiar funcionan en más navegadores: primero usan la copia clásica y, si el navegador no la permite, la API del portapapeles. Si ninguna funciona, avisan.
- El CSS y el JavaScript del panel se cargan con la versión en la URL, para que el navegador no use los de una versión anterior.
- La nota para el cliente y el Excel ya no incluyen los módulos del tema actual (los de `dependencies: modules` de su theme.yml o de su tema padre, y los iqit de Warehouse), porque se renuevan con el tema. El informe técnico y el CSV los siguen mostrando, marcados como «Módulo del tema».
- Nuevos textos de la nota: «Módulos que nos debe proporcionar el cliente» y el texto final sobre los módulos sin problemas o del core de PrestaShop. Son editables, como el aviso de los módulos del tema, y admiten `{count}`.
- Al guardar los textos, el panel vuelve a analizar la tienda y abre la pestaña de la nota.

## 1.4.1

- Nuevo texto de recomendación de Factoría Digital en «¿Listo para migrar?». El enlace de afiliado sigue en su botón.

## 1.4.0

- Los textos de las anotaciones y de la nota para el cliente se editan desde el panel, en «Textos de las anotaciones y de la nota para el cliente». Se guardan por idioma y se pueden restaurar los de por defecto.
- Los textos admiten `{current}` (versión instalada), `{latest}` (última versión de PrestaShop) y `{theme}` (tema actual).
- La forma de trabajo se escribe con un punto por línea, y la línea de presupuesto completa es editable.
- Al desinstalar se borran los textos guardados.

## 1.3.0

- Nueva «Nota para el cliente» en HTML con estilos, para pegarla en un email o en una nota de ticket de SupportPal. Incluye la versión de PrestaShop instalada y la propuesta, una línea de presupuesto para completar, la forma de trabajo, el tema y los módulos con problemas. Se puede copiar con formato, copiar el código HTML o descargarla.
- La última versión estable de PrestaShop se consulta en GitHub y se guarda un día. Sin conexión se usa 9.2.1.
- Si el tema no es Warehouse, la nota explica que se instalará la última versión de Warehouse adaptada al estilo actual de la tienda.
- Nueva anotación para los módulos que no funcionarán o hay que revisar: el cliente debe proporcionar una actualización compatible o puede consultarnos una alternativa de compra.
- Al desinstalar se borra la versión guardada.

## 1.2.0

- Los módulos que no funcionarán llevan una anotación: revisar si el desarrollador tiene una actualización compatible con PrestaShop 9 y, si no, adaptarlo o sustituirlo. Los que hay que revisar o que PrestaShop 9 ya no incluye llevan la suya.
- Nueva exportación a Excel (.xlsx) de los módulos instalados con problemas, con módulo, versión, resultado y anotación, para enviarla al cliente. Se genera sin librerías, también en tiendas con PHP 5.6.
- El CSV tiene ahora una fila por módulo, con todos sus problemas y ubicaciones en la misma celda. Antes repetía el módulo en una fila por cada problema.
- La herramienta para el servidor MCP incluye la recomendación de cada módulo.

## 1.1.0

Compatible con el servidor MCP oficial de PrestaShop (PrestaShop MCP Server, en PrestaShop 8.2 o superior con PHP 8.1). Claude u otro asistente conectado a la tienda puede pedir el informe de compatibilidad (`buhocps9check-compatibility_report`), revisar un módulo concreto con archivo y línea (`buhocps9check-module_check`) y preparar un plan de migración (`buhocps9check-migration_plan`). Todo es de solo lectura. En PrestaShop 1.6, 1.7 y 8.0-8.1 el módulo funciona igual que antes.

## 1.0.0

Primera versión pública de Buhoc PrestaShop 9 Compatibility Checker: análisis de módulos, tema, overrides y servidor para PrestaShop 1.6, 1.7, 8 y 9, con exportación a CSV. Datos obtenidos comparando el código de PrestaShop 1.6.1.24 y 1.7.8.11 con el de 9.2.1.
