<?php
require_once __DIR__ . "/../db/database.php";
require_once __DIR__ . "/../libs/fpdf/fpdf.php";

class PDFMatricula extends FPDF
{
    function Header()
    {
        $logoPath = __DIR__ . '/../img/logo.jpg';
        if (file_exists($logoPath)) {
            $this->Image($logoPath, 10, 8, 30);
        }

        $this->SetFont('Arial', 'B', 16);
        $this->Cell(0, 10, utf8_decode('ESCOLA PRIMÁRIA ENGENHEIRO DOS SANTOS'), 0, 1, 'C');

        $this->SetFont('Arial', 'B', 14);
        $this->Cell(0, 10, utf8_decode('COMPROVANTE DE MATRÍCULA'), 0, 1, 'C');

        // Linha de separação do cabeçalho: moved down para evitar barra próxima ao topo
        $this->Line(10, 40, 200, 40);
        $this->Ln(15);
    }

    function Footer()
    {
        $this->SetY(-15);

        $this->SetFont('Arial', 'I', 8);

        $this->Cell(0, 10, utf8_decode('Página ') . $this->PageNo() . '/{nb}', 0, 0, 'C');
    }

    function DadosMatricula($dados)
    {
        $this->SetFont('Arial', 'B', 12);
        $this->Cell(0, 10, utf8_decode('DADOS DA MATRÍCULA'), 0, 1, 'L');
        $this->Ln(2);

        $this->SetFont('Arial', 'B', 11);
        $this->SetFillColor(200, 200, 255);

        $this->Cell(60, 10, utf8_decode('Campo'), 1, 0, 'L', true);
        $this->Cell(130, 10, utf8_decode('Valor'), 1, 1, 'L', true);

        $this->SetFont('Arial', '', 11);
        $this->SetFillColor(255, 255, 255);

        $campos = [
            'Nº Processo' => $dados['numero_processo'] ?? '',
            'Nome do Aluno' => $dados['nome_aluno'] ?? '',
            'Data Nascimento' => isset($dados['data_nascimento']) ? date('d/m/Y', strtotime($dados['data_nascimento'])) : '',
            'Gênero' => $dados['genero_aluno'] ?? '',
            'Classe' => $dados['classe_pretendida'] ?? '',
            'Nome do Encarregado' => $dados['nome_encarregado'] ?? '',
            'Telefone' => $dados['telefone'] ?? '',
            'Tipo Documento' => $dados['tipo_documento'] ?? '',
            'Nº Documento' => $dados['numero_documento'] ?? '',
            // Se o campo estiver ausente ou vazio, usa a data atual como fallback
            'Data Matrícula' => (isset($dados['data_matricula']) && !empty($dados['data_matricula'])) ? date('d/m/Y', strtotime($dados['data_matricula'])) : date('d/m/Y'),
        ];

        foreach ($campos as $campo => $valor) {
            $this->Cell(60, 8, utf8_decode((string)$campo), 1, 0, 'L');
            $this->Cell(130, 8, utf8_decode((string)$valor), 1, 1, 'L');
        }

        $this->Ln(10);
    }

    function Declaracao()
    {
        $this->SetFont('Arial', 'B', 12);
        $this->Cell(0, 10, utf8_decode('DECLARAÇÃO DE RESPONSABILIDADE'), 0, 1, 'C');
        $this->Ln(5);

        $this->SetFont('Arial', '', 11);
        $texto = "Declaro que as informações prestadas são verdadeiras e me comprometo a cumprir com " .
            "o regulamento interno da escola, bem como efetuar o pagamento das mensalidades " .
            "dentro dos prazos estabelecidos.";

        $this->MultiCell(0, 6, utf8_decode($texto), 0, 'J');
        $this->Ln(15);

        $this->Cell(90, 10, '_________________________', 0, 0, 'C');
        $this->Cell(90, 10, '_________________________', 0, 1, 'C');

        $this->SetFont('Arial', 'B', 10);
        $this->Cell(90, 5, 'Assinatura do Encarregado', 0, 0, 'C');
        $this->Cell(90, 5, 'Assinatura da Escola', 0, 1, 'C');
    }
}

if (!isset($_GET['processo']) || empty($_GET['processo'])) {
    die('Número de processo não fornecido.');
}

$numero_processo = (string)$_GET['processo'];

try {

    $db = new DataBase();
    $conn = $db->connection();

    $sql = "SELECT * FROM matricula WHERE numero_processo = :processo";
    $stmt = $conn->prepare($sql);
    $stmt->execute([':processo' => $numero_processo]);
    $dados = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$dados) {
        die('Matrícula não encontrada.');
    }

    $pdf = new PDFMatricula();
    $pdf->AliasNbPages();
    $pdf->AddPage();

    $pdf->DadosMatricula($dados);
    $pdf->Declaracao();

    $nome_arquivo = 'matrícula_' . $dados['numero_processo'] . '.pdf';

    $pdf->Output('I', $nome_arquivo);
} catch (Exception $e) {
    die('Erro ao gerar PDF : ' . $e->getMessage());
}
