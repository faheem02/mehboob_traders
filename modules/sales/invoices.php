<?php
require_once dirname(__DIR__, 2) . '/includes/functions.php';
$page_title = 'Invoices (Sales)';
require_once dirname(__DIR__, 2) . '/includes/auth.php';
requireRole(['admin','order_booker']);

$bank_accounts = $pdo->query("SELECT id, account_name, bank_name FROM bank_accounts WHERE status = 1 ORDER BY id")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'receive_invoice_payment') {
    $sale_id = (int)($_POST['sale_id'] ?? 0);
    $customer_id = (int)($_POST['customer_id'] ?? 0);
    $amount = (float)($_POST['amount'] ?? 0);
    $discount = (float)($_POST['discount'] ?? 0);
    if ($discount < 0) $discount = 0;
    if ($amount < 0) $amount = 0;
    $payment_method = in_array($_POST['payment_method'] ?? '', ['cash','bank'], true) ? $_POST['payment_method'] : 'cash';
    $bank_id = ($payment_method === 'bank') ? (!empty($_POST['bank_account_id']) ? (int)$_POST['bank_account_id'] : null) : null;
    $receipt_date = !empty($_POST['receipt_date']) ? trim($_POST['receipt_date']) : date('Y-m-d');
    $description = trim($_POST['description'] ?? '');

    $return_query = trim($_POST['return_query'] ?? '');
    $redirect_url = 'invoices.php' . ($return_query !== '' ? '?' . ltrim($return_query, '?') : '');

    $sale = getById('sales', $sale_id);
    if (!$sale) {
        redirect($redirect_url, 'Invoice not found', 'error');
    }
    if (!isAdmin() && (int)$sale['created_by'] !== (int)$_SESSION['user_id']) {
        redirect($redirect_url, 'You can only receive payment for your own invoices', 'error');
    }
    if ((float)$sale['due_amount'] <= 0) {
        redirect($redirect_url, 'Invoice #' . $sale['invoice_no'] . ' is already fully paid.', 'warning');
    }
    if ($amount <= 0 && $discount <= 0) {
        redirect($redirect_url, 'Enter a valid payment amount or discount', 'error');
    }
    if ($discount > (float)$sale['due_amount'] + 0.01) {
        redirect($redirect_url, 'Discount cannot exceed remaining due (PKR ' . formatCurrency($sale['due_amount']) . ')', 'error');
    }

    $customer = getById('customers', $customer_id ?: $sale['customer_id']);
    $customer_name = $customer ? $customer['full_name'] : 'Customer';

    $pdo->beginTransaction();
    try {
        $invoice_tag = ' (Invoice #' . $sale['invoice_no'] . ')';

        // 1. Apply additional settlement discount if entered
        if ($discount > 0) {
            $new_discount = (float)($sale['discount_amount'] ?? 0) + $discount;
            $new_total = max(0, (float)$sale['total_amount'] - $discount);
            $pdo->prepare("UPDATE sales SET discount_amount = ?, total_amount = ?, updated_at = ? WHERE id = ?")
                ->execute([$new_discount, $new_total, date('Y-m-d'), $sale_id]);
        }

        // 2. Insert customer receipt & record cash/bank inflow if amount > 0
        $receipt_id = null;
        if ($amount > 0) {
            $receipt_desc = $description ?: ('Customer payment' . $invoice_tag . ($discount > 0 ? ' [Discount PKR ' . formatCurrency($discount) . ']' : ''));
            $receipt_id = insert('customer_receipts', [
                'customer_id'     => (int)$sale['customer_id'],
                'sale_id'         => $sale_id,
                'amount'          => $amount,
                'payment_method'  => $payment_method,
                'bank_account_id' => $bank_id,
                'description'     => $receipt_desc,
                'receipt_date'    => $receipt_date,
                'created_by'      => $_SESSION['user_id'],
                'created_at'      => date('Y-m-d'),
            ]);

            $inflow_desc = 'Customer receipt: ' . $customer_name . $invoice_tag . ' (PKR ' . formatCurrency($amount) . ')';
            if ($payment_method === 'bank') {
                recordBankInflow($pdo, $receipt_date, $amount, $inflow_desc, 'customer_receipt', $receipt_id, $_SESSION['user_id'], $bank_id);
            } else {
                recordCashInflow($pdo, $receipt_date, $amount, $inflow_desc, 'customer_receipt', $receipt_id, $_SESSION['user_id']);
            }
        }

        syncCustomerSalesPayments($pdo, (int)$sale['customer_id']);
        updateCustomerBalance($pdo, (int)$sale['customer_id']);

        $log_parts = [];
        if ($amount > 0) $log_parts[] = 'Amount PKR ' . formatCurrency($amount);
        if ($discount > 0) $log_parts[] = 'Discount PKR ' . formatCurrency($discount);
        logActivity($pdo, 'receive', 'customer', (int)$sale['customer_id'], 'Payment received for ' . $customer_name . $invoice_tag . ': ' . implode(', ', $log_parts));

        $pdo->commit();

        $flash_msg = 'Payment recorded successfully for Invoice #' . $sale['invoice_no'];
        if ($amount > 0 && $discount > 0) {
            $flash_msg = 'Payment of PKR ' . formatCurrency($amount) . ' and Discount of PKR ' . formatCurrency($discount) . ' recorded for Invoice #' . $sale['invoice_no'];
        } elseif ($discount > 0) {
            $flash_msg = 'Discount of PKR ' . formatCurrency($discount) . ' applied to Invoice #' . $sale['invoice_no'];
        } elseif ($amount > 0) {
            $flash_msg = 'Payment of PKR ' . formatCurrency($amount) . ' received successfully for Invoice #' . $sale['invoice_no'];
        }
        redirect($redirect_url, $flash_msg);
    } catch (Exception $e) {
        $pdo->rollBack();
        redirect($redirect_url, 'Error receiving payment: ' . $e->getMessage(), 'error');
    }
}

$today = date('Y-m-d');
$has_filter_qs = isset($_GET['from']) || isset($_GET['to']) || isset($_GET['date_mode']) || isset($_GET['salesman_id']) || isset($_GET['area']) || isset($_GET['q']) || isset($_GET['sale_type']) || isset($_GET['type']) || isset($_GET['order_booker_id']);
$from = isset($_GET['from']) ? trim($_GET['from']) : ($has_filter_qs ? '' : $today);
$to   = isset($_GET['to'])   ? trim($_GET['to'])   : ($has_filter_qs ? '' : $today);
$date_mode = trim($_GET['date_mode'] ?? 'delivery');
if (!in_array($date_mode, ['booking', 'delivery'], true)) $date_mode = 'delivery';
$filter_date_sql = $date_mode === 'booking' ? 's.sale_date' : 'COALESCE(s.delivery_date, s.sale_date)';
$sup = $_GET['salesman_id'] ?? '';
$area = trim($_GET['area'] ?? '');
$q = trim($_GET['q'] ?? '');
$sale_type = trim($_GET['sale_type'] ?? ($_GET['type'] ?? ''));
if ($sale_type !== '' && !in_array($sale_type, ['counter', 'shop'], true)) {
    $sale_type = '';
}
$area_options = isAdmin() ? allKnownAreas($pdo) : (array)currentUserAreas($pdo);
if ($area !== '' && !in_array($area, $area_options, true)) { $area = ''; }

// Order bookers for the filter (admin only - bookers are already scoped to their own sales)
$all_order_bookers = isAdmin()
    ? $pdo->query("SELECT id, full_name, username FROM users WHERE role = 'order_booker' AND status = 1 ORDER BY full_name ASC")->fetchAll()
    : [];

// Multi-select: accept a single id (old links) or a list of ids (checkbox filter),
// then keep only ids that are real active order bookers.
$ob_ids = normalizeIdList($_GET['order_booker_id'] ?? []);
$ob_ids = array_values(array_intersect($ob_ids, array_map('intval', array_column($all_order_bookers, 'id'))));
$ob_names = [];
foreach ($all_order_bookers as $obk) {
    if (in_array((int)$obk['id'], $ob_ids, true)) $ob_names[] = $obk['full_name'];
}
$ob_name = implode(', ', $ob_names);

