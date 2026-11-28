<?php
if (!ob_start()) ob_start(); // Initialisation sécurisée du tampon
include('config.php');

// Vérifier si FPDF est déjà chargé par Composer, sinon charger le fichier local
if (!class_exists('FPDF')) {
    if (file_exists(__DIR__ . '/fpdf.php')) {
        require_once(__DIR__ . '/fpdf.php');
    } else {
        die("Erreur : La bibliothèque FPDF est introuvable. Veuillez l'installer via 'composer require setasign/fpdf' ou placer le fichier fpdf.php dans le dossier du projet.");
    }
}

// Fonction de conversion pour FPDF
function convert_to_fpdf_encoding($text) {
    if (function_exists('mb_convert_encoding')) return mb_convert_encoding($text, 'ISO-8859-1', 'UTF-8');
    return utf8_decode($text); // Fallback si mbstring est désactivé
}

// Sécurité : Seul un administrateur peut accéder à cette page
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: index.php');
    exit();
}

$selected_year = $_GET['year'] ?? date('Y');

// --- Récupération des données pour le rapport (identique à annual_report.php) ---
$report_data = [];
$start_date = $selected_year . "-01-01 00:00:00";
$end_date = $selected_year . "-12-31 23:59:59";
$params = [$start_date, $end_date];

try {
    // 1. Total des commandes et revenus pour l'année
    $stmt_total = $pdo->prepare("SELECT COUNT(id) as total_orders, SUM(price_paid) as total_revenue FROM orders WHERE created_at >= ? AND created_at <= ?");
    $stmt_total->execute($params);
    $report_data['totals'] = $stmt_total->fetch(PDO::FETCH_ASSOC);

    // 2. Commandes et revenus par destination
    $stmt_dest = $pdo->prepare("SELECT destination, COUNT(id) as orders_count, SUM(price_paid) as revenue FROM orders WHERE created_at >= ? AND created_at <= ? GROUP BY destination");
    $stmt_dest->execute($params);
    $report_data['destination_summary'] = $stmt_dest->fetchAll(PDO::FETCH_ASSOC);

    // 3. Commandes et revenus par catégorie
    $stmt_cat = $pdo->prepare("SELECT category, COUNT(id) as orders_count, SUM(price_paid) as revenue FROM orders WHERE created_at >= ? AND created_at <= ? GROUP BY category ORDER BY revenue DESC");
    $stmt_cat->execute($params);
    $report_data['category_summary'] = $stmt_cat->fetchAll(PDO::FETCH_ASSOC);

    // 4. Revenus mensuels
    $stmt_monthly = $pdo->prepare("SELECT DATE_FORMAT(created_at, '%Y-%m') as month, SUM(price_paid) as revenue FROM orders WHERE created_at >= ? AND created_at <= ? GROUP BY month ORDER BY month ASC");
    $stmt_monthly->execute($params);
    $report_data['monthly_revenue'] = $stmt_monthly->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    ob_end_clean();
    error_log("Erreur lors de la récupération des données du rapport annuel pour PDF: " . $e->getMessage());
    die("Erreur lors de la génération du rapport PDF.");
}

// --- Génération du PDF ---
class PDF_AnnualReport extends FPDF {
    private $year;
    public $widths = [60, 60, 70]; // Valeurs par défaut pour éviter les erreurs

    function __construct($orientation = 'P', $unit = 'mm', $size = 'A4', $year) {
        parent::__construct($orientation, $unit, $size);
        $this->year = $year;
    }

    function Header() {
        // Vérification de l'existence de l'image avant insertion
        if (file_exists('img/glocar.jpeg')) {
            // Note: Si vous utilisez encore la version "Mini-FPDF", commentez la ligne suivante
            $this->Image('img/glocar.jpeg', 10, 8, 33);
        }
        $this->SetFont('Arial', 'B', 16);
        $this->Cell(0, 20, convert_to_fpdf_encoding('GLOCAR Logistics - Rapport Annuel'), 0, 1, 'C');
        $this->SetFont('Arial', '', 12);
        $this->Cell(0, 5, convert_to_fpdf_encoding('Année : ' . $this->year), 0, 1, 'C');
        $this->Cell(0, 5, convert_to_fpdf_encoding('Date du rapport : ' . date('d/m/Y')), 0, 1, 'C');
        $this->Ln(10);
    }

