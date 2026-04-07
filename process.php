<?php
require_once 'db.php';
header('Content-Type: application/json');
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action']) && $_GET['action'] === 'get_next_invoice') {
    $stmt = $pdo->query("SELECT invoice_number FROM invoice ORDER BY id DESC LIMIT 1");
    $lastInvoice = $stmt->fetch();
    
    $nextInvoiceNum = 'INV-1001'; // Default starting invoice number
    if ($lastInvoice && preg_match('/INV-(\d+)/', $lastInvoice['invoice_number'], $matches)) {
        $nextInvoiceNum = 'INV-' . ($matches[1] + 1);
    }
    
    echo json_encode(['success' => true, 'invoice_number' => $nextInvoiceNum]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action']) && $_GET['action'] === 'fetch_customer') {
    $mobile = $_GET['mobile'];

    $stmt = $pdo->prepare("SELECT customer_name, customer_address, gst_number FROM customer WHERE mobile_number = ?");
    $stmt->execute([$mobile]);
    $customer = $stmt->fetch();

    if ($customer) {
        echo json_encode(['success' => true, 'data' => $customer]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Customer not found']);
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_invoice') {
    
    $invoice_number = $_POST['invoice_number'] ?? '';
    
    $customer_mobile = $_POST['customer_mobile'] ?? '';
    $customer_name = $_POST['customer_name'] ?? '';
    $customer_address = $_POST['customer_address'] ?? '';
    $gst_number = $_POST['gst_number'] ?? '';
    
    // Arrays sent from the dynamically generated rows
    $products = $_POST['product'] ?? [];
    $rates = $_POST['rate'] ?? [];
    $quantities = $_POST['quantity'] ?? [];
    $totals = $_POST['total'] ?? [];
    $gst_slabs = $_POST['gst_slab'] ?? [];
    $total_prices = $_POST['total_price'] ?? [];

    if(empty($invoice_number) || empty($products)) {
        echo json_encode(['success' => false, 'message' => 'Invoice Number and at least one product are required.']);
        exit;
    }

    try {
        $pdo->beginTransaction();

        // Save or update customer details so they can be auto-fetched next time
        if (!empty($customer_mobile)) {
            $stmtCustomer = $pdo->prepare("INSERT INTO customer (mobile_number, customer_name, customer_address, gst_number) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE customer_name = VALUES(customer_name), customer_address = VALUES(customer_address), gst_number = VALUES(gst_number)");
            $stmtCustomer->execute([$customer_mobile, $customer_name, $customer_address, $gst_number]);
        }

        $stmt = $pdo->prepare("INSERT INTO invoice (invoice_number, product, rate, quantity, total, gst_slab, total_price) 
                               VALUES (?, ?, ?, ?, ?, ?, ?)");

        for ($i = 0; $i < count($products); $i++) {
            $stmt->execute([
                $invoice_number,
                $products[$i],
                $rates[$i],
                $quantities[$i],
                $totals[$i],
                $gst_slabs[$i],
                $total_prices[$i]
            ]);
        }

        $pdo->commit();
        
        echo json_encode(['success' => true, 'message' => "Invoice $invoice_number successfully saved!"]);
    } catch (Exception $e) {
        // Rollback on error
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Failed to save invoice: ' . $e->getMessage()]);
    }
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid request']);
?>