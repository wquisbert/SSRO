<?php
header('Content-Type: application/json');

// --- TU CONFIGURACIÓN DE APPS SCRIPT AQUÍ ---
$googleScriptUrl = "https://script.google.com/macros/s/AKfycbyInJJxG0Re4n6XJnxp5saRIIw8F5AQvWEyE8nrlWy1OG_k-UhTn6A59UoUmftV7sFHqA/exec";
// --------------------------------------------

$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    echo json_encode(["status" => "error", "message" => "No data"]);
    exit;
}

$data = [
    'numero_ci'        => $input['numero_ci'],
    'nombres'          => $input['nombres'],
    'apellido_paterno' => $input['apellido_paterno'],
    'apellido_materno' => $input['apellido_materno'],
    'nro_matricula'    => $input['nro_matricula'],
    'carrera'          => $input['carrera']
];

$ch = curl_init($googleScriptUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
$response = curl_exec($ch);
curl_close($ch);

// Solo devolvemos éxito, el PDF lo maneja el JS
echo json_encode(["status" => "success"]);
?>