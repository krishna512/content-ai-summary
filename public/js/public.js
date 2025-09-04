
if (typeof contaisuAiSummaryData !== 'undefined') {
    jQuery(document).ready(function ($) {
        $('#regenerate-ai-summary').on('click', function (e) {
            e.preventDefault();
            var $button = $(this);
            $button.prop('disabled', true);
            $('.spinner').addClass('is-active');
            $.ajax({
                url: contaisuAiSummaryData.ajaxurl,
                type: 'POST',
                data: {
                    action: 'contaisu_regenerate_summary',
                    post_id: contaisuAiSummaryData.post_id,
                    security: contaisuAiSummaryData.nonce
                },
                success: function (response) {
                    $('.spinner').removeClass('is-active');
                    $button.prop('disabled', false);
                    if (response.success) {
                        $('#ai-summary-content').html(response.data.summary).find('.no-summary').remove();
                    } else {
                        alert('Error: ' + response.data);
                    }
                },
                error: function (xhr) {
                    $('.spinner').removeClass('is-active');
                    $button.prop('disabled', false);
                    alert('Error: ' + (xhr.responseJSON?.data || 'Unknown error'));
                }
            });
        });
    });
}