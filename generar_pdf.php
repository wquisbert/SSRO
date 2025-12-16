<?php
require('fpdf/fpdf.php');

// 1. VALIDACIÓN DE SEGURIDAD
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die("Acceso denegado.");
}

// 2. PREPARACIÓN DE DATOS
function limpiar($data) {
    return mb_convert_encoding($data, 'ISO-8859-1', 'UTF-8');
}

$ci = limpiar($_POST['numero_ci']);
$matricula = limpiar($_POST['nro_matricula']);
$nombres = limpiar($_POST['nombres']);
$paterno = limpiar($_POST['apellido_paterno']);
$materno = limpiar($_POST['apellido_materno']);
$carrera = limpiar($_POST['carrera']);
$fecha = date('d/m/Y');
$codigo_tramite = "SSRO-" . date('Y') . "-" . rand(1000, 9999);
$nombre_completo = "$nombres $paterno $materno";

// Contenido para el QR
$qrContent = "SEDES LA PAZ\n$matricula\n$ci\n$nombre_completo\n$carrera";
$qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=150x150&margin=0&data=' . urlencode($qrContent);

class PDF extends FPDF
{
    public $qrUrl;
    var $angle = 0; // Variable necesaria para la rotación

    // --- FUNCIÓN DE ROTACIÓN (LA QUE FALTABA) ---
    function Rotate($angle, $x=-1, $y=-1)
    {
        if($x==-1)
            $x=$this->x;
        if($y==-1)
            $y=$this->y;
        if($this->angle!=0)
            $this->_out('Q');
        $this->angle=$angle;
        if($angle!=0)
        {
            $angle*=M_PI/180;
            $c=cos($angle);
            $s=sin($angle);
            $cx=$x*$this->k;
            $cy=($this->h-$y)*$this->k;
            $this->_out(sprintf('q %.5F %.5F %.5F %.5F %.2F %.2F cm 1 0 0 1 %.2F %.2F cm',$c,$s,-$s,$c,$cx,$cy,-$cx,-$cy));
        }
    }

    function _endpage()
    {
        if($this->angle!=0)
        {
            $this->angle=0;
            $this->_out('Q');
        }
        parent::_endpage();
    }
    // ---------------------------------------------

    function Header()
    {
        // LOGO
        if(file_exists('logo.png')){
            $this->Image('logo.png', 12, 10, 22); 
        }

        // TEXTOS
        $this->SetFont('Arial', 'B', 14);
        $this->SetTextColor(30, 30, 30);
        $this->SetXY(38, 12);
        $this->Cell(0, 5, mb_convert_encoding('SEDES LA PAZ', 'ISO-8859-1', 'UTF-8'), 0, 1, 'L');
        
        $this->SetFont('Arial', 'B', 9);
        $this->SetTextColor(160, 20, 40); 
        $this->SetX(38);
        $this->Cell(0, 5, mb_convert_encoding('GOBIERNO AUTONOMO DEPARTAMENTAL DE LA PAZ', 'ISO-8859-1', 'UTF-8'), 0, 1, 'L');
        
        $this->SetFont('Arial', '', 7);
        $this->SetTextColor(100, 100, 100);
        $this->SetX(38);
        $this->Cell(0, 4, mb_convert_encoding('SERVICIO SOCIAL DE SALUD RURAL OBLIGATORIO', 'ISO-8859-1', 'UTF-8'), 0, 1, 'L');

        // QR
        if ($this->qrUrl) {
            $this->Image($this->qrUrl, 170, 8, 24, 0, 'PNG');
        }

        // LÍNEA
        $this->Ln(12);
        $this->SetDrawColor(160, 20, 40); 
        $this->SetLineWidth(0.8);
        $this->Line(12, 35, 198, 35);
        $this->SetLineWidth(0.2);
    }

