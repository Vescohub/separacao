<?php
// Cronjob.php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
chdir(__DIR__);

require_once 'services/FirebaseSyncService.php';
require_once 'model/userModel.php';
require_once 'model/SeparacaoSnapshotModel.php';

try {
    $resultados    = FirebaseSyncService::syncAllUsers();
    $userModel     = new UserModel();
    $snapshotModel = new SeparacaoSnapshotModel();

    foreach ($resultados as $userName => $lojas) {
        // encontra usuário no banco
        $user = $userModel->findByName($userName);
        if (!$user) {
            error_log("Usuário “{$userName}” não encontrado no banco.");
            continue;
        }
        $userId = (int)$user['id'];

        // “flatten” + dedup por id_api+id
        $flat = [];
        foreach ($lojas as $lojaName => $situacoes) {
            foreach ($situacoes as $sitName => $listaSeparacoes) {
                foreach ($listaSeparacoes as $sep) {
                    // cada $sep vem do JSON com chaves id_api, id, situacao (número),
                    // destinatário, etc.
                    $key = "{$sep['id_api']}-{$sep['id']}";
                    $flat[$key] = $sep;
                }
            }
        }

        // conta por código de situação
        $totais = [
            'aguardando'    => 0,
            'em_separacao'  => 0,
            'separada'      => 0,
            'embaladas'     => 0,
        ];
        foreach ($flat as $sep) {
            switch ((string)$sep['situacao']) {
                case '1':
                    $totais['aguardando']++;
                    break;
                case '2':
                    $totais['separada']++;
                    break;
                case '3':
                    $totais['embaladas']++;
                    break;
                case '4':
                    $totais['em_separacao']++;
                    break;
            }
        }

        // salva snapshot
        $snapshotModel->saveSnapshot($userId, $totais);
    }

    // só para debug
    print_r($resultados);

} catch (Exception $e) {
    error_log($e->getMessage());
    echo json_encode(['error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
