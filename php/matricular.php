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

function gerarNumeroProcesso(PDO $pdo): string
{
    $ano = date('Y');

    $sql = "SELECT numero_processo FROM matricula WHERE numero_processo LIKE :ano ORDER BY id_matricula DESC LIMIT 1";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([':ano' => "$ano-%"]);
    $ultimo = $stmt->fetchColumn();

    if ($ultimo) {
        $seq = (int) substr($ultimo, -6);
        $seq++;
    } else {
        $seq = 1;
    }

    $numeroFormatado = str_pad($seq, 6, '0', STR_PAD_LEFT);

    return "$ano-$numeroFormatado";
}

$nome_aluno = clear($_POST['nome_aluno'] ?? '');
$nome_encarregado = clear($_POST['nome_encarregado'] ?? '');
$telefone = clear($_POST['telefone'] ?? '');
$numero_documento = clear($_POST['numero_documento'] ?? '');
$data_nascimento = clear($_POST['data_nascimento'] ?? '');
$genero_aluno = clear($_POST['genero_aluno'] ?? '');
$classe_pretendida = clear($_POST['classe_pretendida'] ?? '');
$tipo_documento = clear($_POST['tipo_documento'] ?? '');
$numero_processo = clear($_POST['numero_processo'] ?? '');

$erros = [];

// Validações básicas
if ($nome_aluno === '') {
    $erros[] = 'Nome do aluno é obrigatório.';
} elseif (mb_strlen($nome_aluno) < 3) {
    $erros[] = 'Nome do aluno muito curto.';
}

if ($nome_encarregado === '') {
    $erros[] = 'Nome do encarregado é obrigatório.';
} elseif (mb_strlen($nome_encarregado) < 3) {
    $erros[] = 'Nome do encarregado muito curto.';
}

if ($telefone === '') {
    $erros[] = 'Telefone é obrigatório.';
} else {
    // aceita dígitos, espaços, +, -, ()
    if (!preg_match('/^[0-9+()\-\s]{7,20}$/', $telefone)) {
        $erros[] = 'Telefone inválido.';
    }
}


if ($data_nascimento === '') {
    $erros[] = 'Data de nascimento do aluno é obrigatório.';
} else {
    $ts = strtotime($data_nascimento);
    if ($ts === false) {
        $erros[] = 'Data de nascimento inválida.';
    } else {
        $idade = (int)floor((time() - $ts) / (365.25 * 24 * 60 * 60));
        if ($idade < 5) {
            $erros[] = 'Idade insuficiente para matrícula.';
        }
        if ($idade > 15) {
            $erros[] = 'Maior de idade para matrícula.';
        }
    }
}

$allowed_generos = ['Masculino', 'Feminino'];
if ($genero_aluno === '') {
    $erros[] = 'Gênero do aluno é obrigatório.';
} elseif (!in_array($genero_aluno, $allowed_generos, true)) {
    $erros[] = 'Gênero inválido.';
}

$allowed_classes = [
    'Pre-Escolar',
    'Primeira',
    'Segunda',
    'Terceira',
    'Quarta',
    'Quinta',
    'Sexta'
];
if ($classe_pretendida === '') {
    $erros[] = 'Classe pretendida é obrigatória.';
} else {
    $cnormal = trim($classe_pretendida);
    if (!in_array($cnormal, $allowed_classes, true)) {
        $erros[] = 'Classe pretendida inválida.';
    }
}

$allowed_tipoDocumento = [
    "BI",
    "Cedula",
    "Passaporte"
];
if ($tipo_documento === '') {
    $erros[] = 'Tipo de documento é obrigatória.';
} else {
    $cnormal = trim($tipo_documento);
    if (!in_array($cnormal, $allowed_tipoDocumento, true)) {
        $erros[] = 'Tipo de documeto inválido.';
    }
}

if ($numero_documento === '') {
    $erros[] = 'Número do documento é obrigatório.';
} else {
    $regexBI = '/^[0-9]{9}[A-Z]{2}[0-9]{3}$/';
    $regexCedula = '/^[0-9]{8}[A-Z]{2}[0-9]{3}$/';
    $regexPassaporte = '/^[A-Z]{2}[0-9]{6}$/';

    if ($tipo_documento === 'BI') {
        if (!preg_match($regexBI, $numero_documento)) {
            $erros[] = "Número do BI inválido";
        }
    } else if ($tipo_documento === 'Passaporte') {
        if (!preg_match($regexPassaporte, $numero_documento)) {
            $erros[] = "Número do Passaporte inválido";
        }
    } else if ($tipo_documento === 'Cedula') {
        if (!preg_match($regexCedula, $numero_documento)) {
            $erros[] = "Número da Cedula inválido";
        }
    } else {
        $erros[] = "Tipo de documento desconhecido.";
    }
}

if (!empty($erros)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'errors' => $erros]);
    exit;
}


$numero_processo = gerarNumeroProcesso($conn);

// Inserção segura
$sql = "INSERT INTO matricula (
    nome_aluno,
    nome_encarregado,
    telefone,
    genero_aluno,
    data_nascimento,
    classe_pretendida,
    data_matricula,
    numero_documento,
    tipo_documento,
    numero_processo
) VALUES (?, ?, ?, ?, ?, ?, NOW(), ?, ?, ?)";

try {
    // Verifica duplicidade do número de documento
    $dupSql = "SELECT COUNT(*) FROM matricula WHERE numero_documento = ?";
    $dupStmt = $conn->prepare($dupSql);
    $dupStmt->execute([$numero_documento]);
    if ((int)$dupStmt->fetchColumn() > 0) {
        http_response_code(409);
        echo json_encode([
            'success' => false,
            'message' => 'Número de documento já cadastrado.'
        ]);
        exit;
    }

    // Converter data para formato correto
    $dataNascimento = date('Y-m-d', strtotime($data_nascimento));

    $stmt = $conn->prepare($sql);
    $success = $stmt->execute([
        $nome_aluno,
        $nome_encarregado,
        $telefone,
        $genero_aluno,
        $dataNascimento,
        $classe_pretendida,
        $numero_documento,
        $tipo_documento,
        $numero_processo,
    ]);

    if ($success && $stmt->rowCount() > 0) {
        http_response_code(200);
        $pdfUrl = 'pdf/gerar_pdf_matricula.php?processo=' . urlencode($numero_processo);
        echo json_encode([
            'success' => true,
            'message' => 'Matrícula realizada com sucesso.',
            'numero_processo' => $numero_processo,
            'pdf_url' => $pdfUrl
        ]);
    } else {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Erro ao matricular. Tente novamente mais tarde.'
        ]);
    }
} catch (PDOException $e) {
    error_log('DB Error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erro ao matricular. Contate o administrador.'
    ]);
}