    function Footer() {
        $this->SetY(-25);
        $this->SetFont('Arial', '', 8);
        $this->Cell(0, 10, convert_to_fpdf_encoding('GLOCAR Logistics - L\'importation simplifiée vers la RDC'), 0, 1, 'C');
        $this->SetY(-15);
        $this->SetFont('Arial', 'I', 8);
        $this->Cell(0, 10, 'Page ' . $this->PageNo() . '/{nb}', 0, 0, 'C');
    }

    function ChapterTitle($title) {
        $this->SetFont('Arial', 'B', 14);
        $this->SetFillColor(230, 230, 230);
        $this->Cell(0, 10, convert_to_fpdf_encoding($title), 0, 1, 'L', true);
        $this->Ln(5);
    }

    function TableHeader($headers) {
        $this->SetFont('Arial', 'B', 10);
        foreach ($headers as $i => $header) {
            $this->Cell($this->widths[$i], 7, convert_to_fpdf_encoding($header), 1, 0, 'C');
        }
        $this->Ln();
    }

    function TableRow($data) {
        $this->SetFont('Arial', '', 10);
        foreach ($data as $i => $item) {
            $this->Cell($this->widths[$i], 6, convert_to_fpdf_encoding($item), 1, 0, 'C');
        }
        $this->Ln();
    }
}

// --- Traitement des images de graphiques (si présentes) ---
function saveChartImage($base64Data) {
    if (empty($base64Data)) return null;
    $data = str_replace('data:image/png;base64,', '', $base64Data);
    $data = str_replace(' ', '+', $data);
    $decodedData = base64_decode($data);
    $tempPath = 'uploads/temp_chart_' . uniqid() . '.png';
    if (!is_dir('uploads/')) mkdir('uploads/', 0777, true);
    file_put_contents($tempPath, $decodedData);
    return $tempPath;
}

$monthlyChartFile = saveChartImage($_POST['chart_monthly'] ?? null);
$destChartFile = saveChartImage($_POST['chart_destination'] ?? null);

$pdf = new PDF_AnnualReport('P', 'mm', 'A4', $selected_year);
$pdf->widths = [60, 60, 70]; // On s'assure qu'elles sont définies
$pdf->AliasNbPages();
$pdf->AddPage();

// Section 1: Résumé Global
$pdf->ChapterTitle('Résumé Global');
$pdf->SetFont('Arial', '', 12);
$pdf->Cell(0, 8, convert_to_fpdf_encoding('Total Commandes : ' . ($report_data['totals']['total_orders'] ?? 0)), 0, 1);
$pdf->Cell(0, 8, convert_to_fpdf_encoding('Revenus Totaux : ' . number_format($report_data['totals']['total_revenue'] ?? 0, 2) . ' $'), 0, 1);
$pdf->Ln(10);

// Message d'alerte si aucune donnée n'est trouvée pour l'année sélectionnée
if (($report_data['totals']['total_orders'] ?? 0) == 0) {
    $pdf->SetFont('Arial', 'B', 12);
    $pdf->SetTextColor(255, 59, 48); // Couleur rouge iOS pour attirer l'attention
    $pdf->Cell(0, 10, convert_to_fpdf_encoding('AVIS : Aucune donnée disponible pour l\'exercice ' . $selected_year), 0, 1, 'C');
    $pdf->SetTextColor(0, 0, 0); // Réinitialisation de la couleur
    $pdf->Ln(5);
}

// Ajout des graphiques si disponibles
// Réactivé car Composer installe la version gérant les flux binaires PNG
if ($monthlyChartFile && file_exists($monthlyChartFile)) {
    $pdf->ChapterTitle('Graphique des Revenus Mensuels');
    $pdf->Image($monthlyChartFile, 15, $pdf->GetY(), 180);
    $pdf->Ln(90);
}

