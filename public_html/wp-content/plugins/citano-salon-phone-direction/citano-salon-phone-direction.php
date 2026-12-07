<?php
/**
 * Plugin Name: Citano Salon Phone Direction
 * Description: Keeps salon contact numbers left-to-right alongside their Persian labels.
 * Version: 1.0.2
 */

defined( 'ABSPATH' ) || exit;

add_action( 'wp_enqueue_scripts', static function () {
    wp_register_script( 'citano-salon-phone-direction', false, array(), '1.0.2', true );
    wp_enqueue_script( 'citano-salon-phone-direction' );
    wp_add_inline_script( 'citano-salon-phone-direction', <<<'JS'
function citanoFormatSalonPhone(value) {
    const compact = value
        .replace(/[۰-۹]/g, (digit) => String(digit.charCodeAt(0) - 0x06F0))
        .replace(/[٠-٩]/g, (digit) => String(digit.charCodeAt(0) - 0x0660))
        .replace(/[(). -]/g, '');
    const parts = compact.match(/^\+98(?:(9\d{2})(\d{7})|([1-8]\d)(\d{8}))$/);
    if (!parts) {
        return value;
    }

    const [, mobilePrefix, mobileNumber, areaCode, landlineNumber] = parts;
    return '+98(' + (mobilePrefix || areaCode) + ')' + (mobileNumber || landlineNumber);
}

document.querySelectorAll('.citano-salon-design #sp-contact a[href^="tel:"]').forEach((link) => {
    for (const node of link.childNodes) {
        if (node.nodeType !== Node.TEXT_NODE) {
            continue;
        }

        const match = node.textContent.match(/^(.*?)((?:\+)?[0-9۰-۹٠-٩][0-9۰-۹٠-٩(). -]*[0-9۰-۹٠-٩])(\s*)$/u);
        if (!match) {
            continue;
        }

        const number = document.createElement('bdi');
        number.dir = 'ltr';
        number.style.whiteSpace = 'nowrap';
        number.textContent = citanoFormatSalonPhone(match[2]);
        const label = match[1].replace(/^(تلفن ثابت|موبایل)\s*$/u, '$1: ');
        node.replaceWith(label, number, match[3]);
        break;
    }
});
JS
    );
} );
