<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . "/../db/database.php";

$db = new DataBase();
$conn = $db->connection();

// Somente processa quando houver POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => 'Requisição inválida.']);
    exit;
}

header('Content-Type: application/json; charset=utf-8');

// Função para limpar entrada
function clear($dado)
{
    return htmlspecialchars(trim((string)$dado), ENT_QUOTES, 'UTF-8');
}

$nome = clear($_POST['nome'] ?? '');
$email = clear($_POST['email'] ?? '');
$assunto = clear($_POST['assunto'] ?? '');
$mensagem = clear($_POST['mensagem'] ?? '');

$erros = [];

// Validações básicas
if ($nome === '') {
    $erros[] = 'Nome é obrigatório.';
} elseif (mb_strlen($nome) < 3) {
    $erros[] = 'Nome muito curto.';
}

if ($email === '') {
    $erros[] = 'Email é obrigatório.';
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $erros[] = 'Email inválido.';
}

if ($assunto === '') {
    $erros[] = 'Assunto é obrigatório.';
} elseif (mb_strlen($assunto) < 3) {
    $erros[] = 'Assunto muito curto.';
}

if ($mensagem === '') {
    $erros[] = 'Mensagem é obrigatória.';
} elseif (mb_strlen($mensagem) < 5) {
    $erros[] = 'Mensagem muito curta.';
}

if (!empty($erros)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'errors' => $erros]);
    exit;
}

$sql = "INSERT INTO mensagem(
nome,
email,
assunto,
mensagem,
data_mensagem
) VALUES (?, ?, ?, ?, NOW())
";

try {
    $stmt = $conn->prepare($sql);
    $success = $stmt->execute([
        $nome,
        $email,
        $assunto,
        $mensagem,
    ]);

    if ($success && $stmt->rowCount() > 0) {
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'message' => 'Mensagem enviada com sucesso.'
        ]);
    } else {
        // Se rowCount = 0 ou execute falhou
        $errorInfo = $stmt->errorInfo();
        error_log('SQL Error: ' . json_encode($errorInfo));
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' =>  'Erro ao enviar mensagem. Tente novamente mais tarde.'
        ]);
    }
} catch (PDOException $e) {
    error_log('DB Error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erro ao enviar mensagem. Contate o administrador.'
    ]);
}