// Section 2: Revenus par Destination
$pdf->ChapterTitle('Revenus par Destination');
$pdf->widths = [60, 60, 70]; // Définir les largeurs des colonnes
$pdf->TableHeader([convert_to_fpdf_encoding('Destination'), convert_to_fpdf_encoding('Commandes'), convert_to_fpdf_encoding('Revenus ($)')]);
if (!empty($report_data['destination_summary'])) {
    foreach ($report_data['destination_summary'] as $dest) {
        $pdf->TableRow([
            convert_to_fpdf_encoding($dest['destination']),
            convert_to_fpdf_encoding($dest['orders_count']),
            convert_to_fpdf_encoding(number_format($dest['revenue'], 2))
        ]);
    }
} else {
    $pdf->TableRow([convert_to_fpdf_encoding('-'), convert_to_fpdf_encoding('-'), convert_to_fpdf_encoding('-')]);
}
$pdf->Ln(10);

if ($destChartFile && file_exists($destChartFile)) {
    $pdf->ChapterTitle('Graphique de Répartition par Destination');
    $pdf->Image($destChartFile, 50, $pdf->GetY(), 110);
    $pdf->Ln(80);
}

// Section 3: Répartition par Catégorie
$pdf->ChapterTitle('Répartition par Catégorie');
$pdf->widths = [60, 60, 70]; // Définir les largeurs des colonnes
$pdf->TableHeader([convert_to_fpdf_encoding('Catégorie'), convert_to_fpdf_encoding('Commandes'), convert_to_fpdf_encoding('Revenus ($)')]);
if (!empty($report_data['category_summary'])) {
    foreach ($report_data['category_summary'] as $cat) {
        $pdf->TableRow([
            convert_to_fpdf_encoding($cat['category']),
            convert_to_fpdf_encoding($cat['orders_count']),
            convert_to_fpdf_encoding(number_format($cat['revenue'], 2))
        ]);
    }
} else {
    $pdf->TableRow([convert_to_fpdf_encoding('-'), convert_to_fpdf_encoding('-'), convert_to_fpdf_encoding('-')]);
}
$pdf->Ln(10);

// Section 4: Revenus Mensuels
$pdf->ChapterTitle('Revenus Mensuels');
$pdf->widths = [95, 95]; // Définir les largeurs des colonnes
$pdf->TableHeader([convert_to_fpdf_encoding('Mois'), convert_to_fpdf_encoding('Revenus ($)')]);
if (!empty($report_data['monthly_revenue'])) {
    foreach ($report_data['monthly_revenue'] as $month_data) {
        $pdf->TableRow([
            convert_to_fpdf_encoding(date('F Y', strtotime($month_data['month']))), // Ex: "January 2024"
            convert_to_fpdf_encoding(number_format($month_data['revenue'], 2))
        ]);
    }
} else {
    $pdf->TableRow([convert_to_fpdf_encoding('-'), convert_to_fpdf_encoding('-')]);
}
$pdf->Ln(10);

// Nettoyage des fichiers temporaires
if ($monthlyChartFile && file_exists($monthlyChartFile)) unlink($monthlyChartFile);
if ($destChartFile && file_exists($destChartFile)) unlink($destChartFile);

// Section 5: Informations de Traçabilité (Détails du fichier)
$pdf->Ln(10);
$pdf->ChapterTitle('Informations sur le fichier exporté');
$pdf->SetFont('Arial', '', 10);
$pdf->SetTextColor(100, 100, 100); // Texte gris pour un aspect métadonnées

$pdf->Cell(0, 6, convert_to_fpdf_encoding('Document généré par : ' . $_SESSION['username'] . ' (Administrateur Principal)'), 0, 1);
$pdf->Cell(0, 6, convert_to_fpdf_encoding('Date et Heure d\'exportation : ' . date('d/m/Y H:i:s')), 0, 1);
$pdf->Cell(0, 6, convert_to_fpdf_encoding('Critères de sélection : Exercice annuel ' . $selected_year), 0, 1);
$pdf->Cell(0, 6, convert_to_fpdf_encoding('ID de session d\'export : ' . session_id()), 0, 1);
$pdf->Cell(0, 6, convert_to_fpdf_encoding('Source : Système de Gestion GLOCAR Logistics - Audit Interne'), 0, 1);
$pdf->SetTextColor(0, 0, 0); // Reset de la couleur pour les futurs ajouts

// Enregistrement de l'action dans les logs
logAdminAction("Génération Rapport Annuel PDF", "Rapport annuel {$selected_year} généré par {$_SESSION['username']}.");

ob_end_clean(); // Nettoie le tampon avant l'envoi final
$pdf->Output('D', 'Rapport_Annuel_GLOCAR_' . $selected_year . '.pdf');
exit();
?>