// Active salesmen / delivery men for the filter
$all_salesmen = $pdo->query("
    SELECT id, full_name, phone, area
    FROM employees
    WHERE (employee_type = 'salesman' OR employee_type IN ('delivery_man', 'driver', 'delivery_boy') OR (employee_type NOT IN ('order_booker', 'loader') AND user_id IS NULL))
      AND status = 1
    ORDER BY full_name ASC
")->fetchAll();

// The Delivery List is a single-day sheet - carry the invoice filter's day across to it
$pack_date = $from !== '' ? $from : ($to !== '' ? $to : '');

// Count query for quick filter pills (All, Counter Sales, Shop Orders) reflecting current filters except sale_type
$count_sql = "SELECT 
    COUNT(*) AS total_count,
    SUM(CASE WHEN LOWER(c.area) = 'counter' THEN 1 ELSE 0 END) AS counter_count
    FROM sales s
    LEFT JOIN customers c ON s.customer_id = c.id
    LEFT JOIN employees e ON s.salesman_id = e.id
    LEFT JOIN users u ON s.created_by = u.id
    WHERE 1=1";
$count_params = [];
if ($from) { $count_sql .= " AND $filter_date_sql >= ?"; $count_params[] = $from; }
if ($to) { $count_sql .= " AND $filter_date_sql <= ?"; $count_params[] = $to; }
if ($sup !== '') { $count_sql .= " AND s.salesman_id = ?"; $count_params[] = $sup; }
if ($area !== '') { $count_sql .= " AND LOWER(c.area) = LOWER(?)"; $count_params[] = $area; }
if (!isAdmin()) {
    $count_sql .= " AND s.created_by = ?";
    $count_params[] = (int)$_SESSION['user_id'];
} elseif ($ob_ids) {
    $count_sql .= " AND s.created_by IN (" . implode(',', array_fill(0, count($ob_ids), '?')) . ")";
    $count_params = array_merge($count_params, $ob_ids);
}
if ($q !== '') {
    $count_sql .= " AND (s.invoice_no LIKE ? OR c.full_name LIKE ? OR e.full_name LIKE ? OR u.full_name LIKE ? OR c.area LIKE ?)";
    $count_params = array_merge($count_params, ["%$q%", "%$q%", "%$q%", "%$q%", "%$q%"]);
}
$count_stmt = $pdo->prepare($count_sql);
$count_stmt->execute($count_params);
$count_row = $count_stmt->fetch();
$total_invoices_count = (int)($count_row['total_count'] ?? 0);
$counter_invoices_count = (int)($count_row['counter_count'] ?? 0);
$shop_invoices_count = max(0, $total_invoices_count - $counter_invoices_count);

$sql = "SELECT s.*, c.full_name, c.area AS customer_area, e.full_name AS salesman_name, u.full_name AS order_taker,
        CASE WHEN LOWER(c.area) = 'counter' THEN 1 ELSE 0 END AS is_counter,
        (SELECT COALESCE(SUM(si.quantity), 0) FROM sale_items si WHERE si.sale_id = s.id) AS total_quantity_boxes,
        (SELECT COALESCE(SUM(si.quantity / GREATEST(COALESCE(p.boxes_per_carton, 1), 1)), 0)
         FROM sale_items si JOIN products p ON p.id = si.product_id WHERE si.sale_id = s.id) AS total_quantity_cartons,
        (SELECT COALESCE(SUM(COALESCE(si.cost_price, p.purchase_price / GREATEST(COALESCE(p.boxes_per_carton,1),1)) * si.quantity), 0)
         FROM sale_items si JOIN products p ON si.product_id = p.id WHERE si.sale_id = s.id) AS total_cost
        FROM sales s
        LEFT JOIN customers c ON s.customer_id = c.id
        LEFT JOIN employees e ON s.salesman_id = e.id
        LEFT JOIN users u ON s.created_by = u.id
        WHERE 1=1";
$params = [];
if ($from) { $sql .= " AND $filter_date_sql >= ?"; $params[] = $from; }
if ($to) { $sql .= " AND $filter_date_sql <= ?"; $params[] = $to; }
if ($sup !== '') { $sql .= " AND s.salesman_id = ?"; $params[] = $sup; }
if ($area !== '') { $sql .= " AND LOWER(c.area) = LOWER(?)"; $params[] = $area; }
if ($sale_type === 'counter') {
    $sql .= " AND LOWER(c.area) = 'counter'";
} elseif ($sale_type === 'shop') {
    $sql .= " AND (LOWER(c.area) <> 'counter' OR c.area IS NULL)";
}
if (!isAdmin()) {
    $sql .= " AND s.created_by = ?";
    $params[] = (int)$_SESSION['user_id'];
} elseif ($ob_ids) {
    $sql .= " AND s.created_by IN (" . implode(',', array_fill(0, count($ob_ids), '?')) . ")";
    $params = array_merge($params, $ob_ids);
}
if ($q !== '') {
    $sql .= " AND (s.invoice_no LIKE ? OR c.full_name LIKE ? OR e.full_name LIKE ? OR u.full_name LIKE ? OR c.area LIKE ?)";
    $params = array_merge($params, ["%$q%", "%$q%", "%$q%", "%$q%", "%$q%"]);
}
$sql .= " ORDER BY COALESCE(s.delivery_date, s.sale_date) DESC, s.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$sales = $stmt->fetchAll();

$total_sales = 0; $total_paid = 0; $total_due = 0; $total_discount = 0; $total_cartons = 0;
$sale_ids = [];
foreach ($sales as $s) {
    if ($s['status'] != 'cancelled') {
        $total_sales += (float)$s['total_amount'];
        $total_paid += (float)$s['paid_amount'];
        $total_due += (float)$s['due_amount'];
        $total_discount += (float)($s['discount_amount'] ?? 0);
        $total_cartons += (float)($s['total_quantity_cartons'] ?? 0);
        $sale_ids[] = (int)$s['id'];
    }
}

$returns_by_sale = [];
$total_return = 0;
if (!empty($sale_ids)) {
    $placeholders = implode(',', array_fill(0, count($sale_ids), '?'));
    $ret_stmt = $pdo->prepare("
        SELECT COALESCE(sr.invoice_id, sr.sale_id) AS s_id, COALESCE(SUM(sr.total_amount), 0) AS ret_amt
        FROM sale_returns sr
        WHERE sr.status = 'Completed' AND (sr.invoice_id IN ($placeholders) OR sr.sale_id IN ($placeholders))
        GROUP BY s_id
    ");
    $ret_stmt->execute(array_merge($sale_ids, $sale_ids));
    foreach ($ret_stmt->fetchAll(PDO::FETCH_ASSOC) as $r_row) {
        $sid = (int)$r_row['s_id'];
        $ramt = (float)$r_row['ret_amt'];
        $returns_by_sale[$sid] = $ramt;
        $total_return += $ramt;
    }
}

$sales_name = '';
if ($sup !== '') {
    $sn = $pdo->prepare("SELECT full_name FROM employees WHERE id = ?");
    $sn->execute([$sup]);
    $sales_name = (string)$sn->fetchColumn();
}

$period_label = 'All invoices';
$period_desc = 'All dates';
if ($sale_type === 'counter') {
    $period_label = 'Counter Sales Record';
} elseif ($sale_type === 'shop') {
    $period_label = 'Shop Orders Record';
} elseif ($from || $to) {
    $period_label = 'Filtered invoices';
}
if ($from && $to) { $period_desc = formatDate($from) . ' to ' . formatDate($to); }
elseif ($from) { $period_desc = 'From ' . formatDate($from); }
elseif ($to) { $period_desc = 'Until ' . formatDate($to); }

$filter_note = [];
if ($sale_type === 'counter') $filter_note[] = 'Type: Counter Sales';
elseif ($sale_type === 'shop') $filter_note[] = 'Type: Shop Orders';
if ($sup !== '') $filter_note[] = 'Salesman: ' . $sales_name;
if ($ob_name !== '') $filter_note[] = 'Order taker: ' . $ob_name;
if ($area !== '') $filter_note[] = 'Area: ' . $area;
if ($q !== '') $filter_note[] = 'Search: ' . $q;
$filter_note = $filter_note ? ' &middot; ' . implode(' &middot; ', $filter_note) : '';

$printed_by = '';
if (!empty($_SESSION['user_id'])) {
    $pu = $pdo->prepare("SELECT full_name FROM users WHERE id = ?");
    $pu->execute([(int)$_SESSION['user_id']]);
    $printed_by = (string)$pu->fetchColumn();
}

$yesterday   = date('Y-m-d', strtotime('-1 day'));
$week_start  = date('Y-m-d', strtotime('-6 days'));
$month_start = date('Y-m-01');

$base_filter_params = [
    'from' => $from,
    'to'   => $to,
    'date_mode' => $date_mode,
];
if ($sup !== '') $base_filter_params['salesman_id'] = $sup;
if ($area !== '') $base_filter_params['area'] = $area;
if ($q !== '') $base_filter_params['q'] = $q;

// Helpers to build type / date preset filter links preserving other active filters
$make_type_url = function($type_val) use ($base_filter_params, $ob_ids) {
    $parts = [];
    foreach ($base_filter_params as $k => $v) {
        $parts[] = urlencode($k) . '=' . urlencode((string)$v);
    }
    foreach ($ob_ids as $oid) {
        $parts[] = 'order_booker_id[]=' . urlencode((string)$oid);
    }
    if ($type_val !== '') {
        $parts[] = 'sale_type=' . urlencode($type_val);
    }
    return 'invoices.php' . ($parts ? '?' . implode('&', $parts) : '');
};
$make_date_url = function($new_from, $new_to) use ($sup, $area, $q, $sale_type, $ob_ids, $date_mode) {
    $parts = [
        'from=' . urlencode((string)$new_from),
        'to=' . urlencode((string)$new_to),
        'date_mode=' . urlencode($date_mode),
    ];
    if ($sale_type !== '') $parts[] = 'sale_type=' . urlencode($sale_type);
    if ($sup !== '') $parts[] = 'salesman_id=' . urlencode($sup);
    if ($area !== '') $parts[] = 'area=' . urlencode($area);
    if ($q !== '') $parts[] = 'q=' . urlencode($q);
    foreach ($ob_ids as $oid) {
        $parts[] = 'order_booker_id[]=' . urlencode((string)$oid);
    }
    return 'invoices.php?' . implode('&', $parts);
};
$url_type_all = $make_type_url('');
$url_type_counter = $make_type_url('counter');
$url_type_shop = $make_type_url('shop');

$sum_qs = '';
$sum_parts = [];
if ($from) $sum_parts[] = 'from=' . urlencode($from);
if ($to) $sum_parts[] = 'to=' . urlencode($to);
if ($sup !== '') $sum_parts[] = 'salesman_id=' . urlencode($sup);
if ($sale_type !== '') $sum_parts[] = 'sale_type=' . urlencode($sale_type);
foreach ($ob_ids as $oid) { $sum_parts[] = 'order_booker_id[]=' . urlencode((string)$oid); }
if ($area !== '') $sum_parts[] = 'area=' . urlencode($area);
if ($q !== '') $sum_parts[] = 'q=' . urlencode($q);
if ($sum_parts) $sum_qs = '?' . implode('&', $sum_parts);

// Delivery List link - carries the date, area, order taker(s) and salesman across
$pack_parts = [];
if ($pack_date !== '') $pack_parts[] = 'date=' . urlencode($pack_date);
if ($area !== '') $pack_parts[] = 'area=' . urlencode($area);
foreach ($ob_ids as $oid) { $pack_parts[] = 'order_booker_id[]=' . urlencode((string)$oid); }
if ($sup !== '') $pack_parts[] = 'salesman_id=' . urlencode($sup);
$pack_qs = $pack_parts ? '?' . implode('&', $pack_parts) : '';
require_once dirname(__DIR__, 2) . '/includes/header.php';
?>

<style>
@media print {
  tfoot.report-tfoot {
    display: table-row-group !important;
    page-break-inside: avoid !important;
    break-inside: avoid !important;
  }
  tfoot.report-tfoot tr {
    page-break-inside: avoid !important;
    break-inside: avoid !important;
  }
  .report-table tr {
    page-break-inside: avoid !important;
    break-inside: avoid !important;
  }
  .report-table tr.invoice-paid {
    display: none !important;
  }
}
.invoice-action-compact {
  width: 30px;
  height: 30px;
  padding: 0;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 0.75rem;
  line-height: 1;
  vertical-align: middle;
}
.invoice-counter {
  background-color: rgba(245, 158, 11, 0.04);
}
.invoice-counter:hover {
  background-color: rgba(245, 158, 11, 0.09) !important;
}
</style>

<div class="card shadow">
  <div class="card-header d-flex flex-wrap justify-content-between align-items-center d-print-none">
    <h6>
      <i class="fas fa-file-invoice mr-1"></i>
      <?php if ($sale_type === 'counter'): ?>
        <span>Counter Sales</span>
      <?php elseif ($sale_type === 'shop'): ?>
        <span>Shop Orders</span>
      <?php else: ?>
        <span>Sales / Invoices</span>
      <?php endif; ?>
      (<span id="topHeaderCount"><?=count($sales)?></span>)
    </h6>
    <div class="d-flex flex-wrap">
      <a href="index.php" class="btn btn-sm btn-success mr-2"><i class="fas fa-plus"></i> New Sale</a>
      <?php if (isAdmin()): ?>
      <a href="order_booker_invoices.php" class="btn btn-sm btn-outline-info mr-2"><i class="fas fa-user-tag"></i> Order Booker Invoices</a>
      <a href="profit_report.php" class="btn btn-sm btn-outline-primary mr-2"><i class="fas fa-chart-line"></i> Profit Report</a>
      <a href="item_wise_report.php" class="btn btn-sm btn-outline-primary mr-2"><i class="fas fa-boxes"></i> Item-wise Report</a>
      <?php endif; ?>
      <a href="customer_summary.php<?=$sum_qs?>" class="btn btn-sm btn-outline-success mr-2"><i class="fas fa-chart-bar"></i> Summary</a>
      <button type="button" class="btn btn-sm btn-primary" onclick="window.print()"><i class="fas fa-print"></i> Print</button>
    </div>
  </div>
  <div class="card-body">

    <div class="report-sheet d-none d-print-block">
      <div class="report-head">
        <div class="report-brand-line">
          <div class="report-brand">
            <div class="report-brand-name">Mehboob Traders</div>
            <div class="report-brand-sub">Wholesale Business &middot; Lahore, Pakistan &middot; GST No: --</div>
          </div>
          <div class="report-title-box">
            <div class="report-title">Sale Invoices Record</div>
            <div class="report-meta"><?=$period_label?>: <?=$period_desc?><?=$filter_note?></div>
          </div>
        </div>
      </div>

      <table class="report-summary-table">
        <tr>
          <td class="rs-cell"><span class="rs-label">Total Invoices</span><span class="rs-val"><?=count($sales)?></span></td>
          <td class="rs-cell"><span class="rs-label">Total Sales</span><span class="rs-val">PKR <?=formatCurrency($total_sales)?><?php if ($total_return > 0): ?><br><small style="color:#b91c1c;">(Net: PKR <?=formatCurrency($total_sales - $total_return)?>)</small><?php endif; ?></span></td>
          <td class="rs-cell"><span class="rs-label">Total Paid</span><span class="rs-val" style="color:#0f766e;">PKR <?=formatCurrency($total_paid)?></span></td>
          <td class="rs-cell"><span class="rs-label">Total Due</span><span class="rs-val" style="color:#b91c1c;">PKR <?=formatCurrency($total_due)?></span></td>
        </tr>
      </table>
    </div>

    <!-- Filters & Live Search Bar -->
    <div class="card bg-light border shadow-sm mb-3 d-print-none">
      <div class="card-body py-3 px-3">
        <!-- Quick Sale Type Filter Pills & Top Actions Bar -->
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 pb-2 border-bottom">
          <div class="d-flex flex-wrap align-items-center mb-2 mb-md-0">
            <span class="small font-weight-bold text-muted text-uppercase mr-2"><i class="fas fa-filter text-primary mr-1"></i> Filter:</span>
            <div class="btn-group btn-group-sm shadow-sm" role="group">
              <a href="<?=$url_type_all?>" class="btn <?= $sale_type === '' ? 'btn-primary font-weight-bold' : 'btn-outline-secondary bg-white' ?>">
                <i class="fas fa-list mr-1"></i> All Sales <span class="badge <?= $sale_type === '' ? 'badge-light text-primary' : 'badge-secondary' ?> ml-1"><?=$total_invoices_count?></span>
              </a>
              <a href="<?=$url_type_counter?>" class="btn <?= $sale_type === 'counter' ? 'btn-warning text-dark font-weight-bold' : 'btn-outline-warning text-dark bg-white' ?>" title="View direct counter walk-in sales">
                <i class="fas fa-cash-register mr-1 text-warning"></i> Counter Sales <span class="badge <?= $sale_type === 'counter' ? 'badge-dark text-warning' : 'badge-warning text-dark' ?> ml-1"><?=$counter_invoices_count?></span>
              </a>
              <a href="<?=$url_type_shop?>" class="btn <?= $sale_type === 'shop' ? 'btn-info text-white font-weight-bold' : 'btn-outline-info bg-white' ?>" title="View route delivery shop orders">
                <i class="fas fa-store mr-1 text-info"></i> Shop Orders <span class="badge <?= $sale_type === 'shop' ? 'badge-light text-info' : 'badge-info' ?> ml-1"><?=$shop_invoices_count?></span>
              </a>
            </div>
          </div>
          <div class="d-flex flex-wrap align-items-center">
            <span class="small font-weight-bold text-muted mr-2">Range:</span>
            <a href="<?=htmlspecialchars($make_date_url($today, $today))?>" class="btn btn-sm <?= ($from === $today && $to === $today) ? 'btn-primary' : 'btn-outline-secondary bg-white' ?> mr-1 py-0 px-2">Today</a>
            <a href="<?=htmlspecialchars($make_date_url($yesterday, $yesterday))?>" class="btn btn-sm <?= ($from === $yesterday && $to === $yesterday) ? 'btn-primary' : 'btn-outline-secondary bg-white' ?> mr-1 py-0 px-2">Yesterday</a>
            <a href="<?=htmlspecialchars($make_date_url($week_start, $today))?>" class="btn btn-sm <?= ($from === $week_start && $to === $today) ? 'btn-primary' : 'btn-outline-secondary bg-white' ?> mr-1 py-0 px-2">7 Days</a>
            <a href="<?=htmlspecialchars($make_date_url($month_start, $today))?>" class="btn btn-sm <?= ($from === $month_start && $to === $today) ? 'btn-primary' : 'btn-outline-secondary bg-white' ?> mr-1 py-0 px-2">This Month</a>
            <a href="<?=htmlspecialchars($make_date_url('', ''))?>" class="btn btn-sm <?= ($from === '' && $to === '') ? 'btn-dark' : 'btn-outline-secondary bg-white' ?> mr-2 py-0 px-2">All Dates</a>
            <?php if ($from !== $today || $to !== $today || $area || $q || $ob_ids || $sale_type !== '' || $sup !== ''): ?>
            <a href="invoices.php" class="btn btn-sm btn-outline-danger mr-2" title="Reset to Today"><i class="fas fa-undo mr-1"></i> Reset</a>
            <?php endif; ?>
            <a href="packlist.php<?=$pack_qs?>" class="btn btn-sm btn-success text-nowrap" target="_blank" title="Print Delivery List"><i class="fas fa-print mr-1"></i> Delivery List</a>
          </div>
        </div>

        <form method="get" id="filterForm" class="row g-2 align-items-end">
          <input type="hidden" name="sale_type" id="filterSaleType" value="<?=htmlspecialchars($sale_type)?>">
          <div class="col-lg-2 col-md-6 mb-2 mb-lg-0">
            <label class="small font-weight-bold text-muted mb-1 d-block"><i class="fas fa-search text-primary"></i> Search</label>
            <div class="input-group">
              <input type="text" id="liveInvoiceSearch" name="q" class="form-control" style="height: 38px;" placeholder="Search invoice #, customer..." value="<?=htmlspecialchars($q)?>" autocomplete="off" autocorrect="off" spellcheck="false">
              <div class="input-group-append">
                <button type="button" class="btn btn-outline-secondary bg-white" id="clearSearchBtn" title="Clear Search" <?= $q === '' ? 'style="display:none;"' : '' ?>><i class="fas fa-times"></i></button>
              </div>
            </div>
          </div>
          <div class="col-lg-2 col-md-3 col-6 mb-2 mb-lg-0">
            <label class="small font-weight-bold text-muted mb-1 d-block"><i class="far fa-calendar-alt"></i> From Date</label>
            <input type="date" name="from" class="form-control" style="height: 38px;" value="<?=htmlspecialchars($from)?>" onchange="document.getElementById('filterForm').submit();">
          </div>
          <div class="col-lg-2 col-md-3 col-6 mb-2 mb-lg-0">
            <label class="small font-weight-bold text-muted mb-1 d-block"><i class="far fa-calendar-alt"></i> To Date</label>
            <input type="date" name="to" class="form-control" style="height: 38px;" value="<?=htmlspecialchars($to)?>" onchange="document.getElementById('filterForm').submit();">
          </div>
          <div class="col-lg-2 col-md-4 col-6 mb-2 mb-lg-0">
            <label class="small font-weight-bold text-muted mb-1 d-block"><i class="fas fa-calendar-check text-primary"></i> Filter Dates By</label>
            <select name="date_mode" class="form-control" style="height: 38px;" onchange="document.getElementById('filterForm').submit();">
              <option value="delivery" <?= $date_mode === 'delivery' ? 'selected' : '' ?>>Delivery Date</option>
              <option value="booking" <?= $date_mode === 'booking' ? 'selected' : '' ?>>Booking Date</option>
            </select>
          </div>
          <div class="col-lg-2 col-md-4 col-6 mb-2 mb-lg-0">
            <label class="small font-weight-bold text-muted mb-1 d-block"><i class="fas fa-cash-register text-warning"></i> Sale Type</label>
            <select class="form-control" style="height: 38px;" onchange="document.getElementById('filterSaleType').value = this.value; document.getElementById('filterForm').submit();">
              <option value="" <?= $sale_type === '' ? 'selected' : '' ?>>-- All Types --</option>
              <option value="counter" <?= $sale_type === 'counter' ? 'selected' : '' ?>>Counter Sales</option>
              <option value="shop" <?= $sale_type === 'shop' ? 'selected' : '' ?>>Shop Orders</option>
            </select>
          </div>
          <div class="col-lg-2 col-md-4 col-6 mb-2 mb-lg-0">
            <label class="small font-weight-bold text-muted mb-1 d-block"><i class="fas fa-map-marker-alt text-danger"></i> Area</label>
            <select name="area" class="form-control" style="height: 38px;" onchange="document.getElementById('filterForm').submit();">
              <option value="">-- All Areas --</option>
              <?php foreach ($area_options as $ar): ?>
              <option value="<?=htmlspecialchars($ar)?>" <?= $area === $ar ? 'selected' : '' ?>><?=htmlspecialchars($ar)?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <?php if (isAdmin()): ?>
          <div class="col-lg-2 col-md-4 col-6 mb-2 mb-lg-0">
            <label class="small font-weight-bold text-muted mb-1 d-block"><i class="fas fa-user-tag text-info"></i> Order Booker</label>
            <div class="dropdown w-100">
              <button class="btn btn-outline-secondary dropdown-toggle w-100 text-truncate text-left" type="button" id="obFilterBtn" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" style="height: 38px;" title="<?=htmlspecialchars($ob_name !== '' ? $ob_name : 'All Order Bookers')?>">
                <i class="fas fa-user-tag"></i> <span id="obFilterLabel"><?php if (!$ob_ids) { echo '-- All Order Bookers --'; } elseif (count($ob_ids) === 1) { echo htmlspecialchars($ob_name); } else { echo count($ob_ids) . ' Selected'; } ?></span>
              </button>
              <div class="dropdown-menu dropdown-menu-right p-0 w-100" style="min-width: 230px;">
                <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
                  <span class="small font-weight-bold text-muted text-uppercase">Order Bookers</span>
                  <a href="#" class="small text-primary" id="obFilterClear">Clear</a>
                </div>
                <div class="p-1" style="max-height: 210px; overflow-y: auto;">
                  <?php foreach ($all_order_bookers as $obk): ?>
                  <label class="d-flex align-items-center px-2 py-1 mb-0" style="cursor:pointer;">
                    <input class="form-check-input mr-2 mt-0 ob-filter-cb" type="checkbox" name="order_booker_id[]" value="<?=(int)$obk['id']?>" <?= in_array((int)$obk['id'], $ob_ids, true) ? 'checked' : '' ?>>
                    <span class="small text-truncate"><?=htmlspecialchars($obk['full_name'])?></span>
                  </label>
                  <?php endforeach; ?>
                  <?php if (!$all_order_bookers): ?>
                  <div class="small text-muted px-2 py-2">No active order bookers</div>
                  <?php endif; ?>
                </div>
                <div class="px-3 py-2 border-top">
                  <button type="submit" class="btn btn-primary btn-sm btn-block"><i class="fas fa-check mr-1"></i> Apply</button>
                </div>
              </div>
            </div>
          </div>
          <?php else: ?>
          <div class="col-lg-2 col-md-4 col-6 mb-2 mb-lg-0">
            <label class="small font-weight-bold text-muted mb-1 d-block"><i class="fas fa-filter text-primary"></i> Action</label>
            <button type="submit" class="btn btn-primary btn-block" style="height: 38px;"><i class="fas fa-check mr-1"></i> Apply</button>
          </div>
          <?php endif; ?>
          <div class="col-lg-2 col-md-4 col-6 mb-2 mb-lg-0">
            <label class="small font-weight-bold text-muted mb-1 d-block"><i class="fas fa-truck text-secondary"></i> Salesman / Delivery</label>
            <select name="salesman_id" class="form-control" style="height: 38px;" onchange="document.getElementById('filterForm').submit();">
              <option value="">-- All Salesmen --</option>
              <?php foreach ($all_salesmen as $sm): ?>
              <option value="<?=$sm['id']?>" <?= (string)$sup === (string)$sm['id'] ? 'selected' : '' ?>><?=htmlspecialchars($sm['full_name'])?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <?php if ($q || $from !== $today || $to !== $today || $sale_type || $area || !empty($ob_ids) || $sup !== ''): ?>
          <div class="col-auto mb-2 mb-lg-0">
            <label class="small font-weight-bold text-muted mb-1 d-block">&nbsp;</label>
            <a href="invoices.php" class="btn btn-outline-secondary" style="height: 38px;" title="Reset to Today"><i class="fas fa-undo"></i></a>
          </div>
          <?php endif; ?>
        </form>
      </div>
    </div>

    <!-- Live KPI Summary Stats Row -->
    <div class="row g-2 mb-3 d-print-none">
      <div class="col-xl-2 col-md-4 col-6 mb-2">
        <div class="card border-left-primary shadow-sm h-100">
          <div class="card-body py-2 px-3">
            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Total Invoices</div>
            <div class="h5 mb-0 font-weight-bold text-gray-800" id="statCount"><?=count($sales)?> Invoices</div>
          </div>
        </div>
      </div>
      <div class="col-xl-2 col-md-4 col-6 mb-2">
        <div class="card border-left-info shadow-sm h-100">
          <div class="card-body py-2 px-3">
            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Total Sales</div>
            <div class="h5 mb-0 font-weight-bold text-primary" id="statTotalSales">PKR <?=formatCurrency($total_sales)?></div>
            <div class="small font-weight-bold text-muted" id="statNetSalesWrap" <?= ($total_return > 0 || $total_discount > 0) ? '' : 'style="display:none;"' ?>>
              <span id="statNetSalesInner" <?= $total_return > 0 ? '' : 'style="display:none;"' ?>>Net: <span id="statNetSales" class="text-dark">PKR <?=formatCurrency($total_sales - $total_return)?></span></span>
              <span id="statDiscWrap" <?= $total_discount > 0 ? '' : 'style="display:none;"' ?> class="text-danger ml-1">&middot; Disc: <span id="statTotalDiscountVal">PKR <?=formatCurrency($total_discount)?></span></span>
            </div>
          </div>
        </div>
      </div>
      <div class="col-xl-2 col-md-4 col-6 mb-2">
        <div class="card border-left-success shadow-sm h-100">
          <div class="card-body py-2 px-3">
            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Total Paid</div>
            <div class="h5 mb-0 font-weight-bold text-success" id="statTotalPaid">PKR <?=formatCurrency($total_paid)?></div>
          </div>
        </div>
      </div>
      <div class="col-xl-2 col-md-4 col-6 mb-2">
        <div class="card border-left-danger shadow-sm h-100">
          <div class="card-body py-2 px-3">
            <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">Total Due</div>
            <div class="h5 mb-0 font-weight-bold text-danger" id="statTotalDue">PKR <?=formatCurrency($total_due)?></div>
          </div>
        </div>
      </div>
      <div class="col-xl-2 col-md-4 col-6 mb-2">
        <div class="card border-left-warning shadow-sm h-100">
          <div class="card-body py-2 px-3">
            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Total Discount</div>
            <div class="h5 mb-0 font-weight-bold text-warning" id="statTotalDiscount">PKR <?=formatCurrency($total_discount)?></div>
          </div>
        </div>
      </div>
      <div class="col-xl-2 col-md-4 col-6 mb-2">
        <div class="card border-left-secondary shadow-sm h-100">
          <div class="card-body py-2 px-3">
            <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">Total Return</div>
            <div class="h5 mb-0 font-weight-bold text-danger" id="statTotalReturn">PKR <?=formatCurrency($total_return)?></div>
          </div>
        </div>
      </div>
      <?php if (isAdmin()): ?>
      <div class="col-xl-2 col-md-4 col-6 mb-2">
        <div class="card border-left-info shadow-sm h-100">
          <div class="card-body py-2 px-3">
            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Total Cartons</div>
            <div class="h5 mb-0 font-weight-bold text-info" id="statTotalCartons"><?=number_format($total_cartons, 2)?> Cartons</div>
          </div>
        </div>
      </div>
      <?php endif; ?>
    </div>

    <div class="table-responsive">
      <table class="table table-bordered table-hover report-table">
        <thead>
          <tr><th>Invoice</th><th>Date</th><th>Customer</th><th>Order Taker</th><th>Salesman</th><th class="text-center">Quantity</th><th class="text-right">Total</th><th class="text-right">Paid</th><th class="text-right">Due</th><th class="no-print">Action</th></tr>
        </thead>
        <tbody id="invoiceTableBody">
          <?php foreach ($sales as $s): ?>
          <tr class="invoice-row <?= (float)$s['due_amount'] <= 0 ? 'invoice-paid' : '' ?> <?= !empty($s['is_counter']) ? 'invoice-counter' : '' ?>"
              data-invoice="<?=htmlspecialchars(strtolower($s['invoice_no']))?>"
              data-customer="<?=htmlspecialchars(strtolower($s['full_name'] ?? ''))?>"
              data-ordertaker="<?=htmlspecialchars(strtolower($s['order_taker'] ?? ''))?>"
              data-salesman="<?=htmlspecialchars(strtolower($s['salesman_name'] ?? ''))?>"
              data-area="<?=htmlspecialchars(strtolower($s['customer_area'] ?? ''))?>"
              data-type="<?= !empty($s['is_counter']) ? 'counter' : 'shop' ?>"
              data-is-counter="<?= !empty($s['is_counter']) ? '1' : '0' ?>"
              data-total="<?=(float)$s['total_amount']?>"
              data-paid="<?=(float)$s['paid_amount']?>"
              data-due="<?=(float)$s['due_amount']?>"
              data-discount="<?=(float)($s['discount_amount'] ?? 0)?>"
              data-return="<?=(float)($returns_by_sale[$s['id']] ?? 0)?>"
              data-cartons="<?=(float)($s['total_quantity_cartons'] ?? 0)?>"
              data-status="<?=$s['status']?>">
            <td class="font-weight-bold">
              <a href="invoice.php?id=<?=$s['id']?>"><?=htmlspecialchars($s['invoice_no'])?></a>
              <?php if (!empty($s['is_counter'])): ?>
                <span class="badge badge-warning text-dark ml-1" style="font-size: 10px;" title="Direct Counter Sale"><i class="fas fa-cash-register mr-1"></i>Counter</span>
              <?php endif; ?>
              <?php if (!empty($returns_by_sale[$s['id']]) && $returns_by_sale[$s['id']] > 0): ?>
                <?php if ($returns_by_sale[$s['id']] >= (float)$s['total_amount']): ?>
                  <span class="badge badge-danger ml-1" style="font-size: 10px;" title="Fully Returned">Return</span>
                <?php else: ?>
                  <span class="badge badge-warning text-dark ml-1" style="font-size: 10px;" title="Partially Returned">Part. Ret</span>
                <?php endif; ?>
              <?php endif; ?>
            </td>
            <td>
              <div class="font-weight-bold text-dark"><i class="fas fa-truck text-primary mr-1" style="font-size: 0.75rem;"></i> <?=formatDate($s['delivery_date'] ?: $s['sale_date'])?></div>
              <?php if (!empty($s['delivery_date']) && $s['delivery_date'] !== $s['sale_date']): ?>
                <div class="text-muted small" style="font-size: 0.75rem;">Booked: <?=formatDate($s['sale_date'])?></div>
              <?php endif; ?>
            </td>
            <td>
              <span class="name-lg text-dark"><?=htmlspecialchars($s['full_name'] ?? 'N/A')?></span>
              <?php if (!empty($s['is_counter'])): ?>
                <br><span class="badge badge-warning text-dark font-weight-bold" style="font-size: 11px;"><i class="fas fa-cash-register mr-1"></i> Counter Sale / Walk-in</span>
              <?php elseif (!empty($s['customer_area'])): ?>
                <br><span class="badge badge-light border text-muted" style="font-size: 11px;"><i class="fas fa-map-marker-alt text-danger"></i> <?=htmlspecialchars($s['customer_area'])?></span>
              <?php endif; ?>
            </td>
            <td class="name-lg"><?=htmlspecialchars($s['order_taker'] ?? '—')?></td>
            <td class="name-lg"><?=htmlspecialchars($s['salesman_name'] ?? '—')?></td>
            <td class="text-center text-nowrap">
              <strong><?=number_format((float)$s['total_quantity_boxes'], 0)?></strong> Boxes
              <small class="d-block text-muted"><?=number_format((float)$s['total_quantity_cartons'], 2)?> Cartons</small>
            </td>
            <td class="text-right">
              PKR <?=formatCurrency($s['total_amount'])?>
              <?php if (!empty($returns_by_sale[$s['id']]) && $returns_by_sale[$s['id']] > 0): ?>
                <div class="small text-danger font-weight-bold" style="font-size: 11px;" title="Sale Return"><i class="fas fa-undo"></i> -PKR <?=formatCurrency($returns_by_sale[$s['id']])?></div>
              <?php endif; ?>
            </td>
            <td class="text-right text-success">PKR <?=formatCurrency($s['paid_amount'])?></td>
            <td class="text-right <?= $s['due_amount'] > 0 ? 'text-danger font-weight-bold' : 'text-success'?>">PKR <?=formatCurrency($s['due_amount'])?></td>
            <td class="text-center no-print" nowrap>
              <a href="invoice.php?id=<?=$s['id']?>" class="btn btn-sm btn-outline-primary invoice-action-compact" title="View Invoice"><i class="fas fa-eye"></i></a>
              <?php if (isAdmin()): ?>
              <button type="button" class="btn btn-sm btn-outline-danger invoice-action-compact btn-refund-modal"
                data-sale-id="<?=(int)$s['id']?>"
                data-customer-id="<?=(int)$s['customer_id']?>"
                data-invoice-no="<?=htmlspecialchars($s['invoice_no'])?>"
                data-customer-name="<?=htmlspecialchars($s['full_name'] ?? 'Counter Customer')?>"
                title="Refund Invoice">
                <i class="fas fa-undo"></i>
              </button>
              <?php endif; ?>
              <?php if ((float)$s['due_amount'] > 0 && (isAdmin() || (int)$s['created_by'] === (int)$_SESSION['user_id'])): ?>
              <button type="button" class="btn btn-sm btn-success invoice-action-compact btn-receive-modal"
                data-sale-id="<?=$s['id']?>"
                data-customer-id="<?=$s['customer_id']?>"
                data-invoice-no="<?=htmlspecialchars($s['invoice_no'])?>"
                data-customer-name="<?=htmlspecialchars($s['full_name'] ?? 'Counter Customer')?>"
                data-total="<?=$s['total_amount']?>"
                data-paid="<?=$s['paid_amount']?>"
                data-due="<?=$s['due_amount']?>"
                title="Receive Remaining Payment">
                <i class="fas fa-hand-holding-usd"></i>
              </button>
              <?php endif; ?>
              <a href="sale_edit.php?id=<?=$s['id']?><?=!empty($_SERVER['QUERY_STRING']) ? '&ref=' . urlencode('invoices.php?' . $_SERVER['QUERY_STRING']) : '&ref=invoices.php'?>" class="btn btn-sm btn-outline-warning invoice-action-compact" title="Edit Sale"><i class="fas fa-edit"></i></a>
              <form method="post" action="sale_delete.php" class="d-inline" onsubmit="return confirm('Delete this sale? This will reverse stock &amp; payments.');">
                <input type="hidden" name="id" value="<?=$s['id']?>">
                <input type="hidden" name="return_query" value="<?=htmlspecialchars($_SERVER['QUERY_STRING'] ?? '')?>">
                <button type="submit" class="btn btn-sm btn-outline-danger invoice-action-compact" title="Delete Sale"><i class="fas fa-trash-alt"></i></button>
              </form>
              <a href="invoice.php?id=<?=$s['id']?>" class="btn btn-sm btn-outline-success invoice-action-compact" title="Print Invoice" target="_blank"><i class="fas fa-print"></i></a>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if (!count($sales)): ?>
          <tr id="emptySalesRow">
            <td colspan="10" class="text-center text-muted py-4">
              <?php if ($sale_type === 'counter'): ?>
                <i class="fas fa-cash-register mr-1 text-warning"></i> No counter sales found. <a href="index.php">Make a Counter Sale</a>
              <?php elseif ($sale_type === 'shop'): ?>
                <i class="fas fa-store mr-1 text-info"></i> No shop orders found. <a href="index.php">Take Shop Order</a>
              <?php else: ?>
                No sales found. <a href="index.php">Make your first sale</a>
              <?php endif; ?>
            </td>
          </tr>
          <?php endif; ?>
        </tbody>
        <tfoot class="report-tfoot">
          <tr>
            <td colspan="6" id="tfootCount">TOTAL (<?=count($sales)?> invoices)</td>
            <td class="text-right" id="tfootTotalSales">PKR <?=formatCurrency($total_sales)?></td>
            <td class="text-right" id="tfootTotalPaid">PKR <?=formatCurrency($total_paid)?></td>
            <td class="text-right" id="tfootTotalDue">PKR <?=formatCurrency($total_due)?></td>
            <td class="no-print"></td>
          </tr>
        </tfoot>
      </table>
    </div>

    <div class="report-foot d-none d-print-block">
      <div><strong>Prepared by:</strong> <?=htmlspecialchars($printed_by ?: '—')?></div>
      <div><strong>Printed on:</strong> <?=date('d-m-Y H:i')?></div>
      <div>Mehboob Traders &middot; Sale Invoices Record</div>
    </div>
  </div>
</div>

<!-- ===== RECEIVE INVOICE PAYMENT MODAL ===== -->
<div class="modal fade" id="receiveInvoiceModal" tabindex="-1" role="dialog" aria-labelledby="receiveInvoiceModalLabel" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <form method="post" id="receiveInvoiceForm">
        <input type="hidden" name="action" value="receive_invoice_payment">
        <input type="hidden" name="sale_id" id="recSaleId">
        <input type="hidden" name="customer_id" id="recCustomerId">
        <input type="hidden" name="return_query" value="<?=htmlspecialchars($_SERVER['QUERY_STRING'] ?? '')?>">
        <div class="modal-header bg-light">
          <h5 class="modal-title font-weight-bold" id="receiveInvoiceModalLabel">
            <i class="fas fa-hand-holding-usd text-success mr-2"></i> Receive Due Payment
          </h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <div class="modal-body">
          <div class="card bg-light border-0 mb-3">
            <div class="card-body p-3">
              <div class="d-flex justify-content-between mb-1">
                <span class="text-muted">Invoice No:</span>
                <span class="font-weight-bold" id="recInvoiceNo">-</span>
              </div>
              <div class="d-flex justify-content-between mb-1">
                <span class="text-muted">Customer:</span>
                <span class="font-weight-bold text-dark" id="recCustomerName">-</span>
              </div>
              <div class="d-flex justify-content-between mb-1">
                <span class="text-muted">Total Invoice:</span>
                <span id="recTotalAmt">PKR 0.00</span>
              </div>
              <div class="d-flex justify-content-between mb-1">
                <span class="text-muted">Already Paid:</span>
                <span class="text-success font-weight-bold" id="recPaidAmt">PKR 0.00</span>
              </div>
              <hr class="my-2">
              <div class="d-flex justify-content-between align-items-center">
                <span class="font-weight-bold text-danger">Remaining Due:</span>
                <span class="font-weight-heavy text-danger" style="font-size: 1.25rem;" id="recDueAmt">PKR 0.00</span>
              </div>
            </div>
          </div>

          <div class="form-row">
            <div class="col-md-6 form-group">
              <label class="font-weight-bold">Receiving Amount *</label>
              <div class="input-group">
                <div class="input-group-prepend">
                  <span class="input-group-text font-weight-bold text-success">PKR</span>
                </div>
                <input type="number" step="0.01" min="0" name="amount" id="recAmountInput" class="form-control form-control-lg font-weight-bold text-success" placeholder="0.00" required>
              </div>
              <small class="text-muted">Cash or bank received.</small>
            </div>
            <div class="col-md-6 form-group">
              <label class="font-weight-bold">Discount <small class="text-muted">(Optional)</small></label>
              <div class="input-group">
                <div class="input-group-prepend">
                  <span class="input-group-text font-weight-bold text-danger">PKR</span>
                </div>
                <input type="number" step="0.01" min="0" name="discount" id="recDiscountInput" class="form-control form-control-lg font-weight-bold text-danger" placeholder="0.00" value="0.00">
              </div>
              <small class="text-muted">Settlement discount.</small>
            </div>
          </div>

          <div class="p-2 mb-3 bg-light rounded border small">
            <div class="d-flex justify-content-between">
              <span class="text-muted">Total Settlement (Amount + Discount):</span>
              <strong id="recTotalSettlement" class="text-dark">PKR 0.00</strong>
            </div>
            <div class="d-flex justify-content-between mt-1">
              <span class="text-muted">Remaining Balance After:</span>
              <strong id="recRemainingAfter" class="text-primary">PKR 0.00</strong>
            </div>
          </div>

          <div class="form-row">
            <div class="col-md-6 form-group">
              <label class="font-weight-bold">Payment Method</label>
              <select name="payment_method" id="recPaymentMethod" class="form-control font-weight-bold">
                <option value="cash" selected>Cash</option>
                <option value="bank">Bank</option>
              </select>
            </div>
            <div class="col-md-6 form-group" id="recBankGroup" style="display:none;">
              <label class="font-weight-bold">Bank Account</label>
              <select name="bank_account_id" class="form-control">
                <?php foreach ($bank_accounts as $ba): ?>
                <option value="<?=$ba['id']?>"><?=htmlspecialchars($ba['account_name'] . ' (' . $ba['bank_name'] . ')')?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6 form-group" id="recDateGroup">
              <label class="font-weight-bold">Payment Date</label>
              <input type="date" name="receipt_date" class="form-control" value="<?=date('Y-m-d')?>" required>
            </div>
          </div>

          <div class="form-group mb-0">
            <label class="font-weight-bold">Notes / Description <small class="text-muted">(Optional)</small></label>
            <input type="text" name="description" id="recDescription" class="form-control" placeholder="e.g. Counter sale balance payment">
          </div>
        </div>
        <div class="modal-footer bg-light">
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-success font-weight-bold">
            <i class="fas fa-check-circle mr-1"></i> Receive Payment
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- ===== REFUND INVOICE MODAL ===== -->
<?php if (isAdmin()): ?>
<div class="modal fade" id="invoiceRefundModal" tabindex="-1" role="dialog" aria-labelledby="invoiceRefundModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
    <div class="modal-content border-0 shadow">
      <form method="post" action="ajax_sale_return_refund.php" id="invoiceRefundForm">
        <input type="hidden" name="save_invoice_return" value="1">
        <input type="hidden" name="return_to" value="invoices">
        <input type="hidden" name="invoice_id" id="invoiceRefundSaleId">
        <input type="hidden" name="customer_id" id="invoiceRefundCustomerId">
        <div class="modal-header bg-danger text-white">
          <h5 class="modal-title font-weight-bold" id="invoiceRefundModalLabel"><i class="fas fa-undo mr-2"></i>Refund Invoice</h5>
          <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
        </div>
        <div class="modal-body">
          <div class="d-flex justify-content-between align-items-center bg-light border rounded p-3 mb-3">
            <div><span class="text-muted small d-block">Invoice</span><strong id="invoiceRefundNo">—</strong></div>
            <div class="text-right"><span class="text-muted small d-block">Customer</span><strong id="invoiceRefundCustomer">—</strong></div>
          </div>
          <div id="invoiceRefundItems" class="table-responsive border rounded">
            <div class="p-4 text-center text-muted"><i class="fas fa-spinner fa-spin mr-1"></i> Loading invoice items...</div>
          </div>
          <div class="row mt-3">
            <div class="col-md-7 form-group">
              <label class="font-weight-bold">Return Reason <small class="text-muted">(Optional)</small></label>
              <textarea name="reason" class="form-control" rows="2" placeholder="Enter return reason"></textarea>
            </div>
            <div class="col-md-5 form-group">
              <label class="font-weight-bold">Refund Method</label>
              <select name="refund_type" id="invoiceRefundType" class="form-control">
                <option value="Credit Note">Credit Note (Reduce Customer Balance)</option>
                <option value="Cash Refund">Cash Refund</option>
                <option value="Bank Refund">Bank Refund</option>
              </select>
              <select name="bank_account_id" id="invoiceRefundBank" class="form-control mt-2 d-none">
                <?php foreach ($bank_accounts as $ba): ?>
                <option value="<?=$ba['id']?>"><?=htmlspecialchars($ba['account_name'] . ' (' . $ba['bank_name'] . ')')?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="text-right font-weight-bold text-danger h5 mb-0">Total Refund: <span id="invoiceRefundTotal">PKR 0.00</span></div>
        </div>
        <div class="modal-footer bg-light">
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-danger font-weight-bold" id="invoiceRefundSubmit" disabled><i class="fas fa-check mr-1"></i> Save Refund</button>
        </div>
      </form>
    </div>
  </div>
</div>
<?php endif; ?>

<script>
$(document).ready(function(){
  function esc(s){ return $('<div>').text(s||'').html(); }

  // ===== ORDER BOOKER MULTI-SELECT =====
  // Keep the button caption in step with the ticks so the choice is visible before Apply.
  function refreshObFilterLabel() {
    var checked = $('.ob-filter-cb:checked');
    var n = checked.length;
    var label;
    if (n === 0) {
      label = '-- All Order Bookers --';
    } else if (n === 1) {
      label = $.trim(checked.closest('label').find('span').text());
    } else {
      label = n + ' Selected';
    }
    $('#obFilterLabel').text(label);
    $('#obFilterBtn').attr('title', n === 0 ? 'All Order Bookers' : checked.closest('label').find('span').text());
  }

  $('.ob-filter-cb').on('change', refreshObFilterLabel);

  $('#obFilterClear').on('click', function(e){
    e.preventDefault();
    e.stopPropagation();
    $('.ob-filter-cb').prop('checked', false);
    refreshObFilterLabel();
  });

  refreshObFilterLabel();

  // ===== REFUND INVOICE MODAL =====
  function updateInvoiceRefundTotal() {
    var total = 0;
    var hasQty = false;
    $('#invoiceRefundItems .invoice-refund-qty').each(function(){
      var qty = parseInt($(this).val(), 10) || 0;
      if (qty > 0) hasQty = true;
      total += qty * (parseFloat($(this).data('price')) || 0);
    });
    $('#invoiceRefundTotal').text(formatMoney(total));
    $('#invoiceRefundSubmit').prop('disabled', !hasQty);
    return total;
  }

  $(document).on('click', '.btn-refund-modal', function(){
    var $btn = $(this);
    var saleId = parseInt($btn.data('sale-id'), 10);
    $('#invoiceRefundSaleId').val(saleId);
    $('#invoiceRefundCustomerId').val($btn.data('customer-id'));
    $('#invoiceRefundNo').text($btn.data('invoice-no'));
    $('#invoiceRefundCustomer').text($btn.data('customer-name'));
    $('#invoiceRefundType').val('Credit Note').trigger('change');
    $('#invoiceRefundItems').html('<div class="p-4 text-center text-muted"><i class="fas fa-spinner fa-spin mr-1"></i> Loading invoice items...</div>');
    $('#invoiceRefundSubmit').prop('disabled', true);
    $('#invoiceRefundTotal').text('PKR 0.00');
    $('#invoiceRefundModal').modal('show');

    fetch('ajax_sale_return_refund.php?action=invoice_details&invoice_id=' + encodeURIComponent(saleId))
      .then(function(response){ return response.json(); })
      .then(function(data){
        var items = data && data.items ? data.items : [];
        if (!items.length) {
          $('#invoiceRefundItems').html('<div class="p-4 text-center text-danger">No refundable items found for this invoice.</div>');
          return;
        }
        var html = '<table class="table table-sm table-hover mb-0"><thead class="thead-light"><tr><th>Product</th><th class="text-center">Sold</th><th class="text-center">Returned</th><th style="width:120px" class="text-center">Return Qty</th><th class="text-right">Rate</th><th style="width:170px">Condition</th></tr></thead><tbody>';
        items.forEach(function(item, index){
          var max = parseInt(item.returnable_qty, 10) || 0;
          var price = parseFloat(item.unit_price) || 0;
          html += '<tr><td><strong>' + esc(item.product_name || 'Product') + '</strong><small class="text-muted d-block">' + esc(item.product_code || '') + '</small>' +
            '<input type="hidden" name="inv_items[' + index + '][product_id]" value="' + item.product_id + '">' +
            '<input type="hidden" name="inv_items[' + index + '][unit_price]" value="' + price + '"></td>' +
            '<td class="text-center">' + (parseInt(item.sold_qty, 10) || 0) + '</td><td class="text-center text-muted">' + (parseInt(item.returned_qty, 10) || 0) + '</td>' +
            '<td><input type="number" name="inv_items[' + index + '][quantity]" class="form-control form-control-sm text-center invoice-refund-qty" value="0" min="0" max="' + max + '" data-price="' + price + '"' + (max <= 0 ? ' disabled' : '') + '></td>' +
            '<td class="text-right">PKR ' + price.toFixed(2) + '</td><td><select name="inv_items[' + index + '][condition]" class="form-control form-control-sm"><option value="Good / Resalable">Good (Restock)</option><option value="Damaged / Expiry Claim">Damaged / Expiry</option></select></td></tr>';
        });
        html += '</tbody></table>';
        $('#invoiceRefundItems').html(html);
        updateInvoiceRefundTotal();
      })
      .catch(function(){
        $('#invoiceRefundItems').html('<div class="p-4 text-center text-danger">Failed to load invoice items. Please try again.</div>');
      });
  });

  $(document).on('input change', '.invoice-refund-qty', function(){
    var max = parseInt($(this).attr('max'), 10) || 0;
    var qty = parseInt($(this).val(), 10) || 0;
    if (qty < 0) qty = 0;
    if (qty > max) qty = max;
    $(this).val(qty);
    updateInvoiceRefundTotal();
  });

  $('#invoiceRefundType').on('change', function(){
    $('#invoiceRefundBank').toggleClass('d-none', $(this).val() !== 'Bank Refund');
  });

  $('#invoiceRefundForm').on('submit', function(e){
    var hasQty = false;
    $('#invoiceRefundItems .invoice-refund-qty').each(function(){
      if ((parseInt($(this).val(), 10) || 0) > 0) hasQty = true;
    });
    if (!hasQty) {
      e.preventDefault();
      alert('Please enter a return quantity of 1 or more.');
    }
  });

  // ===== RECEIVE PAYMENT MODAL =====
  var $recModal = $('#receiveInvoiceModal');
  var currentModalDue = 0;

  function updateRecSettlement() {
    var amt = parseFloat($('#recAmountInput').val()) || 0;
    var disc = parseFloat($('#recDiscountInput').val()) || 0;
    var totalSettlement = amt + disc;
    var remAfter = Math.max(0, currentModalDue - totalSettlement);

    $('#recTotalSettlement').text(formatMoney(totalSettlement));
    $('#recRemainingAfter').text(formatMoney(remAfter));
  }

  $(document).on('click', '.btn-receive-modal', function(){
    var $btn = $(this);
    var saleId = $btn.data('sale-id');
    var custId = $btn.data('customer-id');
    var invNo = $btn.data('invoice-no');
    var custName = $btn.data('customer-name');
    var total = parseFloat($btn.data('total')) || 0;
    var paid = parseFloat($btn.data('paid')) || 0;
    var due = parseFloat($btn.data('due')) || 0;

    currentModalDue = due;

    $('#recSaleId').val(saleId);
    $('#recCustomerId').val(custId);
    $('#recInvoiceNo').text(invNo);
    $('#recCustomerName').text(custName);
    $('#recTotalAmt').text(formatMoney(total));
    $('#recPaidAmt').text(formatMoney(paid));
    $('#recDueAmt').text(formatMoney(due));

    $('#recAmountInput').val(due.toFixed(2));
    $('#recDiscountInput').val('0.00');
    $('#recPaymentMethod').val('cash');
    $('#recBankGroup').hide();
    $('#recDescription').val('Payment for Invoice #' + invNo);

    updateRecSettlement();

    $recModal.modal('show');
    setTimeout(function(){ $('#recAmountInput').focus(); }, 400);
  });

  $('#recAmountInput, #recDiscountInput').on('input change', function(){
    updateRecSettlement();
  });

  $('#recDiscountInput').on('change', function(){
    var disc = parseFloat($(this).val()) || 0;
    if (disc > 0 && disc <= currentModalDue) {
      var curAmt = parseFloat($('#recAmountInput').val()) || 0;
      if (curAmt + disc > currentModalDue) {
        var suggested = Math.max(0, currentModalDue - disc);
        $('#recAmountInput').val(suggested.toFixed(2));
      }
    }
    updateRecSettlement();
  });

  $('#recPaymentMethod').on('change', function(){
    if ($(this).val() === 'bank') {
      $('#recBankGroup').show();
    } else {
      $('#recBankGroup').hide();
    }
  });

  $('#receiveInvoiceForm').on('submit', function(e){
    var amt = parseFloat($('#recAmountInput').val()) || 0;
    var disc = parseFloat($('#recDiscountInput').val()) || 0;
    if (amt < 0 || disc < 0) {
      e.preventDefault();
      alert('Amounts cannot be negative.');
      return;
    }
    if (amt <= 0 && disc <= 0) {
      e.preventDefault();
      alert('Please enter a valid receiving amount or discount.');
      $('#recAmountInput').focus();
      return;
    }
  });

  // ===== LIVE INSTANT INVOICE SEARCH =====
  function formatMoney(num) {
    return 'PKR ' + Number(num || 0).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
  }

  function filterInvoices() {
    var raw = $('#liveInvoiceSearch').val() || '';
    var q = $.trim(raw).toLowerCase();
    
    if (q.length > 0) {
      $('#clearSearchBtn').show();
    } else {
      $('#clearSearchBtn').hide();
    }

    var terms = q.split(/\s+/).filter(Boolean);
    var visibleCount = 0;
    var totalSales = 0;
    var totalPaid = 0;
    var totalDue = 0;
    var totalDiscount = 0;
    var totalReturn = 0;
    var totalCartons = 0;

    $('.invoice-row').each(function(){
      var $tr = $(this);
      var hay = (
        ($tr.data('invoice') || '') + ' ' +
        ($tr.data('customer') || '') + ' ' +
        ($tr.data('ordertaker') || '') + ' ' +
        ($tr.data('salesman') || '') + ' ' +
        ($tr.data('area') || '') + ' ' +
        ($tr.data('type') === 'counter' ? 'counter counter sale walk-in' : 'shop order') + ' ' +
        $tr.text()
      ).toLowerCase();

      var match = true;
      for (var i = 0; i < terms.length; i++) {
        if (hay.indexOf(terms[i]) === -1) {
          match = false;
          break;
        }
      }

      if (match) {
        $tr.show();
        visibleCount++;
        if ($tr.data('status') !== 'cancelled') {
          totalSales += parseFloat($tr.data('total')) || 0;
          totalPaid += parseFloat($tr.data('paid')) || 0;
          totalDue += parseFloat($tr.data('due')) || 0;
          totalDiscount += parseFloat($tr.data('discount')) || 0;
          totalReturn += parseFloat($tr.data('return')) || 0;
          totalCartons += parseFloat($tr.data('cartons')) || 0;
        }
      } else {
        $tr.hide();
      }
    });

    if (visibleCount === 0 && $('.invoice-row').length > 0) {
      if ($('#noLiveMatchRow').length === 0) {
        $('#invoiceTableBody').append('<tr id="noLiveMatchRow"><td colspan="10" class="text-center text-muted py-4"><i class="fas fa-search mr-1"></i> No matching invoices found for "<strong>' + esc(q) + '</strong>"</td></tr>');
      } else {
        $('#noLiveMatchRow').html('<td colspan="10" class="text-center text-muted py-4"><i class="fas fa-search mr-1"></i> No matching invoices found for "<strong>' + esc(q) + '</strong>"</td>').show();
      }
    } else {
      $('#noLiveMatchRow').hide();
    }

    // Update real-time counters & totals
    $('#statCount').text(visibleCount + ' Invoices');
    $('#topHeaderCount').text(visibleCount);
    $('#statTotalSales, #tfootTotalSales').text(formatMoney(totalSales));
    $('#statTotalPaid, #tfootTotalPaid').text(formatMoney(totalPaid));
    $('#statTotalDue, #tfootTotalDue').text(formatMoney(totalDue));
    $('#statTotalDiscount').text(formatMoney(totalDiscount));
    $('#statTotalReturn').text(formatMoney(totalReturn));
    $('#statTotalCartons').text(Number(totalCartons).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' Cartons');
    $('#tfootCount').text('TOTAL (' + visibleCount + ' invoices)');
    if (totalReturn > 0) {
      $('#statNetSales').text(formatMoney(totalSales - totalReturn));
      $('#statNetSalesInner').show();
    } else {
      $('#statNetSalesInner').hide();
    }
    if (totalDiscount > 0) {
      $('#statTotalDiscountVal').text(formatMoney(totalDiscount));
      $('#statDiscWrap').show();
    } else {
      $('#statDiscWrap').hide();
    }
    if (totalReturn > 0 || totalDiscount > 0) {
      $('#statNetSalesWrap').show();
    } else {
      $('#statNetSalesWrap').hide();
    }
  }

  $('#liveInvoiceSearch').on('input keyup paste change', filterInvoices);
  $('#liveInvoiceSearch').on('keydown', function(e){
    if (e.key === 'Enter') {
      e.preventDefault();
      filterInvoices();
    }
  });
  $('#clearSearchBtn').on('click', function(){
    $('#liveInvoiceSearch').val('').focus();
    filterInvoices();
  });

  // Run once on load if initial search term exists
  if ($.trim($('#liveInvoiceSearch').val())) {
    filterInvoices();
  }
});
</script>

<?php require_once dirname(__DIR__, 2) . '/includes/footer.php'; ?>
