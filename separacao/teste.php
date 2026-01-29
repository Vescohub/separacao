<?php
require_once 'model/conexao.php';
require_once 'model/ApiTokenModel.php';

$model = new ApiTokenModel();
$tokens = $model->getTokensByUserId(1);

echo "TOTAL TOKENS: " . count($tokens) . "\n";
print_r($tokens);
