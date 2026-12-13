(function ($) {
  'use strict';
  $(function () {
    // Confirm before irreversible actions (reversals, approvals, exits)
    $(document).on('submit', 'form[data-confirm]', function (e) {
      if (!window.confirm($(this).data('confirm'))) {
        e.preventDefault();
      }
    });

    // Reversals ask for a reason, stored in the form's hidden "reason" input
    $(document).on('submit', 'form[data-prompt]', function (e) {
      var reason = window.prompt($(this).data('prompt'));
      if (!reason) {
        e.preventDefault();
        return;
      }
      $(this).find('input[name=reason]').val(reason);
    });

    /* ------------------------------------------------------------------
     * Modal loader: links with data-modal open their page in #app-modal.
     * Forms inside the modal are posted with AJAX; the server answers with
     * the page HTML or {redirect: url}.
     * ------------------------------------------------------------------ */
    /**
     * The template hides the real checkbox and draws it with <i class="input-helper">,
     * which must come directly after the <input> (CSS: input + .input-helper).
     * template.js appends it at the end of the label, so any icon or text element in
     * between hides the box. Put one helper right after each input.
     */
    function fixCheckboxes($scope) {
      $scope.find('.form-check label input[type=checkbox], .form-check label input[type=radio]').each(function () {
        var $input = $(this);
        var $helper = $input.siblings('.input-helper');
        if (!$helper.length) {
          $helper = $('<i class="input-helper"></i>');
        }
        $helper.slice(1).remove();
        $helper.first().insertAfter($input);
      });
    }
    fixCheckboxes($(document));

    var $modal = $('#app-modal');
    var $body = $modal.find('.modal-body');
    var modalUrl = null;
    var modalSize = 'lg';
    var changed = false;

    // the page an address points to: its path, plus ?url= when pretty links are off (/cbo/?url=members)
    function pathOf(url) {
      var a = document.createElement('a');
      a.href = url;
      var route = (a.search.match(/[?&]url=([^&]*)/) || [])[1];
      return a.pathname.replace(/^\/?/, '/') + (route ? '?url=' + decodeURIComponent(route) : '');
    }

    function isDetailPage(url) {
      return /\/show\//.test(pathOf(url));
    }

    function setSize(size) {
      modalSize = size === 'xl' ? 'xl' : 'lg';
      $modal.find('.modal-dialog').removeClass('modal-lg modal-xl').addClass('modal-' + modalSize);
    }

    function render(html) {
      $body.html(html);
      var $meta = $body.find('.modal-meta');
      $modal.find('.modal-title').text($meta.data('title') || '');
      $modal.find('.modal-subtitle').text($meta.data('subtitle') || '');
      fixCheckboxes($body);
      recalc();
      $body.scrollTop(0);
      $modal.scrollTop(0);
    }

    function showError(xhr) {
      $body.html('<div class="alert alert-danger mb-0">Could not load this page (' + (xhr.status || 'network error') + ').</div>'
        + (xhr.responseText && xhr.status >= 500 ? '<pre class="small mt-3">' + $('<div>').text(xhr.responseText).html() + '</pre>' : ''));
    }

    /** Server responses: JSON {redirect} or page HTML */
    function handle(data, xhr) {
      var type = xhr.getResponseHeader('Content-Type') || '';
      if (type.indexOf('application/json') !== -1) {
        var json = typeof data === 'string' ? JSON.parse(data) : data;
        var target = json.redirect;
        // stay in the modal when returning to the same form (errors, "save & add another"),
        // opening a detail page, or when the server asks for a follow-up step in the modal
        if (modalUrl && (json.modal || pathOf(target) === pathOf(modalUrl) || isDetailPage(target))) {
          load(target, isDetailPage(target) ? 'xl' : modalSize);
        } else {
          changed = false;
          window.location.href = target;
        }
        return;
      }
      render(data);
    }

    function load(url, size) {
      modalUrl = url;
      setSize(size);
      $modal.find('.modal-title').text('Loading...');
      $modal.find('.modal-subtitle').text('');
      $body.html('<div class="text-center text-muted py-5">Loading...</div>');
      if (!$modal.hasClass('show')) {
        $modal.modal('show');
      }
      $.ajax({ url: url, dataType: 'text' })
        .done(function (data, status, xhr) { handle(data, xhr); })
        .fail(showError);
    }

    $(document).on('click', 'a[data-modal]', function (e) {
      if (e.ctrlKey || e.metaKey || e.shiftKey) {
        return; // let the user open it in a new tab as a full page
      }
      e.preventDefault();
      load(this.href, $(this).data('modal') || 'lg');
    });

    // Bound after the confirm/prompt handlers so they can cancel the submit first
    $(document).on('submit', '#app-modal form', function (e) {
      if (e.isDefaultPrevented() || (this.getAttribute('method') || 'get').toLowerCase() !== 'post') {
        return;
      }
      e.preventDefault();
      var form = this;
      var data = new FormData(form);
      var submitter = e.originalEvent && e.originalEvent.submitter;
      if (submitter && submitter.name) {
        data.append(submitter.name, submitter.value);
      }
      changed = true;
      $(form).find('button, input[type=submit]').prop('disabled', true);
      $.ajax({ url: form.action, type: 'POST', data: data, processData: false, contentType: false, dataType: 'text' })
        .done(function (resp, status, xhr) { handle(resp, xhr); })
        .fail(function (xhr) {
          $(form).find('button, input[type=submit]').prop('disabled', false);
          showError(xhr);
        });
    });

    // Refresh the page underneath when something was saved from the modal
    $modal.on('hidden.bs.modal', function () {
      $body.empty();
      modalUrl = null;
      if (changed) {
        window.location.reload();
      }
    });

    /* ------------------------------------------------------------------
     * Item rows (purchase / sale forms)
     * ------------------------------------------------------------------ */
    $(document).on('click', '[data-add-row]', function () {
      var $tbody = $($(this).data('add-row'));
      var $row = $tbody.find('tr.item-row').first().clone();
      $row.find('input').val('');
      $row.find('select').prop('selectedIndex', 0);
      $tbody.append($row);
      recalc();
    });
    $(document).on('click', '.remove-row', function () {
      var $tbody = $(this).closest('tbody');
      if ($tbody.find('tr.item-row').length > 1) {
        $(this).closest('tr').remove();
        recalc();
      }
    });

    // Fill selling price from the product's default price
    $(document).on('change', 'select.product-select', function () {
      var price = $(this).find(':selected').data('price');
      var $price = $(this).closest('tr').find('.price-input');
      if (price !== undefined && $price.length && !$price.val()) {
        $price.val(price);
      }
      recalc();
    });

    $(document).on('input change', '.qty-input, .price-input, .extra-cost, .pay-input', recalc);

    function num(v) {
      var n = parseFloat(v);
      return isNaN(n) ? 0 : n;
    }

    function fmt(n) {
      return n.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function recalc() {
      var total = 0;
      $('tr.item-row').each(function () {
        var line = num($(this).find('.qty-input').val()) * num($(this).find('.price-input').val());
        $(this).find('.line-total').text(fmt(line));
        total += line;
      });
      $('#items-total').text(fmt(total));

      var extra = 0;
      $('.extra-cost').each(function () { extra += num($(this).val()); });
      $('#landed-total').text(fmt(total + extra));

      if ($('.pay-input').length) {
        var paid = 0;
        $('.pay-input').each(function () { paid += num($(this).val()); });
        var diff = total - paid;
        $('#paid-total').text(fmt(paid));
        $('#unreconciled')
          .text(fmt(diff))
          .toggleClass('text-danger', Math.abs(diff) > 0.004)
          .toggleClass('text-success', Math.abs(diff) <= 0.004);
      }
    }
    recalc();
  });
})(jQuery);
