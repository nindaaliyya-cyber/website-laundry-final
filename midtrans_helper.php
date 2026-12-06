<?php
require_once __DIR__ . '/midtrans_config.php';
function midtrans_ready(): bool {
    return MIDTRANS_SERVER_KEY !== '' && MIDTRANS_CLIENT_KEY !== ''
        && strpos(MIDTRANS_SERVER_KEY, 'ISI_') !== 0 && strpos(MIDTRANS_CLIENT_KEY, 'ISI_') !== 0;
}
function midtrans_request(string $method, string $url, ?array $payload = null): array {
    if (!function_exists('curl_init')) return ['ok'=>false,'error'=>'Ekstensi PHP cURL belum aktif.'];
    $ch=curl_init($url);
    curl_setopt_array($ch,[
        CURLOPT_RETURNTRANSFER=>true,CURLOPT_CUSTOMREQUEST=>strtoupper($method),
        CURLOPT_HTTPHEADER=>['Accept: application/json','Content-Type: application/json'],
        CURLOPT_USERPWD=>MIDTRANS_SERVER_KEY.':',CURLOPT_HTTPAUTH=>CURLAUTH_BASIC,
        CURLOPT_CONNECTTIMEOUT=>15,CURLOPT_TIMEOUT=>35,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2
    ]);
    if($payload!==null) curl_setopt($ch,CURLOPT_POSTFIELDS,json_encode($payload,JSON_UNESCAPED_SLASHES));
    $raw=curl_exec($ch);$err=curl_error($ch);$code=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);
    if($raw===false)return ['ok'=>false,'error'=>'Koneksi Midtrans gagal: '.$err];
    $data=json_decode($raw,true);
    if(!is_array($data))return ['ok'=>false,'error'=>'Respons Midtrans tidak valid.'];
    if($code<200||$code>=300)return ['ok'=>false,'error'=>($data['error_messages'][0]??$data['status_message']??'Permintaan ditolak Midtrans.')];
    return ['ok'=>true,'data'=>$data];
}
function midtrans_create_snap(string $orderId,int $amount,string $name,string $email):array {
    return midtrans_request('POST',midtrans_base_url().'/snap/v1/transactions',[
        'transaction_details'=>['order_id'=>$orderId,'gross_amount'=>$amount],
        'customer_details'=>['first_name'=>$name,'email'=>$email],
        'enabled_payments'=>['qris','bca_va','bni_va','bri_va','permata_va','other_va']
    ]);
}
function midtrans_get_status(string $orderId):array {
    return midtrans_request('GET',midtrans_api_url().'/v2/'.rawurlencode($orderId).'/status');
}