    function Footer()
    {
        $this->SetY(-30);
        $this->SetFont('Arial', 'I', 7);
        $this->SetTextColor(128, 128, 128);
        $this->MultiCell(0, 3, mb_convert_encoding("NOTA: El presente formulario constituye una declaración jurada. La alteración de este documento anulará la postulación.", 'ISO-8859-1', 'UTF-8'), 0, 'C');
        
        $this->Ln(2);
        $this->SetFont('Arial', '', 7);
        $this->Cell(0, 4, 'Sistema SSRO v2.0 - Pagina ' . $this->PageNo() . '/{nb}', 0, 0, 'C');
    }

    function DataRow($label, $value, $fill=false) {
        $this->SetFont('Arial', 'B', 8);
        $this->SetTextColor(80, 80, 80);
        $this->SetFillColor(245, 245, 245);
        $this->Cell(50, 8, mb_convert_encoding($label, 'ISO-8859-1', 'UTF-8'), 1, 0, 'L', $fill);
        
        $this->SetFont('Arial', '', 9);
        $this->SetTextColor(0, 0, 0);
        $this->Cell(136, 8, mb_convert_encoding($value, 'ISO-8859-1', 'UTF-8'), 1, 1, 'L', false);
    }
}

// INICIALIZAR
$pdf = new PDF();
$pdf->qrUrl = $qrUrl;
$pdf->AliasNbPages();
$pdf->AddPage();

// TÍTULO
$pdf->Ln(8);
$pdf->SetFont('Arial', 'B', 16);
$pdf->SetTextColor(0, 0, 0);
$pdf->Cell(0, 10, mb_convert_encoding('FICHA DE INSCRIPCIÓN OFICIAL', 'ISO-8859-1', 'UTF-8'), 0, 1, 'C');

$pdf->SetFont('Courier', '', 10);

$pdf->Ln(5);

// DATOS
$pdf->SetFillColor(160, 20, 40);
$pdf->SetTextColor(255, 255, 255);
$pdf->SetFont('Arial', 'B', 10);
$pdf->SetX(12);
$pdf->Cell(186, 8, mb_convert_encoding(' DATOS PERSONALES Y ACADÉMICOS', 'ISO-8859-1', 'UTF-8'), 0, 1, 'L', true);

$pdf->SetX(12); $pdf->DataRow(' CÉDULA DE IDENTIDAD', $ci, true);
$pdf->SetX(12); $pdf->DataRow(' MATRÍCULA UNIV.', $matricula, true);
$pdf->SetX(12); $pdf->DataRow(' NOMBRE COMPLETO', $nombre_completo, true);
$pdf->SetX(12); $pdf->DataRow(' CARRERA POSTULADA', strtoupper($carrera), true);
$pdf->SetX(12); $pdf->DataRow(' FECHA DE REGISTRO', $fecha, true);

$pdf->Ln(20);

// FIRMAS
$y_firmas = $pdf->GetY();
$pdf->SetDrawColor(100, 100, 100);

// Firma 1
$pdf->Rect(20, $y_firmas, 70, 40);
$pdf->SetXY(20, $y_firmas + 32);
// *** AQUÍ ESTABA EL ERROR DE LA FUENTE (CORREGIDO) ***
$pdf->SetFont('Arial', '', 8); 
$pdf->Cell(70, 4, 'FIRMA DEL POSTULANTE', 0, 1, 'C');
$pdf->SetX(20);
$pdf->Cell(70, 4, "C.I. $ci", 0, 0, 'C');

// Firma 2
$pdf->Rect(120, $y_firmas, 70, 40);
$pdf->SetXY(120, $y_firmas + 32);
$pdf->Cell(70, 4, mb_convert_encoding('SELLO Y FIRMA RECEPCIÓN', 'ISO-8859-1', 'UTF-8'), 0, 1, 'C');
$pdf->SetX(120);
$pdf->Cell(70, 4, 'SEDES LA PAZ', 0, 0, 'C');

// MARCA DE AGUA (Ahora sí funcionará Rotate)
$pdf->SetFont('Arial', 'B', 50);
$pdf->SetTextColor(245, 245, 245);
$pdf->Rotate(45, 100, 150);
$pdf->Text(60, 190, 'COPIA ORIGINAL');
$pdf->Rotate(0);

$pdf->Output('I', 'SSRO_' . $ci . '.pdf');
?>