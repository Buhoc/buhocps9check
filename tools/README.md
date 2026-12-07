# Herramientas para regenerar data/ps9.php

No van en el zip del módulo.

1. Descomprime PrestaShop 1.6.1.24, 1.7.8.11 y 9.2.1 (o la versión 9 más
   reciente) en una carpeta de trabajo: `src16/prestashop`, `src17/ps`, `src9/ps`.
2. Con PHP 8.1 o superior:

   ```bash
   php tools/ps9diff.php <trabajo>/src16/prestashop <trabajo>/src9/ps > <trabajo>/diff16.json
   php tools/ps9diff.php <trabajo>/src17/ps <trabajo>/src9/ps > <trabajo>/diff17.json
   python3 tools/gendata.py data/ps9.php <trabajo>
   ```

3. `python3 tools/i18n.py` regenera `translations/es.php` desde los textos del
   módulo. Falla si encuentra un texto sin traducir.
