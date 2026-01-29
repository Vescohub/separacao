<?php
// services/FirebaseService.php

class FirebaseService
{
    /**
     * Dispara a função HTTPS do Firebase e retorna o JSON decodificado.
     *
     * @param string $token   Token de autenticação da Tiny
     * @param string $loja    Nome da loja
     * @param int    $idApi   ID do token (id_api)
     * @return array          Array associativo com a resposta JSON
     * @throws Exception      Em caso de erro de cURL ou código HTTP diferente de 200
     */
    public static function triggerFunction(string $token, string $loja, int $idApi): array
    {
        // URL da sua Cloud Function (atualize para a sua)
        $url = 'https://buscarseparacoes-ittqy5regq-uc.a.run.app'; // Substitua pela sua URL real

        // Payload conforme o esperado pela função
        $payload = [
            'tokens' => [$token],
            'lojas'  => [$loja],
            'ids'    => [$idApi],
        ];

        // Inicializa cURL
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS     => json_encode($payload),
        ]);

        $response = curl_exec($ch);
        $curlErr  = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($curlErr) {
            throw new Exception("cURL error ao chamar Firebase: {$curlErr}");
        }
        if ($httpCode !== 200) {
            throw new Exception("Resposta HTTP inesperada ({$httpCode}): {$response}");
        }

        $decoded = json_decode($response, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception("Falha ao decodificar JSON: " . json_last_error_msg());
        }

        return $decoded;
    }
}