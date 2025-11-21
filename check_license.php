<?php
require 'db.php';

header('Content-Type: application/json');

// Récupération des paramètres POST
$license = $_POST['license_key'] ?? '';
$machine = $_POST['machine_id'] ?? '';

// Validation simple
if (!$license || !$machine) {
    echo json_encode(["status" => "error", "message" => "Clé ou machine manquante"]);
    exit;
}

// Vérification de la clé en base
$stmt = $pdo->prepare("SELECT * FROM licenses WHERE license_key = ?");
$stmt->execute([$license]);
$row = $stmt->fetch();

if (!$row) {
    echo json_encode(["status" => "error", "message" => "Clé invalide"]);
    exit;
}

if ($row['status'] !== 'active') {
    echo json_encode(["status" => "error", "message" => "Clé désactivée"]);
    exit;
}

// Enregistrement machine_id si vide
if (empty($row['machine_id'])) {
    $update = $pdo->prepare("UPDATE licenses SET machine_id = ? WHERE license_key = ?");
    $update->execute([$machine, $license]);
} elseif ($row['machine_id'] !== $machine) {
    echo json_encode(["status" => "error", "message" => "Cette licence est utilisée sur un autre PC."]);
    exit;
}

// Vérification de la date d'expiration
$today = date('Y-m-d');
if ($today > $row['end_date']) {
    echo json_encode(["status" => "error", "message" => "Clé expirée"]);
    exit;
}

// Réponse OK
echo json_encode(["status" => "ok", "message" => "Licence valide"]);
exit;
?>
