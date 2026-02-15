/* ====================================
   PROPERTIES TILES AJAX
======================================= */
(function ($) {
  $(function () {
    if (typeof propertyAjax === 'undefined' || !propertyAjax.ajax_url) {
      return;
    }

    $('.bhw-properties-wrapper').each(function () {
      var $wrapper = $(this);
      var $grid = $wrapper.find('.properties-grid').first();
      var $button = $wrapper.find('.load-more-btn').first();
      var $container = $wrapper.find('.load-more-container').first();

      if (!$grid.length || !$button.length) {
        return;
      }

      var page = 2;
      var defaultPerLoad = parseInt($wrapper.data('posts-per-view'), 10) || 6;
      var desktopPerLoad = parseInt($wrapper.data('posts-per-view-desktop'), 10) || defaultPerLoad;
      var mobilePerLoad = parseInt($wrapper.data('posts-per-view-mobile'), 10) || desktopPerLoad;
      var mobileBreakpoint = parseInt($wrapper.data('mobile-breakpoint'), 10) || 768;
      var isMobileViewport = window.matchMedia('(max-width: ' + mobileBreakpoint + 'px)').matches;
      var postsPerLoad = isMobileViewport ? mobilePerLoad : desktopPerLoad;
      var group = ($wrapper.data('group') || '').toString();
      var orderby = ($wrapper.data('orderby') || 'alpha').toString();

      $button.on('click', function () {
        $button.prop('disabled', true).text('Loading...');

        $.ajax({
          url: propertyAjax.ajax_url,
          type: 'POST',
          data: {
            action: 'load_more_properties',
            page: page,
            posts_per_load: postsPerLoad,
            group: group,
            orderby: orderby,
            nonce: propertyAjax.nonce
          },
          success: function (response) {
            if (response && response.success && response.data) {
              var html = response.data.html ? response.data.html : '';
              var hasMore = !!response.data.has_more;

              if (html) {
                $grid.append(html);
                page++;
              }

              if (hasMore) {
                $button.prop('disabled', false).text('Show More Properties');
              } else {
                $container.remove();
              }
            } else {
              $button.prop('disabled', false).text('Show More Properties');
            }
          },
          error: function () {
            $button.prop('disabled', false).text('Show More Properties');
          }
        });
      });
    });
  });
})(jQuery);

