/**
 * Buhoc PrestaShop 9 Compatibility Checker: filtro de la tabla de módulos (ES5, sin dependencias).
 *
 * @author    Buhoc <https://www.buhoc.com>
 * @copyright Buhoc
 * @license   MIT
 */
(function () {
  function init() {
    var root = document.querySelector('.bpc');
    if (!root) {
      return;
    }
    var buttons = root.querySelectorAll('[data-bpc-filter]');
    var rows = root.querySelectorAll('.bpc-modules tbody tr');
    var empty = root.querySelector('.bpc-empty');

    function apply(filter) {
      var shown = 0;
      for (var i = 0; i < rows.length; i++) {
        var row = rows[i];
        var visible = filter === 'all'
          || (filter === 'installed' && row.getAttribute('data-installed') === '1')
          || (filter === 'problems' && row.getAttribute('data-installed') === '1' && row.getAttribute('data-problem') === '1');
        row.className = visible ? '' : 'bpc-hidden';
        if (visible) {
          shown++;
        }
      }
      for (var j = 0; j < buttons.length; j++) {
        var on = buttons[j].getAttribute('data-bpc-filter') === filter;
        buttons[j].className = 'btn btn-default' + (on ? ' active' : '');
      }
      if (empty) {
        empty.hidden = shown > 0;
      }
    }

    for (var k = 0; k < buttons.length; k++) {
      buttons[k].onclick = function () {
        apply(this.getAttribute('data-bpc-filter'));
      };
    }
    if (buttons.length) {
      apply('problems');
    }

    // Pestañas: informe técnico y nota para el cliente.
    var tabs = root.querySelectorAll('[data-bpc-tab]');
    var panes = root.querySelectorAll('[data-bpc-pane]');
    for (var t = 0; t < tabs.length; t++) {
      tabs[t].onclick = function () {
        var name = this.getAttribute('data-bpc-tab');
        for (var a = 0; a < tabs.length; a++) {
          tabs[a].className = 'bpc-tab' + (tabs[a].getAttribute('data-bpc-tab') === name ? ' active' : '');
        }
        for (var b = 0; b < panes.length; b++) {
          panes[b].hidden = panes[b].getAttribute('data-bpc-pane') !== name;
        }
      };
    }

    // Nota para el cliente: copia con formato (email, SupportPal) o el código HTML.
    var preview = root.querySelector('.bpc-note-preview');
    var code = root.querySelector('.bpc-note-code');
    var copyButtons = root.querySelectorAll('[data-bpc-copy]');

    function done(button) {
      if (button.getAttribute('data-label') === null) {
        button.setAttribute('data-label', button.innerHTML);
      }
      button.innerHTML = button.getAttribute('data-done');
      setTimeout(function () {
        button.innerHTML = button.getAttribute('data-label');
      }, 2000);
    }

    // Copia con execCommand: funciona en cualquier navegador y sin permisos, también fuera de HTTPS.
    function copyNode(node) {
      var selection = window.getSelection();
      var range = document.createRange();
      range.selectNodeContents(node);
      selection.removeAllRanges();
      selection.addRange(range);
      var ok = false;
      try {
        ok = document.execCommand('copy');
      } catch (err) {
        ok = false;
      }
      selection.removeAllRanges();
      return ok;
    }

    function copyText(text) {
      var area = document.createElement('textarea');
      area.value = text;
      area.setAttribute('readonly', '');
      area.style.position = 'fixed';
      area.style.top = '0';
      area.style.left = '-9999px';
      document.body.appendChild(area);
      area.select();
      var ok = false;
      try {
        ok = document.execCommand('copy');
      } catch (err) {
        ok = false;
      }
      document.body.removeChild(area);
      return ok;
    }

    function copyWithApi(button, rich) {
      if (!navigator.clipboard || !window.isSecureContext) {
        return false;
      }
      var promise;
      if (rich && window.ClipboardItem) {
        promise = navigator.clipboard.write([new window.ClipboardItem({
          'text/html': new Blob([code.value], { type: 'text/html' }),
          'text/plain': new Blob([preview.innerText], { type: 'text/plain' })
        })]);
      } else if (!rich) {
        promise = navigator.clipboard.writeText(code.value);
      } else {
        return false;
      }
      promise.then(function () {
        done(button);
      }, function () {
        window.alert(button.getAttribute('data-fail'));
      });
      return true;
    }

    for (var c = 0; c < copyButtons.length; c++) {
      copyButtons[c].onclick = function (event) {
        if (event) {
          event.preventDefault();
        }
        var button = this;
        if (!preview || !code) {
          return;
        }
        var rich = button.getAttribute('data-bpc-copy') === 'rich';
        // Primero la copia clásica, que conserva el formato al copiar la vista previa.
        if (rich ? copyNode(preview) : copyText(code.value)) {
          done(button);
        } else if (!copyWithApi(button, rich)) {
          window.alert(button.getAttribute('data-fail'));
        }
      };
    }

    var scan = root.querySelector('.bpc-scan');
    if (scan) {
      scan.form.onsubmit = function (e) {
        var target = e && e.submitter ? e.submitter : null;
        if (!target || target === scan) {
          scan.className += ' disabled';
          scan.innerHTML = scan.getAttribute('data-busy') || scan.innerHTML;
        }
      };
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
