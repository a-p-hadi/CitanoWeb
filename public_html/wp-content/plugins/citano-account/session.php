<?php
defined('ABSPATH') || exit;

const CITANO_WEB_SESSION_COOKIE = '__Host-citano-account';
const CITANO_WEB_SESSION_TTL = 7 * DAY_IN_SECONDS;

function citano_web_cookie($value, $expires) {
    return setcookie(CITANO_WEB_SESSION_COOKIE, $value, [
        'expires' => $expires, 'path' => '/', 'secure' => true,
        'httponly' => true, 'samesite' => 'Lax',
    ]);
}

function citano_web_api($path, $method = 'GET', $data = null, $access = null) {
    $headers = ['X-Client-App'=>'citano', 'X-Client-Platform'=>'web', 'X-Client-Build'=>'2'];
    if ($data !== null) $headers['Content-Type'] = 'application/json';
    if ($access) $headers['Authorization'] = 'Bearer '.$access;
    $response = wp_safe_remote_request('https://api.citano.ir/api/v1/'.$path, [
        'method'=>$method, 'headers'=>$headers, 'body'=>$data === null ? null : wp_json_encode($data),
        'timeout'=>8, 'redirection'=>0, 'limit_response_size'=>65536,
    ]);
    if (is_wp_error($response)) return [503, []];
    return [wp_remote_retrieve_response_code($response), json_decode(wp_remote_retrieve_body($response), true) ?: []];
}

function citano_web_session() {
    global $wpdb;
    nocache_headers();
    header('Cache-Control: private, no-store');
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' ||
        ($_SERVER['HTTP_ORIGIN'] ?? '') !== 'https://citano.ir' ||
        ($_SERVER['HTTP_X_CITANO_SESSION'] ?? '') !== '1') {
        wp_send_json(['error'=>'origin'], 403);
    }
    $input = json_decode(file_get_contents('php://input', false, null, 0, 4096), true);
    $operation = $input['operation'] ?? '';
    $id = $_COOKIE[CITANO_WEB_SESSION_COOKIE] ?? '';
    $key = is_string($id) && preg_match('/^[a-f0-9]{64}$/D',$id) ? 'citano_web_'.hash('sha256',$id) : '';
    if ($operation === 'start') {
        $refresh = $input['refresh_token'] ?? '';
        if (!is_string($refresh) || strlen($refresh) < 20 || strlen($refresh) > 200) wp_send_json(['error'=>'invalid'], 400);
        [$status,$tokens] = citano_web_api('auth/refresh/', 'POST', ['refresh_token'=>$refresh]);
        if ($status !== 200) wp_send_json(['error'=>'session'], $status === 401 ? 401 : 503);
        [$status,$me] = citano_web_api('auth/me/', 'GET', null, $tokens['access_token']);
        if ($status !== 200) wp_send_json(['error'=>'session'], $status === 401 ? 401 : 503);
        $expires = min(time()+CITANO_WEB_SESSION_TTL, strtotime($tokens['refresh_expires_at']));
        if ($expires <= time()) wp_send_json(['error'=>'expired'], 401);
        if ($key) delete_transient($key);
        $id = bin2hex(random_bytes(32));
        $key = 'citano_web_'.hash('sha256',$id);
        if (!set_transient($key, ['tokens'=>$tokens,'expires'=>$expires], $expires-time()) ||
            !citano_web_cookie($id,$expires)) wp_send_json(['error'=>'session'], 503);
        wp_send_json(['me'=>$me,'access_token'=>$tokens['access_token']]);
    }
    if (!in_array($operation,['state','access','logout'],true)) wp_send_json(['error'=>'operation'],400);
    if (!$key) wp_send_json(['me'=>null], $operation === 'access' ? 401 : 200);
    $lock = substr($key,0,64);
    if ((string)$wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s, 4)',$lock)) !== '1') {
        wp_send_json(['error'=>'busy'],503);
    }
    try {
        [$status,$payload] = citano_web_session_locked($key,$operation);
    } finally {
        $wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)',$lock));
    }
    wp_send_json($payload,$status);
}

function citano_web_session_locked($key,$operation) {
    $session = get_transient($key);
    if (!$session || $session['expires'] <= time()) {
        citano_web_cookie('',time()-3600);
        return [$operation === 'access' ? 401 : 200,['me'=>null]];
    }
    $tokens = $session['tokens'];
    if (strtotime($tokens['access_expires_at']) <= time()+30) {
        [$status,$tokens] = citano_web_api('auth/refresh/', 'POST', ['refresh_token'=>$tokens['refresh_token']]);
        if ($status !== 200) {
            if ($status !== 401 && $operation !== 'logout') return [503,['error'=>'unavailable']];
            delete_transient($key);
            citano_web_cookie('',time()-3600);
            return [$operation === 'access' ? 401 : 200,['me'=>null]];
        }
        $session['tokens'] = $tokens;
        set_transient($key,$session,max(1,$session['expires']-time()));
    }
    if ($operation === 'logout') {
        citano_web_api('auth/logout/','POST',null,$tokens['access_token']);
        delete_transient($key);
        citano_web_cookie('',time()-3600);
        return [200,['me'=>null]];
    }
    [$status,$me] = citano_web_api('auth/me/','GET',null,$tokens['access_token']);
    if ($status === 401) {
        delete_transient($key);
        citano_web_cookie('',time()-3600);
        return [$operation === 'access' ? 401 : 200,['me'=>null]];
    }
    if ($status !== 200) return [503,['error'=>'unavailable']];
    $payload = ['me'=>['personal_account_id'=>$me['personal_account_id'] ?? '', 'display_name'=>$me['display_name'] ?? '', 'profile_complete'=>!empty($me['profile_complete'])]];
    if ($operation === 'access') $payload['access_token'] = $tokens['access_token'];
    return [200,$payload];
}


function citano_web_content_viewer(): string {
    global $wpdb;
    static $result;
    if (isset($result)) return $result;
    $id = $_COOKIE[CITANO_WEB_SESSION_COOKIE] ?? '';
    if (!is_string($id) || !preg_match('/^[a-f0-9]{64}$/D', $id)) return $result = 'guest';
    $key = 'citano_web_' . hash('sha256', $id);
    $lock = substr($key, 0, 64);
    if ((string) $wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s, 4)', $lock)) !== '1') return $result = 'unavailable';
    try {
        [$status, $session] = citano_web_session_locked($key, 'access');
    } finally {
        $wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)', $lock));
    }
    if ($status === 401) return $result = 'guest';
    if ($status !== 200 || empty($session['access_token'])) return $result = 'unavailable';
    $personal = (string) ($session['me']['personal_account_id'] ?? '');
    if ($personal === '') return $result = 'restricted';
    [$status, $accounts] = citano_web_api('accounts/', 'GET', null, $session['access_token']);
    if ($status !== 200) return $result = 'unavailable';
    foreach ($accounts['results'] ?? [] as $account) {
        if ((string) ($account['id'] ?? '') === $personal) {
            $gender = $account['gender'] ?? '';
            return $result = (in_array($gender, ['female', 'male'], true) ? $gender : 'restricted');
        }
    }
    return $result = 'restricted';
}

add_action('wp_ajax_citano_web_session','citano_web_session');
add_action('wp_ajax_nopriv_citano_web_session','citano_web_session');
