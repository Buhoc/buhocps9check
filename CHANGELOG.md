# Historial de cambios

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
