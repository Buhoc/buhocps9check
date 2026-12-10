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

    // Nota para el cliente: copia con formato (email, SupportPal) o el código HTML.
    var preview = root.querySelector('.bpc-note-preview');
    var code = root.querySelector('.bpc-note-code');
    var copyButtons = root.querySelectorAll('[data-bpc-copy]');

    function done(button) {
      var label = button.innerHTML;
      button.innerHTML = button.getAttribute('data-done') || label;
      setTimeout(function () {
        button.innerHTML = label;
      }, 2000);
    }

    function copySelection(node) {
      var range = document.createRange();
      range.selectNodeContents(node);
      var selection = window.getSelection();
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

    for (var c = 0; c < copyButtons.length; c++) {
      copyButtons[c].onclick = function () {
        var button = this;
        if (!preview || !code) {
          return;
        }
        if (button.getAttribute('data-bpc-copy') === 'code') {
          if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(code.value).then(function () {
              done(button);
            });
          } else {
            code.select();
            document.execCommand('copy');
            done(button);
          }
          return;
        }
        if (navigator.clipboard && window.ClipboardItem && window.isSecureContext) {
          var item = new window.ClipboardItem({
            'text/html': new Blob([code.value], { type: 'text/html' }),
            'text/plain': new Blob([preview.innerText], { type: 'text/plain' })
          });
          navigator.clipboard.write([item]).then(function () {
            done(button);
          }, function () {
            if (copySelection(preview)) {
              done(button);
            }
          });
        } else if (copySelection(preview)) {
          done(button);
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
