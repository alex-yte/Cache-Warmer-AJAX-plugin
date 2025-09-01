jQuery(document).ready(function($) {
    const urls = CacheWarmer.urls;
    let current = 0;

    // Создаем модалку
    const modal = $(`
        <div id="cache-warmer-modal">
            <div class="cwm-content">
                <h2>Прогрев кэша</h2>
                <div class="cwm-progress">
                    <div class="cwm-bar"></div>
                </div>
                <ul class="cwm-results"></ul>
                <button class="cwm-close">Закрыть</button>
            </div>
        </div>
    `).appendTo('body').hide();

    $('#wp-admin-bar-cache_warmer a').on('click', function(e) {
        e.preventDefault();
        modal.show();
        startWarming();
    });

    modal.on('click', '.cwm-close', function() {
        modal.hide();
        modal.find('.cwm-results').empty();
        modal.find('.cwm-bar').css('width', '0%');
        current = 0;
    });

    function startWarming() {
        if (current >= urls.length) return;

        const currentUrl = urls[current];
        const total = urls.length;

        $.post(CacheWarmer.ajax_url, {
            action: 'warm_cache_step',
            _ajax_nonce: CacheWarmer.nonce,
            url: currentUrl
        }, function(response) {
            const percent = Math.round(((current + 1) / total) * 100);

            if (response.success) {
                modal.find('.cwm-results').append(
                    `<li>${response.data.url} → ${response.data.status}</li>`
                );
            } else {
                modal.find('.cwm-results').append(
                    `<li>${currentUrl} → ошибка</li>`
                );
            }

            // автоскролл к последней строке
            const results = modal.find('.cwm-results');
            results.scrollTop(results[0].scrollHeight);

            current++;

            // обновляем прогресс
            modal.find('.cwm-bar').css('width', percent + '%');
            modal.find('h2').text(`Прогрев кэша: ${percent}%`);

            if (current < total) {
                startWarming();
            } else {
                modal.find('.cwm-results').append('<li><strong>Готово!</strong></li>');
                modal.find('h2').text('Прогрев кэша завершен ✅');
            }
        });
    }

});
