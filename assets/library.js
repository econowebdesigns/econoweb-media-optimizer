(function ($) {
    'use strict';
    function run(panel, operation) {
        if (panel.data('busy')) return;
        const data = {
            action: 'ewmo_library', nonce: ewmoLibrary.nonce,
            id: panel.attr('data-id'), operation: operation,
            quality: panel.find('.ewmo-quality').val(),
            enabled: panel.find('.ewmo-enable').is(':checked') ? '1' : '0',
            profile: panel.find('.ewmo-profile').val()
        };
        panel.data('busy', true).attr('aria-busy','true');
        panel.find('button,input,select').prop('disabled', true);
        panel.find('.ewmo-message').text('Working…');
        function finish(payload) {
            if (payload && payload.html) {
                const next = $(payload.html);
                panel.replaceWith(next);
                next.find('.ewmo-message').text(payload.message || '');
            } else {
                panel.find('.ewmo-message').text('Request failed. Reopen this image or reload to verify its saved state.');
            }
        }
        $.ajax({url: ewmoLibrary.url, method:'POST', data:data, dataType:'json'})
            .done(function (response) { finish(response.data); })
            .fail(function (xhr) { finish(xhr.responseJSON && xhr.responseJSON.data); });
    }
    $(document).on('click', '.ewmo-generate', function (e) {
        e.preventDefault(); run($(this).closest('.ewmo-control'), 'generate');
    });
    $(document).on('click', '.ewmo-purge', function (e) {
        e.preventDefault();
        if (window.confirm('Remove generated WebP copies? Original media will be retained. Clear page and CDN caches afterwards.')) run($(this).closest('.ewmo-control'), 'purge');
    });
    $(document).on('change', '.ewmo-enable', function () {
        run($(this).closest('.ewmo-control'), 'delivery');
    });
    $(document).on('change', '.ewmo-profile', function () {
        const panel = $(this).closest('.ewmo-control');
        if (panel.find('.ewmo-enable').is(':checked')) run(panel, 'delivery');
    });
})(jQuery);
