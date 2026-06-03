(function() {
  function init($) {
    function formatPrice(amount) {
      return 'Rs ' + Number(amount || 0).toLocaleString(undefined, {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
      });
    }

    function showCartToast(message, type) {
      var $toast = $('#aaToast');

      if (!$toast.length) {
        $toast = $('<div id="aaToast" class="aa-toast" role="status" aria-live="polite"></div>');
        $('body').append($toast);
      }

      $toast.removeClass('success error').addClass(type || 'success').text(message).addClass('show');
      window.clearTimeout($toast.data('timer'));
      $toast.data('timer', window.setTimeout(function() {
        $toast.removeClass('show');
      }, 2200));
    }

    function setBusy($item, busy) {
      $item.toggleClass('aa-cart-busy', busy);
      $item.attr('aria-busy', busy ? 'true' : 'false');
      $item.find('button').prop('disabled', busy);
    }

    function updateSummary(totals) {
      if (!totals) {
        return;
      }

      $('#cartSubtotal').text(formatPrice(totals.subtotal));
      $('#cartTax').text(formatPrice(totals.tax));
      $('#cartShipping').text(formatPrice(totals.shipping));
      $('#cartTotal').text(formatPrice(totals.total));
    }

    function showEmptyBagIfNeeded(count) {
      if (Number(count) > 0) {
        return;
      }

      window.location.reload();
    }

    $(function() {
      $('.update-qty').on('click', function() {
        var $button = $(this);
        var $item = $button.closest('[data-cart-key]');
        var $qty = $item.find('.qty-display');
        var $lineTotal = $item.find('.line-total');
        var unitPrice = Number($lineTotal.data('unit-price')) || 0;
        var currentQty = parseInt($qty.text(), 10) || 1;
        var newQty = $button.data('action') === 'increase' ? currentQty + 1 : Math.max(1, currentQty - 1);

        if (newQty === currentQty) {
          return;
        }

        setBusy($item, true);

        $.ajax({
          url: '/ajax/update-cart.php',
          method: 'POST',
          dataType: 'json',
          data: {
            csrf_token: $item.data('csrf-token'),
            cart_key: $button.data('cart-key'),
            quantity: newQty
          }
        })
          .done(function(data) {
            if (!data.success) {
              showCartToast(data.message || 'Could not update quantity.', 'error');
              return;
            }

            $qty.text(newQty).addClass('aa-qty-updated');
            $lineTotal.text(formatPrice(unitPrice * newQty));
            updateSummary(data.totals);

            if (window.updateCartCount) {
              window.updateCartCount(data.cart_count);
            }

            showCartToast('Bag updated.', 'success');
          })
          .fail(function() {
            showCartToast('Could not update the bag right now.', 'error');
          })
          .always(function() {
            setBusy($item, false);
          });
      });

      $('.remove-item').on('click', function() {
        var $button = $(this);
        var $item = $button.closest('[data-cart-key]');

        setBusy($item, true);

        $.ajax({
          url: '/ajax/remove-from-cart.php',
          method: 'POST',
          dataType: 'json',
          data: {
            csrf_token: $item.data('csrf-token'),
            cart_key: $button.data('cart-key')
          }
        })
          .done(function(data) {
            if (!data.success) {
              showCartToast(data.message || 'Could not remove item.', 'error');
              return;
            }

            if (window.updateCartCount) {
              window.updateCartCount(data.cart_count);
            }

            updateSummary(data.totals);
            showCartToast('Removed from bag.', 'success');

            $item.slideUp(220, function() {
              $(this).remove();
              showEmptyBagIfNeeded(data.cart_count);
            });
          })
          .fail(function() {
            showCartToast('Could not remove the item right now.', 'error');
          })
          .always(function() {
            setBusy($item, false);
          });
      });
    });
  }

  if (window.jQuery) {
    init(window.jQuery);
    return;
  }

  document.addEventListener('DOMContentLoaded', function() {
    if (window.jQuery) {
      init(window.jQuery);
    }
  });
})();
