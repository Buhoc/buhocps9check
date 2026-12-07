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
