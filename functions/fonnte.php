<?php

require_once __DIR__ . "/../config/fonnte.php";

/**
 * Normalisasi nomor WhatsApp Indonesia
 */
function formatNomor($nomor)
{
    $nomor = preg_replace('/[^0-9]/', '', $nomor);

    if (substr($nomor, 0, 1) === '0') {
        $nomor = '62' . substr($nomor, 1);
    }

    return $nomor;
}

/**
 * Mengirim pesan WhatsApp melalui Fonnte
 */
function kirimWhatsApp($nomor, $pesan)
{
    global $fonnte_token, $fonnte_url;

    $target = formatNomor($nomor);

    $data = [
        'target' => $target,
        'message' => $pesan
    ];

    $ch = curl_init();

    curl_setopt_array($ch, [
        CURLOPT_URL => $fonnte_url,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $data,
        CURLOPT_HTTPHEADER => [
            'Authorization: ' . $fonnte_token
        ],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
        // ---> TAMBAHKAN DUA BARIS DI BAWAH INI UNTUK MENGATASI SSL DI LOCALHOST <---
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false
    ]);

    $response = curl_exec($ch);

    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    $curlError = curl_error($ch);

    curl_close($ch);

    if ($curlError) {
        return [
            'success' => false,
            'status' => 'failed',
            'response' => $curlError,
            'http_code' => $httpCode
        ];
    }

    $result = json_decode($response, true);

    /*
     * Fonnte mengembalikan response JSON.
     * Kita simpan response aslinya untuk debugging.
     */
    return [
        'success' => $httpCode >= 200 && $httpCode < 300,
        'status' => ($httpCode >= 200 && $httpCode < 300)
            ? 'success'
            : 'failed',
        'response' => $response,
        'http_code' => $httpCode,
        'data' => $result
    ];
}