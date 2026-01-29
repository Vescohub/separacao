<?php
// services/FirebaseSyncService.php

require_once __DIR__ . '/../model/userModel.php';
require_once __DIR__ . '/../model/ApiTokenModel.php';
require_once __DIR__ . '/../model/separacaoModel.php';
require_once __DIR__ . '/FirebaseService.php';

class FirebaseSyncService
{
    public static function syncAllUsers(): array
    {
        $tokenModel     = new ApiTokenModel();
        $users          = (new UserModel())->getAllUsers();
        $separacaoModel = new SeparacaoModel();
        $resultados     = [];

        foreach ($users as $user) {
            // obtém todos os tokens/lojas para este usuário
            $tokensInfo = $tokenModel->getTokensByUserId($user['id']);

            foreach ($tokensInfo as $info) {
                $token   = $info['token'];
                $loja    = $info['nome_loja'];
                $tokenId = (int) $info['id'];

                // chama a Cloud Function e recebe um array agrupado por status
                $retornoGeral = FirebaseService::triggerFunction($token, $loja, $tokenId);

                // “desempacota” em uma única lista de separações
                $retornoFlat = [];
                foreach ($retornoGeral as $status => $listaDeObjs) {
                    if (is_array($listaDeObjs)) {
                        $retornoFlat = array_merge($retornoFlat, $listaDeObjs);
                    }
                }

                // persiste todas as separações em lote
                $resultadoBanco = $separacaoModel->saveBatch($retornoFlat, $user['id'], $tokenId);

                // guarda para exibir/log
                $resultados[$user['nome']][$loja] = $retornoGeral;
            }
        }

        $separacaoModel->uploadSeparacoes();

        return $resultados;
    }
}
