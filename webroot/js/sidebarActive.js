$(document).ready(function () {
    // Get current URL
    var currentUrl = window.location.pathname + window.location.search;

    // Remove active class from all navigation items
    $('.navigation-main li').removeClass('active');

    // Find and highlight matching menu item
    $('.navigation-main a').each(function () {
        var linkUrl = $(this).attr('href');

        if (linkUrl && currentUrl.indexOf(linkUrl) !== -1) {
            // Highlight current item
            $(this).parent('li').addClass('active');

            // Highlight and expand parent items (for nested menus)
            $(this).parents('li').each(function () {
                $(this).addClass('active');
                $(this).children('ul').show();
            });
        }
    });

    // Handle exact matches to avoid partial matches
    $('.navigation-main a').each(function () {
        var linkUrl = $(this).attr('href');
        if (linkUrl && currentUrl === linkUrl) {
            $('.navigation-main li').removeClass('active');
            $(this).parent('li').addClass('active');
            $(this).parents('li').addClass('active');
            return false;
        }
    });
});