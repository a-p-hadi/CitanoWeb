<?php
defined('ABSPATH') || exit;

$cleaned = (array) ($doctor['cleaned_profile'] ?? []);
$profile_rows = static function ($records, $fields) {
    $rows = [];
    foreach ((array) $records as $record) {
        $parts = [];
        foreach ($fields as $field) {
            $value = trim((string) ($record[$field] ?? ''));
            if ($value !== '') {
                $parts[] = $value;
            }
        }
        foreach (['board' => 'دارای بورد', 'surgeon' => 'جراح'] as $flag => $label) {
            if (($record[$flag] ?? null) === true) {
                $parts[] = $label;
            }
        }
        if ($parts) {
            $rows[] = implode('، ', array_unique($parts));
        }
    }
    return array_values(array_unique($rows));
};

$degree_titles = [];
foreach ((array) ($cleaned['medical_degrees'] ?? []) as $degree) {
    $level = trim($degree['level'] ?? '');
    $field = trim($degree['field'] ?? '');
    $normalized_level = preg_replace('/[\s\x{200C}]+/u', '', $level);
    if ($normalized_level === 'فلوشیپ' && $field !== '') {
        $degree['level'] = 'فلوشیپ ' . $field;
        $degree_titles = array_merge($degree_titles, $profile_rows([$degree], ['level', 'issuer']));
        continue;
    }
    if ($field === '' || !in_array($normalized_level, ['تخصص', 'فوقتخصص'], true)) {
        $degree_titles = array_merge($degree_titles, $profile_rows([$degree], ['level', 'field', 'issuer']));
        continue;
    }

    $subspecialty = $normalized_level === 'فوقتخصص';
    $degree_title = $subspecialty ? 'فوق تخصص' : 'متخصص';
    if (($degree['surgeon'] ?? null) === true) {
        $degree_title .= ' و جراح';
    }
    $degree_title .= ' ' . $field;
    if (($degree['board'] ?? null) === true) {
        $degree_title .= $subspecialty ? ' دارای بورد فوق تخصص' : ' دارای بورد تخصص';
    }
    $issuer = trim($degree['issuer'] ?? '');
    $degree_titles[] = $issuer === '' ? $degree_title : $degree_title . '، ' . $issuer;
}

$bio = trim($cleaned['about'] ?? '') ?: $bio;
$conditions = $profile_rows($cleaned['conditions'] ?? [], ['title']);
$services = $profile_rows($cleaned['services'] ?? [], ['title']);
$education = array_values(array_unique(array_merge(
    $degree_titles,
    $profile_rows($cleaned['training_status'] ?? [], ['title', 'university'])
)));
if (!$education && $specialty) {
    $education = [$specialty];
}
$qualifications = array_values(array_unique(array_merge(
    $profile_rows($cleaned['university_ranks'] ?? [], ['title', 'university']),
    $profile_rows($cleaned['academic_qualifications'] ?? [], ['title', 'university'])
)));
$honors = $profile_rows($cleaned['honors'] ?? [], ['title', 'text']);
$profile_links = [];
$profile_social = [];
foreach ([
    'وب‌سایت پزشک' => array_merge((array) ($cleaned['websites'] ?? []), [$doctor['website_url'] ?? '']),
    'اینستاگرام' => array_merge((array) ($cleaned['instagram'] ?? []), [$doctor['instagram_url'] ?? '']),
    'لینکدین' => $cleaned['linkedin'] ?? [],
] as $label => $urls) {
    foreach ($urls as $url) {
        $safe_url = esc_url_raw(trim($url), ['http', 'https']);
        if ($safe_url && wp_parse_url($safe_url, PHP_URL_HOST)) {
            if ($label === 'لینکدین') {
                $profile_links[$safe_url] = $label;
            }
            $profile_social[$label] ??= $safe_url;
        }
    }
}
$render_profile_list = static function ($items, $empty = 'موردی ثبت نشده است.') {
    if (!$items) {
        printf('<p class="cdp-empty">%s</p>', esc_html($empty));
        return;
    }
    echo '<ul class="cdp-qualifications">';
    foreach ($items as $item) {
        printf('<li><span class="dashicons dashicons-yes" aria-hidden="true"></span>%s</li>', esc_html($item));
    }
    echo '</ul>';
};





