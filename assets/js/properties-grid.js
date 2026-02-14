/* ====================================
   PROPERTIES TILES AJAX
======================================= */
(function ($) {
  $(function () {
    if (!$('#properties-grid').length || !$('#load-more-btn').length) {
      return;
    }

    var page = 2; // Page 1 is already rendered by the shortcode.
    var postsPerLoad = parseInt($('#properties-grid').data('posts-per-view'), 10) || 6;

    $('#load-more-btn').on('click', function () {
      var $button = $(this);

      if (typeof propertyAjax === 'undefined' || !propertyAjax.ajax_url) {
        console.error('propertyAjax is not defined.');
        return;
      }

      $button.prop('disabled', true).text('Loading...');

      $.ajax({
        url: propertyAjax.ajax_url,
        type: 'POST',
        data: {
          action: 'load_more_properties',
          page: page,
          posts_per_load: postsPerLoad,
          nonce: propertyAjax.nonce
        },
        success: function (response) {
          if (response && response.success && response.data && response.data.length > 0) {
            response.data.forEach(function (property) {
              var img = property.image ? property.image : '';
              var cross = property.cross_streets ? property.cross_streets : '';
              var units = property.units_buildings ? property.units_buildings : '';

              var newTile =
                '<div class="property-tile">' +
                  '<div class="image-wrapper">' +
                    '<img src="' + img + '" alt="Property Image">' +
                  '</div>' +
                  '<div class="cross-street-wrapper">' +
                    '<span class="cross-text">Cross Streets:</span>' +
                    '<span class="cross-street">' + cross + '</span>' +
                  '</div>' +
                  '<span class="units-buildings">' + units + '</span>' +
                '</div>';

              $('#properties-grid').append(newTile);
            });

            page++;
            $button.prop('disabled', false).text('Show More Properties');
          } else {
            $button.text('No More Properties').prop('disabled', true);
          }
        },
        error: function () {
          alert('Error loading more properties.');
          $button.prop('disabled', false).text('Show More Properties');
        }
      });
    });
  });
})(jQuery);
