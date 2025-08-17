<?php
// Secure session handling
require_once "../app/auth.php";
checkLogin();
require_once "../app/config.php";
require_once "../lib/fpdf/fpdf.php"; // FPDF library path

class PDF extends FPDF {
    // Page header
    function Header() {
        // Arial bold 14
        $this->SetFont('Arial', 'B', 14);
        // Title
        $this->Cell(0, 10, 'Items Inventory Report', 0, 1, 'C');
        // Line break
        $this->Ln(10);
    }

    // Page footer
    function Footer() {
        // Position at 1.5 cm from bottom
        $this->SetY(-15);
        // Arial italic 8
        $this->SetFont('Arial', 'I', 8);
        // Page number
        $this->Cell(0, 10, 'Page ' . $this->PageNo() . '/{nb}', 0, 0, 'C');
    }

    // A function to draw the table
    function ImprovedTable($header, $data) {
        // Column widths
        $w = [60, 40, 40, 40];
        // Header
        $this->SetFont('Arial', 'B', 12);
        for ($i = 0; $i < count($header); $i++) {
            $this->Cell($w[$i], 7, $header[$i], 1, 0, 'C');
        }
        $this->Ln();
        
        // Data
        $this->SetFont('Arial', '', 12);
        foreach ($data as $row) {
            $this->Cell($w[0], 6, $row['name'], 'LR');
            $this->Cell($w[1], 6, $row['category_name'], 'LR');
            $this->Cell($w[2], 6, $row['current_stock'], 'LR', 0, 'C');
            $this->Cell($w[3], 6, $row['reorder_level'], 'LR', 0, 'C');
            $this->Ln();
        }
        // Closing line
        $this->Cell(array_sum($w), 0, '', 'T');
    }
}

// Get the filter values from the URL
$category_id = $_GET['category_id'] ?? '';
$stock_status = $_GET['stock_status'] ?? '';

// Instantiate and configure PDF
$pdf = new PDF();
$pdf->AliasNbPages(); // Required for page number footer
$pdf->AddPage();

// Fetch items data with category name
try {
    // Start building the SQL query dynamically
    $sql = "
        SELECT i.name, c.name AS category_name, i.current_stock, i.reorder_level
        FROM items i
        LEFT JOIN categories c ON i.category_id = c.id
    ";

    $where_clauses = [];
    $params = [];

    if (!empty($category_id)) {
        $where_clauses[] = "i.category_id = ?";
        $params[] = $category_id;
    }

    if ($stock_status === 'low_stock') {
        $where_clauses[] = "i.current_stock <= i.reorder_level";
    } else if ($stock_status === 'stocked') {
        $where_clauses[] = "i.current_stock > i.reorder_level";
    }

    if (!empty($where_clauses)) {
        $sql .= " WHERE " . implode(" AND ", $where_clauses);
    }
    
    $sql .= " ORDER BY i.name";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Header for the PDF table
    $header = ['Item', 'Category', 'Stock', 'Reorder Level'];
    
    // Call the function to draw the table
    $pdf->ImprovedTable($header, $items);
    
    // Output the PDF to the browser for download
    $pdf->Output('D', 'items_report_filtered.pdf');

} catch (PDOException $e) {
    // Handle database errors
    die("Error fetching data for PDF: " . $e->getMessage());
}
