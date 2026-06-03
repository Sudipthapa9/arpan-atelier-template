(function($) {
  function setViewportState() {
    var width = window.innerWidth || document.documentElement.clientWidth;
    document.documentElement.classList.toggle('aa-mobile-viewport', width < 768);
    document.documentElement.classList.toggle('aa-tablet-viewport', width >= 768 && width < 1100);
    document.documentElement.classList.toggle('aa-desktop-viewport', width >= 1100);
  }

  function showToast(message, type) {
    var $toast = $('#aaToast');
    var isError = type === 'error';

    if (!$toast.length) {
      $toast = $('<div id="aaToast" class="aa-toast" role="status" aria-live="polite"></div>');
      $('body').append($toast);
    }

    $toast.attr({
      role: isError ? 'alert' : 'status',
      'aria-live': isError ? 'assertive' : 'polite'
    });

    $toast
      .removeClass('success error')
      .addClass(type || 'success')
      .text(message)
      .addClass('show');

    window.clearTimeout($toast.data('timer'));
    $toast.data('timer', window.setTimeout(function() {
      $toast.removeClass('show');
    }, 2400));
  }

  function updateCartCount(count) {
    var $count = $('#cartCount');
    var $cartButton = $('#cartButton');
    var itemLabel = Number(count) === 1 ? 'item' : 'items';

    if (!$count.length) {
      return;
    }

    $count
      .text(count)
      .addClass('aa-cart-count-pulse');

    $cartButton.attr('aria-label', 'Shopping bag with ' + count + ' ' + itemLabel);

    window.setTimeout(function() {
      $count.removeClass('aa-cart-count-pulse');
    }, 450);
  }

  window.updateCartCount = updateCartCount;

  if (!$) {
    document.addEventListener('DOMContentLoaded', setViewportState);
    window.addEventListener('resize', setViewportState);
    return;
  }

  $(function() {
    var resizeTimer;
    setViewportState();

    $(window).on('resize', function() {
      window.clearTimeout(resizeTimer);
      resizeTimer = window.setTimeout(setViewportState, 120);
    });

    $('#mobileMenuButton').on('click', function() {
      var $menu = $('#mobileMenu');
      var isOpen = $menu.hasClass('is-open');
      $menu.toggleClass('is-open', !isOpen);
      $menu.prop('hidden', isOpen);
      $(this).attr('aria-expanded', isOpen ? 'false' : 'true');
    });

    $('#mobileMenu a').on('click', function() {
      $('#mobileMenu').removeClass('is-open').prop('hidden', true);
      $('#mobileMenuButton').attr('aria-expanded', 'false');
    });

  $('[data-autosubmit]').on('change', function() {
    if (this.form) {
      this.form.setAttribute('aria-busy', 'true');
      this.form.classList.add('aa-is-busy');
      this.form.submit();
    }
  });

  $('[data-confirm]').on('submit', function(event) {
    var message = $(this).data('confirm') || 'Are you sure?';
    if (!window.confirm(message)) {
      event.preventDefault();
    }
  });

    $('#newsletterForm').on('submit', function(e) {
      e.preventDefault();

      var $form = $(this);
      var $email = $('#emailInput');
      var $button = $form.find('button[type="submit"]');
      var $status = $('#newsletterFormStatus');
      var originalText = $button.text();

      $form.attr('aria-busy', 'true').addClass('aa-is-busy');
      $button.prop('disabled', true).html('<span class="aa-loading-text">Joining</span>');
      $status.removeClass('error success').attr('role', 'status').text('Joining the private list.');

      $.ajax({
        url: '/ajax/newsletter.php',
        method: 'POST',
        dataType: 'json',
        data: $form.serialize()
      })
        .done(function(data) {
          if (data.success) {
            $email.val('');
            $status.addClass('success').text(data.message || 'Joined the private list.');
            showToast(data.message || 'Joined the private list.', 'success');
          } else {
            $status.addClass('error').text(data.message || 'Please try again.');
            showToast(data.message || 'Please try again.', 'error');
          }
        })
        .fail(function() {
          $status.addClass('error').text('Could not join right now.');
          showToast('Could not join right now.', 'error');
        })
        .always(function() {
          $form.removeAttr('aria-busy').removeClass('aa-is-busy');
          $button.prop('disabled', false).text(originalText);
        });
    });

    $('#contactForm').on('submit', function(e) {
      e.preventDefault();

      var $form = $(this);
      var $button = $form.find('button[type="submit"]');
      var $status = $('#contactFormStatus');
      var originalText = $button.text();

      $form.attr('aria-busy', 'true').addClass('aa-is-busy');
      $button.prop('disabled', true).html('<span class="aa-loading-text">Sending</span>');
      $status.removeClass('error success').attr('role', 'status').text('Sending your message.');

      $.ajax({
        url: '/ajax/contact.php',
        method: 'POST',
        dataType: 'json',
        data: $form.serialize()
      })
        .done(function(data) {
          $status
            .addClass(data.success ? 'success' : 'error')
            .text(data.message || (data.success ? 'Message sent.' : 'Please try again.'));

          showToast(data.message || (data.success ? 'Message sent.' : 'Please try again.'), data.success ? 'success' : 'error');

          if (data.success) {
            $form[0].reset();
          }
        })
        .fail(function() {
          $status.addClass('error').text('Could not send your message right now.');
          showToast('Could not send your message right now.', 'error');
        })
        .always(function() {
          $form.removeAttr('aria-busy').removeClass('aa-is-busy');
          $button.prop('disabled', false).text(originalText);
        });
    });

    $('a[href^="#"]').on('click', function(e) {
      var href = $(this).attr('href');
      var $target;

      if (!href || href === '#' || href.length <= 1) {
        return;
      }

      $target = $(href);
      if (!$target.length) {
        return;
      }

      e.preventDefault();
      $('html, body').animate({
        scrollTop: $target.offset().top - 72
      }, 550);
    });
  });
})(window.jQuery);
