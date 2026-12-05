<?php
require_once dirname(__DIR__, 2) . '/includes/functions.php';
$page_title = 'Total Sale Invoices';
$compact_page_heading = true; // hide the redundant global h1 (title already in topbar + card header)
require_once dirname(__DIR__, 2) . '/includes/auth.php';
requireRole(['admin', 'order_booker']);

$current_user_id = (int)($_SESSION['user_id'] ?? 0);
$my_areas = currentUserAreas($pdo); // null = admin (all areas)
$all_known = allKnownAreas($pdo);
$allowed_areas = isAdmin() ? $all_known : (array)$my_areas;

// Release PHP session lock immediately on read-only report loads (when no flash message needs clearing)
// so heavy multi-day / monthly queries never block other open browser tabs.
if (empty($_SESSION['success']) && empty($_SESSION['error']) && empty($_SESSION['warning'])) {
    session_write_close();
}

// Filters: default to Today on initial visit to keep page instant
$today = date('Y-m-d');
$has_filter_qs = isset($_GET['from']) || isset($_GET['to']) || isset($_GET['area']) || isset($_GET['salesman_id']) || isset($_GET['order_booker_id']) || isset($_GET['q']);
$from = isset($_GET['from']) ? trim($_GET['from']) : ($has_filter_qs ? '' : $today);
$to   = isset($_GET['to'])   ? trim($_GET['to'])   : ($has_filter_qs ? '' : $today);
$area = trim($_GET['area'] ?? '');
$salesman_id = (int)($_GET['salesman_id'] ?? 0);
$q = trim($_GET['q'] ?? '');

$per_page = 50;
$page = max(1, (int)($_GET['page'] ?? 1));
$show_all = (isset($_GET['show_all']) && $_GET['show_all'] === '1');

if ($area !== '' && !in_array($area, $allowed_areas, true)) {
    $area = '';
}

// Dropdown options
$all_salesmen = $pdo->query("
    SELECT id, full_name
    FROM employees
    WHERE (employee_type = 'salesman' OR employee_type IN ('delivery_man', 'driver', 'delivery_boy') OR (employee_type NOT IN ('order_booker', 'loader') AND user_id IS NULL))
      AND status = 1
    ORDER BY full_name ASC
")->fetchAll();
$all_order_bookers = isAdmin()
    ? $pdo->query("SELECT id, full_name, username FROM users WHERE role = 'order_booker' AND status = 1 ORDER BY full_name ASC")->fetchAll()
    : [];

$ob_ids = normalizeIdList($_GET['order_booker_id'] ?? []);
$ob_ids = array_values(array_intersect($ob_ids, array_map('intval', array_column($all_order_bookers, 'id'))));
$ob_names = [];
foreach ($all_order_bookers as $obk) {
    if (in_array((int)$obk['id'], $ob_ids, true)) $ob_names[] = $obk['full_name'];
}
$ob_name = implode(', ', $ob_names);

// Shared WHERE clauses & parameters across KPI aggregates and paginated voucher list
$where_sql = " WHERE s.status <> 'cancelled'";
$params = [];

if ($from !== '') {
    $where_sql .= " AND COALESCE(s.delivery_date, s.sale_date) >= ?";
    $params[] = $from;
}
if ($to !== '') {
    $where_sql .= " AND COALESCE(s.delivery_date, s.sale_date) <= ?";
    $params[] = $to;
}
if ($area !== '') {
    $where_sql .= " AND LOWER(c.area) = LOWER(?)";
    $params[] = $area;
} elseif ($my_areas !== null) {
    if (empty($my_areas)) {
        $where_sql .= " AND 1=0";
    } else {
        $in_placeholders = implode(',', array_fill(0, count($my_areas), '?'));
        $where_sql .= " AND c.area IN ($in_placeholders)";
        $params = array_merge($params, $my_areas);
    }
}
if ($salesman_id > 0) {
    $where_sql .= " AND s.salesman_id = ?";
    $params[] = $salesman_id;
}
if (!isAdmin()) {
    $where_sql .= " AND s.created_by = ?";
    $params[] = $current_user_id;
} elseif (!empty($ob_ids)) {
    $where_sql .= " AND s.created_by IN (" . implode(',', array_fill(0, count($ob_ids), '?')) . ")";
    $params = array_merge($params, $ob_ids);
}
if ($q !== '') {
    $where_sql .= " AND (s.invoice_no LIKE ? OR c.full_name LIKE ? OR c.customer_no LIKE ? OR c.phone LIKE ? OR c.area LIKE ? OR e.full_name LIKE ?)";
    $params = array_merge($params, ["%$q%", "%$q%", "%$q%", "%$q%", "%$q%", "%$q%"]);
}

// 1. Fast SQL aggregates for KPI cards across the ENTIRE filtered range (even when paginated)
$kpi_sql = "SELECT COUNT(*) AS voucher_cnt, COALESCE(SUM(s.total_amount), 0) AS total_amt
            FROM sales s
            LEFT JOIN customers c ON s.customer_id = c.id
            LEFT JOIN employees e ON s.salesman_id = e.id
            $where_sql";
$kpi_stmt = $pdo->prepare($kpi_sql);
$kpi_stmt->execute($params);
$kpi_row = $kpi_stmt->fetch(PDO::FETCH_ASSOC);
$grand_total_vouchers = (int)($kpi_row['voucher_cnt'] ?? 0);
$grand_total_amount   = (float)($kpi_row['total_amt'] ?? 0);

$items_kpi_sql = "SELECT
                    COUNT(si.id) AS item_cnt,
                    COALESCE(SUM(CASE WHEN COALESCE(p.boxes_per_carton, 1) > 1 THEN FLOOR(si.quantity / p.boxes_per_carton) ELSE 0 END), 0) AS ctn_cnt,
                    COALESCE(SUM(CASE WHEN COALESCE(p.boxes_per_carton, 1) > 1 THEN MOD(si.quantity, p.boxes_per_carton) ELSE si.quantity END), 0) AS box_cnt
                  FROM sale_items si
                  JOIN sales s ON si.sale_id = s.id
                  JOIN products p ON si.product_id = p.id
                  LEFT JOIN customers c ON s.customer_id = c.id
                  LEFT JOIN employees e ON s.salesman_id = e.id
                  $where_sql";
$items_kpi_stmt = $pdo->prepare($items_kpi_sql);
$items_kpi_stmt->execute($params);
$items_kpi_row = $items_kpi_stmt->fetch(PDO::FETCH_ASSOC);
$grand_total_items   = (int)($items_kpi_row['item_cnt'] ?? 0);
$grand_total_cartons = (int)($items_kpi_row['ctn_cnt'] ?? 0);
$grand_total_boxes   = (int)($items_kpi_row['box_cnt'] ?? 0);

$total_pages = $show_all ? 1 : max(1, (int)ceil($grand_total_vouchers / $per_page));
if ($page > $total_pages) $page = $total_pages;
$offset = ($page - 1) * $per_page;

// 2. Fetch paginated sales headers (or all if show_all=1)
$sql = "SELECT 
            s.id AS sale_id,
            s.invoice_no,
            s.sale_date,
            s.delivery_date,
            s.total_amount,
            s.discount_amount,
            s.paid_amount,
            s.due_amount,
            s.status,
            s.notes,
            s.created_by,
            c.id AS customer_id,
            c.customer_no,
            c.full_name AS customer_name,
            c.phone AS customer_phone,
            c.cnic AS customer_cnic,
            c.address AS customer_address,
            c.city AS customer_city,
            c.area AS customer_area,
            COALESCE(c.opening_balance, 0) AS opening_balance,
            e.id AS salesman_id,
            e.full_name AS salesman_name,
            u.id AS order_booker_id,
            u.full_name AS order_booker_name,
            u.username AS order_booker_username
        FROM sales s
        LEFT JOIN customers c ON s.customer_id = c.id
        LEFT JOIN employees e ON s.salesman_id = e.id
        LEFT JOIN users u ON s.created_by = u.id
        $where_sql
        ORDER BY COALESCE(s.delivery_date, s.sale_date) ASC, s.id ASC";
if (!$show_all) {
    $sql .= " LIMIT " . (int)$per_page . " OFFSET " . (int)$offset;
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$sales = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Compute previous_balance in O(N) per customer (monotonically advancing pointers)
if (!empty($sales)) {
    $cust_ids = array_values(array_unique(array_filter(array_map(function($x){ return (int)($x['customer_id'] ?? 0); }, $sales))));
    $row_indices_by_cust = [];
    foreach ($sales as $idx => $srow) {
        $sales[$idx]['previous_balance'] = 0.0;
        $cid = (int)($srow['customer_id'] ?? 0);
        if ($cid > 0) {
            $row_indices_by_cust[$cid][] = $idx;
        }
    }
    $all_sales_prev = [];
    $all_receipts_prev = [];
    $all_returns_prev = [];
    if (!empty($cust_ids)) {
        foreach (array_chunk($cust_ids, 500) as $cid_chunk) {
            $in_c = implode(',', array_map('intval', $cid_chunk));
            $sp = $pdo->query("SELECT id, customer_id, COALESCE(delivery_date, sale_date) AS eff_date, total_amount, COALESCE(initial_paid,0) AS initial_paid FROM sales WHERE customer_id IN ($in_c) AND status <> 'cancelled' ORDER BY COALESCE(delivery_date, sale_date) ASC, id ASC");
            if ($sp) {
                foreach ($sp->fetchAll(PDO::FETCH_ASSOC) as $sr) {
                    $all_sales_prev[(int)$sr['customer_id']][] = $sr;
                }
            }
            $rp = $pdo->query("SELECT cr.id, cr.customer_id, cr.amount, cr.receipt_date, COALESCE(cr.sale_id, 0) AS sale_id
                FROM customer_receipts cr
                WHERE cr.customer_id IN ($in_c)
                ORDER BY cr.receipt_date ASC, COALESCE(cr.sale_id, 0) ASC, cr.id ASC");
            if ($rp) {
                foreach ($rp->fetchAll(PDO::FETCH_ASSOC) as $rr) {
                    $all_receipts_prev[(int)$rr['customer_id']][] = $rr;
                }
            }
            $rtp = $pdo->query("SELECT sr.id, sr.customer_id, sr.total_amount, sr.return_date, COALESCE(NULLIF(sr.invoice_id, 0), sr.sale_id, 0) AS ref_sale_id
                FROM sale_returns sr
                WHERE sr.customer_id IN ($in_c)
                  AND sr.status = 'Completed'
                  AND sr.refund_type IN ('Credit Note','Deduct Balance','Store Credit','Adjust / Deduct Customer Balance')
                ORDER BY sr.return_date ASC, COALESCE(NULLIF(sr.invoice_id, 0), sr.sale_id, 0) ASC, sr.id ASC");
            if ($rtp) {
                foreach ($rtp->fetchAll(PDO::FETCH_ASSOC) as $rtr) {
                    $all_returns_prev[(int)$rtr['customer_id']][] = $rtr;
                }
            }
        }
    }

    foreach ($row_indices_by_cust as $cid => $idx_list) {
        $opening = (float)($sales[$idx_list[0]]['opening_balance'] ?? 0);
        // Sort customer's displayed rows by (delivery date ASC, sale_id ASC) for single-pass pointer sweep
        usort($idx_list, function($a, $b) use ($sales) {
            $c = strcmp(saleRowDate($sales[$a]), saleRowDate($sales[$b]));
            return $c !== 0 ? $c : ((int)$sales[$a]['sale_id'] - (int)$sales[$b]['sale_id']);
        });

        $cust_sales    = $all_sales_prev[$cid] ?? [];
        $cust_receipts = $all_receipts_prev[$cid] ?? [];
        $cust_returns  = $all_returns_prev[$cid] ?? [];
        $ns = count($cust_sales); $nr = count($cust_receipts); $nrt = count($cust_returns);
        $ps = 0; $pr = 0; $prt = 0;
        $sum_s = 0.0; $sum_r = 0.0; $sum_rt = 0.0;

        foreach ($idx_list as $idx) {
            $sdate = saleRowDate($sales[$idx]);
            $sid   = (int)$sales[$idx]['sale_id'];

            while ($ps < $ns) {
                $cs = $cust_sales[$ps];
                if ($cs['eff_date'] < $sdate || ($cs['eff_date'] === $sdate && (int)$cs['id'] < $sid)) {
                    $sum_s += ((float)$cs['total_amount'] - (float)$cs['initial_paid']);
                    $ps++;
                } else {
                    break;
                }
            }
            while ($pr < $nr) {
                $rr = $cust_receipts[$pr];
                $rsale = (int)$rr['sale_id']; // 0 is < any valid sale_id >= 1
                if ($rr['receipt_date'] < $sdate || ($rr['receipt_date'] === $sdate && $rsale < $sid)) {
                    $sum_r += (float)$rr['amount'];
                    $pr++;
                } else {
                    break;
                }
            }
            while ($prt < $nrt) {
                $rtr = $cust_returns[$prt];
                $rtinv = (int)$rtr['ref_sale_id'];
                if ($rtr['return_date'] < $sdate || ($rtr['return_date'] === $sdate && $rtinv < $sid)) {
                    $sum_rt += (float)$rtr['total_amount'];
                    $prt++;
                } else {
                    break;
                }
            }
            $sales[$idx]['previous_balance'] = $opening + $sum_s - $sum_r - $sum_rt;
        }
    }
}

// Fetch items ONLY for the currently displayed page's sales
$sale_ids = array_column($sales, 'sale_id');
$items_by_sale = [];

if (!empty($sale_ids)) {
    foreach (array_chunk(array_map('intval', $sale_ids), 500) as $sid_chunk) {
        $in_sale_ids = implode(',', $sid_chunk);
        $items_sql = "SELECT 
                        si.id,
                        si.sale_id,
                        si.product_id,
                        si.quantity,
                        si.price,
                        si.subtotal,
                        p.code AS product_code,
                        p.name AS product_name,
                        p.boxes_per_carton,
                        p.unit
                      FROM sale_items si
                      JOIN products p ON si.product_id = p.id
                      WHERE si.sale_id IN ($in_sale_ids)
                      ORDER BY si.id ASC";
        $items_stmt = $pdo->query($items_sql);
        $all_items = $items_stmt ? $items_stmt->fetchAll(PDO::FETCH_ASSOC) : [];

        foreach ($all_items as $it) {
            $sid = $it['sale_id'];
            $bpc = max((int)($it['boxes_per_carton'] ?? 1), 1);
            $qty = (int)$it['quantity'];

            if ($bpc > 1) {
                $cartons = intdiv($qty, $bpc);
                $loose = $qty % $bpc;
            } else {
                $cartons = 0;
                $loose = $qty;
            }

            $it['cartons'] = $cartons;
            $it['loose'] = $loose;
            $it['bpc'] = $bpc;

            $items_by_sale[$sid][] = $it;
        }
    }
}

// Attach items to each displayed sale
foreach ($sales as &$s) {
    $sid = $s['sale_id'];
    $s['items'] = $items_by_sale[$sid] ?? [];

    $s_cartons = 0;
    $s_boxes = 0;
    $s_amount = 0;
    $prod_names = [];

    foreach ($s['items'] as $it) {
        $s_cartons += $it['cartons'];
        $s_boxes += $it['loose'];
        $s_amount += (float)$it['subtotal'];
        $prod_names[] = $it['product_name'] . ' ' . $it['product_code'];
    }

    $s['total_cartons'] = $s_cartons;
    $s['total_boxes'] = $s_boxes;
    $s['calculated_amount'] = $s_amount;
    $s['product_search_blob'] = implode(' ', $prod_names);
}
unset($s);

// Format helper for numbers (trade price / amount)
function fmtNum($n) {
    $f = (float)$n;
    if (floor($f) == $f) {
        return number_format($f, 0);
    }
    return number_format($f, 2);
}

// Labels for filter summary
$period_desc = 'All Dates';
if ($from && $to) {
    $period_desc = ($from === $to) ? formatDate($from) : formatDate($from) . ' to ' . formatDate($to);
} elseif ($from) {
    $period_desc = 'From ' . formatDate($from);
} elseif ($to) {
    $period_desc = 'Until ' . formatDate($to);
}

$salesman_label = 'All Salesmen';
if ($salesman_id > 0) {
    foreach ($all_salesmen as $sm) {
        if ((int)$sm['id'] === $salesman_id) {
            $salesman_label = $sm['full_name'];
            break;
        }
    }
}

$area_label = $area !== '' ? $area : 'All Areas';


$printed_by = $_SESSION['user_name'] ?? '';
$yesterday   = date('Y-m-d', strtotime('-1 day'));
$week_start  = date('Y-m-d', strtotime('-6 days'));
$month_start = date('Y-m-01');

$build_page_url = function($target_page = 1, $want_show_all = false, $override_from = null, $override_to = null) use ($from, $to, $area, $salesman_id, $ob_ids, $q) {
    $parts = [];
    $f = $override_from !== null ? $override_from : $from;
    $t = $override_to !== null ? $override_to : $to;
    $parts[] = 'from=' . urlencode($f);
    $parts[] = 'to=' . urlencode($t);
    if ($area !== '') $parts[] = 'area=' . urlencode($area);
    if ($salesman_id > 0) $parts[] = 'salesman_id=' . (int)$salesman_id;
    foreach ($ob_ids as $oid) {
        $parts[] = 'order_booker_id[]=' . (int)$oid;
    }
    if ($q !== '') $parts[] = 'q=' . urlencode($q);
    if ($want_show_all) {
        $parts[] = 'show_all=1';
    } elseif ($target_page > 1) {
        $parts[] = 'page=' . (int)$target_page;
    }
    return 'total_sale_invoices.php?' . implode('&', $parts);
};

require_once dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="card shadow-sm border-0 mb-4">
  <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center d-print-none border-bottom">
<div class="d-flex align-items-center">
        <div class="icon-circle bg-primary-soft text-primary mr-3">
          <i class="fas fa-file-invoice-dollar fa-lg"></i>
        </div>
        <div>
          <h5 class="mb-0 font-weight-bold text-dark">
            Total Sale Invoices
          </h5>
        </div>
      </div>
    <div class="d-flex flex-wrap mt-2 mt-md-0">
      <?php if (!empty($sales)): ?>
      <button type="button" class="btn btn-sm btn-primary shadow-sm mr-2" onclick="window.print()">
        <i class="fas fa-print mr-1"></i> Print <?= $show_all || $total_pages === 1 ? 'Invoices' : 'Page' ?> (<?=count($sales)?>)
      </button>
      <?php endif; ?>
      <?php if (!$show_all && $grand_total_vouchers > $per_page): ?>
      <a href="<?=htmlspecialchars($build_page_url(1, true))?>" class="btn btn-sm btn-outline-primary mr-2" onclick="return confirm('Load all <?=$grand_total_vouchers?> invoices for printing? Large batches may take a few seconds to render.');">
        <i class="fas fa-layer-group mr-1"></i> Load All (<?=$grand_total_vouchers?>)
      </a>
      <?php elseif ($show_all && $grand_total_vouchers > $per_page): ?>
      <a href="<?=htmlspecialchars($build_page_url(1, false))?>" class="btn btn-sm btn-outline-secondary mr-2">
        <i class="fas fa-list mr-1"></i> Paged View (<?=$per_page?>/page)
      </a>
      <?php endif; ?>
      <a href="invoices.php" class="btn btn-sm btn-outline-secondary mr-2">
        <i class="fas fa-file-invoice mr-1"></i> Invoices
      </a>
      <a href="index.php" class="btn btn-sm btn-success">
        <i class="fas fa-plus mr-1"></i> Take Order
      </a>
    </div>
  </div>

  <div class="card-body p-3 p-md-4">

    <!-- Filters Form -->
    <form method="get" id="totalSaleInvoicesFilterForm" class="d-print-none mb-4 p-3 rounded-lg border bg-light shadow-sm">
      <div class="row g-2 align-items-end">
        <div class="col-lg-2 col-md-4 col-sm-6 mb-2">
          <label class="form-label font-weight-bold text-xs text-uppercase text-muted mb-1">From Date</label>
          <input type="date" name="from" id="fromDate" class="form-control form-control-sm" value="<?=htmlspecialchars($from)?>">
        </div>
        <div class="col-lg-2 col-md-4 col-sm-6 mb-2">
          <label class="form-label font-weight-bold text-xs text-uppercase text-muted mb-1">To Date</label>
          <input type="date" name="to" id="toDate" class="form-control form-control-sm" value="<?=htmlspecialchars($to)?>">
        </div>
        <div class="col-lg-2 col-md-4 col-sm-6 mb-2">
          <label class="form-label font-weight-bold text-xs text-uppercase text-muted mb-1">Area</label>
          <select name="area" class="form-control form-control-sm auto-submit-select">
            <option value="">-- All Areas --</option>
            <?php foreach ($allowed_areas as $an): ?>
            <option value="<?=htmlspecialchars($an)?>" <?= $area === $an ? 'selected' : '' ?>><?=htmlspecialchars($an)?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-lg-2 col-md-4 col-sm-6 mb-2">
          <label class="form-label font-weight-bold text-xs text-uppercase text-muted mb-1">Delivery Man</label>
          <select name="salesman_id" class="form-control form-control-sm auto-submit-select">
            <option value="">-- All Salesmen --</option>
            <?php foreach ($all_salesmen as $se): ?>
            <option value="<?=$se['id']?>" <?= $salesman_id === (int)$se['id'] ? 'selected' : '' ?>><?=htmlspecialchars($se['full_name'])?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <?php if (isAdmin()): ?>
        <div class="col-lg-2 col-md-4 col-sm-6 mb-2">
          <label class="form-label font-weight-bold text-xs text-uppercase text-muted mb-1">Order Booker</label>
          <div class="dropdown w-100">
            <button class="btn btn-outline-secondary dropdown-toggle w-100 text-truncate text-left btn-sm d-flex align-items-center justify-content-between" type="button" id="obFilterBtn" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" style="height: 31px; font-size: 0.8125rem;" title="<?=htmlspecialchars($ob_name !== '' ? $ob_name : 'All Order Bookers')?>">
              <span class="text-truncate mr-1"><i class="fas fa-user-tag text-info mr-1"></i> <span id="obFilterLabel"><?php if (!$ob_ids) { echo '-- All Order Bookers --'; } elseif (count($ob_ids) === 1) { echo htmlspecialchars($ob_name); } else { echo count($ob_ids) . ' Selected'; } ?></span></span>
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
        <?php endif; ?>
        <div class="col-lg-<?=isAdmin() ? '2' : '4'?> col-md-4 col-sm-6 mb-2">
          <label class="form-label font-weight-bold text-xs text-uppercase text-muted mb-1">Search Keywords</label>
          <input type="text" name="q" class="form-control form-control-sm" placeholder="Invoice / Customer / Phone..." value="<?=htmlspecialchars($q)?>">
        </div>
      </div>

      <div class="d-flex flex-wrap justify-content-between align-items-center pt-2 border-top mt-2">
        <div class="d-flex flex-wrap align-items-center mb-2 mb-sm-0">
          <span class="small text-muted font-weight-bold mr-2">Quick Range:</span>
          <a href="<?=htmlspecialchars($build_page_url(1, false, $today, $today))?>" class="btn btn-xs <?= ($from === $today && $to === $today) ? 'btn-primary' : 'btn-outline-secondary' ?> mr-1">Today</a>
          <a href="<?=htmlspecialchars($build_page_url(1, false, $yesterday, $yesterday))?>" class="btn btn-xs <?= ($from === $yesterday && $to === $yesterday) ? 'btn-primary' : 'btn-outline-secondary' ?> mr-1">Yesterday</a>
          <a href="<?=htmlspecialchars($build_page_url(1, false, $week_start, $today))?>" class="btn btn-xs <?= ($from === $week_start && $to === $today) ? 'btn-primary' : 'btn-outline-secondary' ?> mr-1">Last 7 Days</a>
          <a href="<?=htmlspecialchars($build_page_url(1, false, $month_start, $today))?>" class="btn btn-xs <?= ($from === $month_start && $to === $today) ? 'btn-primary' : 'btn-outline-secondary' ?> mr-1">This Month</a>
        </div>
        <div>
          <a href="total_sale_invoices.php" class="btn btn-sm btn-outline-secondary mr-2"><i class="fas fa-undo mr-1"></i> Reset</a>
          <button type="submit" class="btn btn-sm btn-primary px-3 shadow-sm"><i class="fas fa-filter mr-1"></i> Apply Filter</button>
        </div>
      </div>
    </form>

    <!-- On-Screen KPI Summary Cards -->
    <div class="row mb-4 d-print-none">
      <div class="col-xl-2 col-md-4 col-6 mb-3">
        <div class="card border-0 shadow-sm rounded-lg bg-white h-100 kpi-stat-card border-left-primary">
          <div class="card-body p-3">
            <div class="d-flex align-items-center justify-content-between">
              <div>
                <div class="text-xs font-weight-bold text-muted text-uppercase mb-1">Vouchers</div>
                <div class="h5 mb-0 font-weight-bold text-gray-800"><?=$grand_total_vouchers?></div>
              </div>
              <div class="stat-icon text-primary bg-primary-soft">
                <i class="fas fa-receipt"></i>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="col-xl-2 col-md-4 col-6 mb-3">
        <div class="card border-0 shadow-sm rounded-lg bg-white h-100 kpi-stat-card border-left-info">
          <div class="card-body p-3">
            <div class="d-flex align-items-center justify-content-between">
              <div>
                <div class="text-xs font-weight-bold text-muted text-uppercase mb-1">Total Items</div>
                <div class="h5 mb-0 font-weight-bold text-gray-800"><?=$grand_total_items?></div>
              </div>
              <div class="stat-icon text-info bg-info-soft">
                <i class="fas fa-boxes"></i>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="col-xl-2 col-md-4 col-6 mb-3">
        <div class="card border-0 shadow-sm rounded-lg bg-white h-100 kpi-stat-card border-left-success">
          <div class="card-body p-3">
            <div class="d-flex align-items-center justify-content-between">
              <div>
                <div class="text-xs font-weight-bold text-muted text-uppercase mb-1">Total Cartons</div>
                <div class="h5 mb-0 font-weight-bold text-success"><?=$grand_total_cartons?> <small style="font-size:0.7rem;">Ctn</small></div>
              </div>
              <div class="stat-icon text-success bg-success-soft">
                <i class="fas fa-archive"></i>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="col-xl-3 col-md-6 col-6 mb-3">
        <div class="card border-0 shadow-sm rounded-lg bg-white h-100 kpi-stat-card border-left-warning">
          <div class="card-body p-3">
            <div class="d-flex align-items-center justify-content-between">
              <div>
                <div class="text-xs font-weight-bold text-muted text-uppercase mb-1">Loose Boxes</div>
                <div class="h5 mb-0 font-weight-bold text-warning"><?=$grand_total_boxes?></div>
              </div>
              <div class="stat-icon text-warning bg-warning-soft">
                <i class="fas fa-cube"></i>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="col-xl-3 col-md-6 col-12 mb-3">
        <div class="card border-0 shadow-sm rounded-lg bg-white h-100 kpi-stat-card border-left-dark">
          <div class="card-body p-3">
            <div class="d-flex align-items-center justify-content-between">
              <div>
                <div class="text-xs font-weight-bold text-muted text-uppercase mb-1">Total Bill Amount</div>
                <div class="h5 mb-0 font-weight-bold text-primary"><?=formatCurrency($grand_total_amount)?></div>
              </div>
              <div class="stat-icon text-dark bg-dark-soft">
                <i class="fas fa-money-bill-wave"></i>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Live on-screen search filter + Pagination Summary -->
    <?php if (!empty($sales)): ?>
    <?php
      $range_start = $show_all ? 1 : ($offset + 1);
      $range_end   = $show_all ? $grand_total_vouchers : min($grand_total_vouchers, $offset + count($sales));
    ?>
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 p-2 bg-white rounded border d-print-none shadow-sm">
      <div class="d-flex align-items-center mb-2 mb-md-0" style="max-width: 380px; width: 100%;">
        <div class="input-group input-group-sm">
          <div class="input-group-prepend"><span class="input-group-text bg-white border-right-0"><i class="fas fa-search text-muted"></i></span></div>
          <input type="text" id="liveVoucherSearch" class="form-control border-left-0" placeholder="Filter visible vouchers...">
          <div class="input-group-append">
            <button class="btn btn-outline-secondary" type="button" id="clearLiveSearch" title="Clear"><i class="fas fa-times"></i></button>
          </div>
        </div>
      </div>
      <div class="d-flex flex-wrap align-items-center small text-muted">
        <span class="mr-2">Showing <strong class="text-dark"><?=$range_start?>&ndash;<?=$range_end?></strong> of <strong class="text-dark"><?=$grand_total_vouchers?></strong> vouchers</span>
        <?php if (!$show_all && $total_pages > 1): ?>
          <div class="btn-group btn-group-sm mr-2">
            <a href="<?=htmlspecialchars($build_page_url(max(1, $page - 1)))?>" class="btn btn-outline-secondary <?= $page <= 1 ? 'disabled' : '' ?>"><i class="fas fa-chevron-left"></i> Prev</a>
            <span class="btn btn-light border disabled font-weight-bold text-dark">Page <?=$page?> / <?=$total_pages?></span>
            <a href="<?=htmlspecialchars($build_page_url(min($total_pages, $page + 1)))?>" class="btn btn-outline-secondary <?= $page >= $total_pages ? 'disabled' : '' ?>">Next <i class="fas fa-chevron-right"></i></a>
          </div>
        <?php endif; ?>
      </div>
    </div>
    <?php endif; ?>

    <?php if (empty($sales)): ?>
      <div class="alert alert-light border text-center py-5 shadow-sm">
        <div class="text-muted mb-3"><i class="fas fa-truck-loading fa-3x"></i></div>
        <h5 class="text-dark font-weight-bold">No delivery orders found</h5>
        <p class="text-muted small mb-0">No active delivery orders matched your selected date range or filter criteria.</p>
      </div>
    <?php else: ?>

      <!-- PRINT-ONLY PAGE HEADER (Hidden on Screen, Shows on Print) -->
      <div class="d-none d-print-block mb-3">
        <!-- Top Grey Header Box -->
        <div class="dsr-header-box">
          <div class="dsr-brand-title">MEHBOOB TRADERS</div>
          <div class="dsr-brand-subtitle">TOTAL SALE INVOICES</div>
        </div>

        <!-- 3-Column Metadata Header Grid -->
        <div class="dsr-meta-grid">
          <!-- Left Column -->
          <div class="dsr-meta-col dsr-meta-left">
            <div class="dsr-meta-row">
              <span class="meta-lbl">Delivery Man:</span>
              <span class="meta-val"><?=htmlspecialchars($salesman_label)?></span>
            </div>
            <div class="dsr-meta-row">
              <span class="meta-lbl">Order Booker:</span>
              <span class="meta-val"><?=htmlspecialchars($ob_name ?: 'All Bookers')?></span>
            </div>
            <div class="dsr-meta-row">
              <span class="meta-lbl">Area:</span>
              <span class="meta-val"><?=htmlspecialchars($area_label)?></span>
            </div>
          </div>

          <!-- Middle Column -->
          <div class="dsr-meta-col dsr-meta-mid text-center">
            <div class="dsr-booking-box">
              <span class="dsr-booking-lbl">Total Bill Amount:</span>
              <span class="dsr-booking-val">PKR <?=formatCurrency($grand_total_amount)?></span>
            </div>
            <div class="dsr-meta-row mt-1">
              <span class="meta-lbl">Total Cartons:</span>
              <span class="meta-val"><?=$grand_total_cartons?> Ctn</span>
            </div>
          </div>

          <!-- Right Column -->
          <div class="dsr-meta-col dsr-meta-right text-right">
            <div class="dsr-meta-row">
              <span class="meta-lbl">Period:</span>
              <span class="meta-val"><?=htmlspecialchars($period_desc)?></span>
            </div>
            <div class="dsr-meta-row">
              <span class="meta-lbl">Total Vouchers:</span>
              <span class="meta-val"><?=$grand_total_vouchers?></span>
            </div>
            <div class="dsr-meta-row">
              <span class="meta-lbl">Total Items:</span>
              <span class="meta-val"><?=$grand_total_items?></span>
            </div>
          </div>
        </div>
      </div>

      <!-- VOUCHERS CONTAINER (EXACT SAMPLE LAYOUT FOR SCREEN + PRINT) -->
      <div id="vouchersList">
        <?php foreach ($sales as $sale): 
          $cust_code = $sale['customer_no'] ?: ('CUS-' . str_pad($sale['customer_id'], 4, '0', STR_PAD_LEFT));
          $cust_area_bracket = !empty($sale['customer_area']) ? ' (' . htmlspecialchars($sale['customer_area']) . ')' : '';
          $cust_line1 = htmlspecialchars($cust_code . ': ' . ($sale['customer_name'] ?: 'Walk-in Customer')) . $cust_area_bracket;
          $cust_line2 = htmlspecialchars($sale['customer_address'] ?: ($sale['customer_area'] ?: $sale['customer_city'] ?: ''));
          $cust_phone = htmlspecialchars($sale['customer_phone'] ?: '');
          $previous_balance = (float)($sale['previous_balance'] ?? 0);
          $previous_balance_label = ($previous_balance < 0 ? '- ' : '') . 'PKR ' . fmtNum(abs($previous_balance));
          $total_balance = (float)($sale['due_amount'] ?? $sale['total_amount']) + $previous_balance;
          $total_balance_label = ($total_balance < 0 ? '- ' : '') . 'PKR ' . fmtNum(abs($total_balance));

          $deliv_raw = $sale['delivery_date'] ?: $sale['sale_date'];
          $info_delivery_date = date('d-m-Y', strtotime($deliv_raw));
          $info_order_date = date('d-m-Y', strtotime($sale['sale_date']));
          $info_voucher = htmlspecialchars($sale['invoice_no']);
          $info_salesman = htmlspecialchars($sale['salesman_name'] ?: 'Unassigned');
          $info_ob = htmlspecialchars($sale['order_booker_name'] ?: ($sale['order_booker_username'] ?: 'Office'));
          
          $item_count = count($sale['items']);
          $search_text = strtolower($cust_line1 . ' ' . $cust_line2 . ' ' . $info_voucher . ' ' . $info_salesman . ' ' . $info_ob . ' ' . $cust_phone . ' ' . ($sale['product_search_blob'] ?? ''));
        ?>

        <div class="voucher-wrapper mb-3" data-search="<?=htmlspecialchars($search_text)?>" id="voucher-sale-<?=$sale['sale_id']?>">
          
          <!-- On-Screen Action Bar for Shortcuts (Screen Only) -->
          <div class="voucher-screen-toolbar d-flex justify-content-between align-items-center px-3 py-1 bg-white border border-bottom-0 rounded-top d-print-none">
            <div class="d-flex align-items-center">
              <span class="badge badge-light border text-dark mr-2"><i class="fas fa-hashtag text-muted mr-1"></i><?=$info_voucher?></span>
              <span class="badge badge-primary-soft mr-2"><i class="fas fa-calendar-check mr-1"></i>Delivery: <?=$info_delivery_date?></span>
              <?php if (!empty($sale['customer_phone'])): ?>
              <a href="tel:<?=$cust_phone?>" class="small text-muted mr-2 text-decoration-none" title="Call Customer">
                <i class="fas fa-phone text-success mr-1"></i><?=$cust_phone?>
              </a>
              <?php endif; ?>
            </div>
            <div class="d-flex align-items-center">
              <a href="invoice.php?id=<?=$sale['sale_id']?>" target="_blank" class="btn btn-xs btn-outline-primary mr-1" title="View Full Invoice">
                <i class="fas fa-eye mr-1"></i> View Invoice
              </a>
              <a href="invoice.php?id=<?=$sale['sale_id']?>&print=1" target="_blank" class="btn btn-xs btn-outline-secondary" title="Print Single Invoice">
                <i class="fas fa-print mr-1"></i> Print Invoice
              </a>
            </div>
          </div>

          <div class="voucher-box">
            
            <!-- BRAND HEADER -->
            <div class="voucher-brand-header">
              <div class="vbh-title">MEHBOOB TRADERS</div>
              <div class="vbh-sub">SALE INVOICE</div>
            </div>

            <!-- HEADER SECTION (Customer & Voucher Details) -->
            <table class="voucher-head-table">
              <tr>
                <!-- LEFT: CUSTOMER DETAILS -->
                <td class="vh-left" style="width: 58%;">
                  <div class="vh-content">
                    <div class="vh-line vh-cust-name font-weight-bold"><?=$cust_line1?></div>
                    <div class="vh-line vh-address"><?=$cust_line2 !== '' ? $cust_line2 : '&nbsp;'?></div>
                    <div class="vh-line">Cell No: <span class="font-weight-bold"><?=$cust_phone !== '' ? $cust_phone : 'N/A'?></span></div>
                    <div class="vh-line">Previous Balance: <span class="font-weight-bold"><?=$previous_balance_label?></span></div>
                    <div class="vh-line">Total Balance: <span class="font-weight-bold text-dark"><?=$total_balance_label?></span></div>
                  </div>
                </td>

                <!-- RIGHT: VOUCHER DETAILS -->
                <td class="vh-right" style="width: 42%;">
                  <div class="vh-content">
                    <div class="vh-line">Voucher No: <span class="font-weight-bold text-primary-print"><?=$info_voucher?></span></div>
                    <div class="vh-line">Delivery Date: <span class="font-weight-bold"><?=$info_delivery_date?></span></div>
                    <div class="vh-line">Order Date: <span class="font-weight-bold"><?=$info_order_date?></span></div>
                    <div class="vh-line">Delivery Man: <span class="font-weight-bold"><?=$info_salesman?></span></div>
                    <div class="vh-line">Order Booker: <span class="font-weight-bold"><?=$info_ob?></span></div>
                  </div>
                </td>
              </tr>
            </table>

            <!-- ITEMS TABLE -->
            <table class="voucher-items-table">
              <thead>
                <tr>
                  <th class="col-item text-left">Item / Product Name</th>
                  <th class="col-carton text-center" style="width: 12%;">Carton</th>
                  <th class="col-box text-center" style="width: 12%;">Box</th>
                  <th class="col-price text-right" style="width: 16%;">Trade Price</th>
                  <th class="col-amount text-right" style="width: 17%;">Amount</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($sale['items'])): ?>
                <tr>
                  <td colspan="5" class="text-center text-muted py-2">No items in this voucher</td>
                </tr>
                <?php else: ?>
                  <?php foreach ($sale['items'] as $it): 
                    $prod_label = ($it['product_code'] ? htmlspecialchars($it['product_code']) . ': ' : '') . htmlspecialchars($it['product_name']);
                  ?>
                  <tr class="voucher-first-item-row">
                    <td class="col-item font-weight-bold"><?=$prod_label?></td>
                    <td class="col-carton text-center"><?=$it['cartons']?></td>
                    <td class="col-box text-center"><?=$it['loose']?></td>
                    <td class="col-price text-right"><?=fmtNum($it['price'])?></td>
                    <td class="col-amount text-right"><?=fmtNum($it['subtotal'])?></td>
                  </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
              <tfoot>
                <tr class="voucher-total-row font-weight-bold">
                  <td class="col-item text-left"><?=$item_count?> &lt;--- T O T A L ---&gt;</td>
                  <td class="col-carton text-center"><?=$sale['total_cartons']?></td>
                  <td class="col-box text-center"><?=$sale['total_boxes']?></td>
                  <td class="col-price text-right"></td>
                  <td class="col-amount text-right"><?=fmtNum($sale['total_amount'])?></td>
                </tr>
              </tfoot>
            </table>

          </div>
        </div>

        <?php endforeach; ?>
      </div>

      <?php if (!$show_all && $total_pages > 1): ?>
      <nav aria-label="Vouchers pagination" class="d-print-none mt-3 mb-2 d-flex flex-wrap justify-content-between align-items-center p-2 bg-light rounded border">
        <div class="small text-muted mb-2 mb-sm-0">
          Showing <strong><?=$range_start?>&ndash;<?=$range_end?></strong> of <strong><?=$grand_total_vouchers?></strong> vouchers
        </div>
        <ul class="pagination pagination-sm mb-0">
          <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
            <a class="page-link" href="<?=htmlspecialchars($build_page_url(max(1, $page - 1)))?>">&laquo; Prev</a>
          </li>
          <?php
            $p_start = max(1, $page - 2);
            $p_end   = min($total_pages, $page + 2);
            if ($p_start > 1) {
                echo '<li class="page-item"><a class="page-link" href="' . htmlspecialchars($build_page_url(1)) . '">1</a></li>';
                if ($p_start > 2) echo '<li class="page-item disabled"><span class="page-link">&hellip;</span></li>';
            }
            for ($pi = $p_start; $pi <= $p_end; $pi++) {
                $active_cls = ($pi === $page) ? ' active' : '';
                echo '<li class="page-item' . $active_cls . '"><a class="page-link" href="' . htmlspecialchars($build_page_url($pi)) . '">' . $pi . '</a></li>';
            }
            if ($p_end < $total_pages) {
                if ($p_end < $total_pages - 1) echo '<li class="page-item disabled"><span class="page-link">&hellip;</span></li>';
                echo '<li class="page-item"><a class="page-link" href="' . htmlspecialchars($build_page_url($total_pages)) . '">' . $total_pages . '</a></li>';
            }
          ?>
          <li class="page-item <?= $page >= $total_pages ? 'disabled' : '' ?>">
            <a class="page-link" href="<?=htmlspecialchars($build_page_url(min($total_pages, $page + 1)))?>">Next &raquo;</a>
          </li>
        </ul>
      </nav>
      <?php endif; ?>

      <!-- Printable Footer -->
      <div class="delivery-print-footer d-none d-print-block mt-4 pt-2">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <div style="width: 45%; border-top: 1px dashed #000; text-align: center; padding-top: 4px;">
            <strong>Salesman / Delivery Man Signature</strong>
          </div>
          <div style="width: 45%; border-top: 1px dashed #000; text-align: center; padding-top: 4px;">
            <strong>Customer / Receiver Signature</strong>
          </div>
        </div>
        <div class="d-flex justify-content-between align-items-center border-top pt-1">
          <div class="footer-powered font-weight-bold">POWERED BY: MEHBOOB TRADERS &middot; Wholesale Management System</div>
          <div class="footer-meta text-muted">Printed on <?=date('d-m-Y H:i')?> &middot; <?=$period_desc?></div>
        </div>
      </div>

    <?php endif; ?>

  </div>
</div>

<style>
/* Base Screen Styling */
.icon-circle {
  width: 42px;
  height: 42px;
  border-radius: 50%;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}
.bg-primary-soft { background-color: rgba(13, 110, 253, 0.10); color: #0d6efd; }
.bg-info-soft    { background-color: rgba(13, 202, 240, 0.12); color: #0dcaf0; }
.bg-success-soft { background-color: rgba(255, 193, 7, 0.15); color: #198754; }
.bg-warning-soft { background-color: rgba(255, 193, 7, 0.15); color: #b45309; }
.bg-dark-soft    { background-color: rgba(33, 37, 41, 0.10); color: #212529; }

.border-left-primary { border-left: 4px solid #0d6efd !important; }
.border-left-info    { border-left: 4px solid #0dcaf0 !important; }
.border-left-success { border-left: 4px solid #198754 !important; }
.border-left-warning { border-left: 4px solid #f59e0b !important; }
.border-left-dark    { border-left: 4px solid #343a40 !important; }

.kpi-stat-card {
  transition: transform 0.15s ease, box-shadow 0.15s ease;
}
.kpi-stat-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 .5rem 1rem rgba(0,0,0,.08) !important;
}

.stat-icon {
  width: 38px;
  height: 38px;
  border-radius: 8px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 16px;
}

.btn-xs {
  padding: 0.2rem 0.5rem;
  font-size: 0.75rem;
  line-height: 1.2;
}

.voucher-screen-toolbar {
  font-size: 12px;
  background-color: #f8fafc !important;
  border-color: #cbd5e1 !important;
}

.voucher-box {
  background: #ffffff;
  border: 1.5px solid #334155;
  border-radius: 0 0 2px 2px;
  overflow: hidden;
  box-shadow: 0 1px 3px rgba(0,0,0,0.05);
}

.voucher-brand-header {
  background-color: #f1f5f9;
  border-bottom: 1.5px solid #334155;
  padding: 4px 10px;
  text-align: center;
}
.voucher-brand-header .vbh-title {
  font-size: 15px;
  font-weight: 900;
  letter-spacing: 0.5px;
  color: #0f172a;
  text-transform: uppercase;
  line-height: 1.2;
}
.voucher-brand-header .vbh-sub {
  font-size: 11px;
  font-weight: 800;
  color: #475569;
  letter-spacing: 0.5px;
  text-transform: uppercase;
  line-height: 1.2;
}

.voucher-head-table {
  width: 100%;
  border-collapse: collapse;
  border-bottom: 1.5px solid #334155;
}

.voucher-head-table td {
  vertical-align: top;
  padding: 0;
  border: none;
}

.voucher-head-table td.vh-left {
  border-right: 1.5px solid #334155;
}

.vh-title-bar {
  background-color: #e2e8f0;
  color: #0f172a;
  font-weight: 800;
  font-size: 11px;
  letter-spacing: 0.5px;
  text-align: center;
  padding: 3px 6px;
  border-bottom: 1px solid #cbd5e1;
  text-transform: uppercase;
}

.vh-content {
  padding: 8px 12px;
  font-size: 13.5px;
  line-height: 1.5;
  color: #0f172a;
}

.vh-line {
  margin-bottom: 2px;
}

.vh-cust-name {
  font-size: 15px;
  font-weight: 800;
  color: #000000;
}

/* Screen: voucher items table */
.voucher-items-table {
  width: 100%;
  border-collapse: collapse;
  table-layout: fixed;
}

.voucher-items-table th {
  background-color: #f1f5f9;
  color: #0f172a;
  font-size: 13.5px;
  font-weight: 700;
  padding: 6px 10px;
  border: 1px solid #94a3b8;
  vertical-align: middle;
}

.voucher-items-table td {
  font-size: 14px;
  padding: 6px 10px;
  border: 1px solid #cbd5e1;
  color: #0f172a;
  vertical-align: middle;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.voucher-items-table tfoot td {
  background-color: #f8fafc;
  border-top: 1.5px solid #475569;
  border-bottom: 1px solid #475569;
  font-size: 14.5px;
  padding: 6px 10px;
  color: #000000;
}

.voucher-total-row td {
  font-size: 15px !important;
}

/* Print Specific Rules matching exact sample paper */
@media print {
  @page {
    size: A4 portrait;
    margin: 8mm 6mm 14mm 6mm;
    @bottom-left {
      content: "Mehboob Traders \B7  Sale Invoices";
      font-size: 8pt;
      font-family: Arial, Helvetica, sans-serif;
      color: #64748b;
    }
    @bottom-right {
      content: "Page " counter(page) " of " counter(pages);
      font-size: 8.5pt;
      font-weight: bold;
      font-family: Arial, Helvetica, sans-serif;
      color: #0f172a;
    }
  }

  body {
    background: #ffffff !important;
    color: #000000 !important;
    font-size: 13.5px !important;
    -webkit-print-color-adjust: exact !important;
    print-color-adjust: exact !important;
  }

  .card {
    border: none !important;
    box-shadow: none !important;
    padding: 0 !important;
    margin: 0 !important;
  }

  .card-body {
    padding: 0 !important;
  }

  .d-print-none {
    display: none !important;
  }

  /* Page Print Header */
  .dsr-header-box {
    background-color: #f1f5f9 !important;
    -webkit-print-color-adjust: exact !important;
    print-color-adjust: exact !important;
    border: 1.5px solid #000000 !important;
    padding: 6px 8px !important;
    text-align: center !important;
    margin-bottom: 6px !important;
  }
  .dsr-brand-title {
    font-size: 20px !important;
    font-weight: 900 !important;
    color: #000000 !important;
    letter-spacing: 0.5px !important;
    line-height: 1.2 !important;
  }
  .dsr-brand-subtitle {
    font-size: 14px !important;
    font-weight: 800 !important;
    color: #000000 !important;
    line-height: 1.2 !important;
  }
  .dsr-meta-grid {
    display: flex !important;
    justify-content: space-between !important;
    align-items: flex-start !important;
    border-bottom: 1.5px solid #000000 !important;
    padding-bottom: 5px !important;
    margin-bottom: 10px !important;
    font-size: 12px !important;
    line-height: 1.35 !important;
  }
  .dsr-meta-col {
    flex: 1 !important;
  }
  .dsr-meta-row {
    margin-bottom: 2px !important;
  }
  .dsr-meta-col .meta-lbl {
    color: #000000 !important;
    font-weight: 700 !important;
    display: inline-block !important;
    min-width: 90px !important;
    font-size: 12px !important;
  }
  .dsr-meta-col .meta-val {
    color: #000000 !important;
    font-size: 13.5px !important;
    font-weight: 700 !important;
  }
  .dsr-booking-box {
    border: 1.5px solid #000000 !important;
    padding: 2px 8px !important;
    background: #ffffff !important;
    display: inline-block !important;
  }
  .dsr-booking-lbl {
    font-size: 12px !important;
    font-weight: 800 !important;
    text-transform: uppercase !important;
  }
  .dsr-booking-val {
    font-size: 16px !important;
    font-weight: 900 !important;
    color: #000000 !important;
    margin-left: 4px !important;
  }

  .voucher-wrapper {
    page-break-inside: auto !important;
    break-inside: auto !important;
    margin-bottom: 12px !important;
  }

  .voucher-box {
    border: 1.5px solid #000000 !important;
    border-radius: 0 !important;
    box-shadow: none !important;
    background: #ffffff !important;
    page-break-inside: auto !important;
    break-inside: auto !important;
  }

  .voucher-brand-header {
    background-color: #e5e7eb !important;
    border-bottom: 1.5px solid #000000 !important;
    padding: 4px 8px !important;
    text-align: center !important;
    page-break-inside: avoid !important;
    break-inside: avoid !important;
    page-break-after: avoid !important;
    break-after: avoid !important;
  }
  .voucher-brand-header .vbh-title {
    font-size: 17px !important;
    font-weight: 900 !important;
    color: #000000 !important;
    letter-spacing: 0.5px !important;
    text-transform: uppercase !important;
    line-height: 1.2 !important;
  }
  .voucher-brand-header .vbh-sub {
    font-size: 12px !important;
    font-weight: 800 !important;
    color: #000000 !important;
    letter-spacing: 0.5px !important;
    text-transform: uppercase !important;
    line-height: 1.2 !important;
  }

  .voucher-head-table {
    border-bottom: 1.5px solid #000000 !important;
    page-break-inside: avoid !important;
    break-inside: avoid !important;
    page-break-after: avoid !important;
    break-after: avoid !important;
  }

  .voucher-head-table td.vh-left {
    border-right: 1.5px solid #000000 !important;
  }

  .vh-title-bar {
    background-color: #e5e7eb !important;
    color: #000000 !important;
    border-bottom: 1px solid #000000 !important;
    font-weight: 800 !important;
    font-size: 12px !important;
    padding: 4px 8px !important;
  }

  .vh-content {
    font-size: 14px !important;
    line-height: 1.5 !important;
    color: #000000 !important;
    padding: 8px 12px !important;
  }

  .vh-cust-name {
    font-size: 16px !important;
    font-weight: 900 !important;
    color: #000000 !important;
  }

  .voucher-items-table {
    table-layout: fixed !important;
    width: 100% !important;
    page-break-inside: auto !important;
    break-inside: auto !important;
  }

  .voucher-items-table thead {
    display: table-header-group !important;
    page-break-after: avoid !important;
    break-after: avoid !important;
  }

  .voucher-items-table tr {
    page-break-inside: avoid !important;
    break-inside: avoid !important;
  }

  .voucher-items-table tr.voucher-first-item-row {
    page-break-before: avoid !important;
    break-before: avoid !important;
    page-break-inside: avoid !important;
    break-inside: avoid !important;
  }

  .voucher-items-table th {
    background-color: #f3f4f6 !important;
    color: #000000 !important;
    font-size: 13.5px !important;
    font-weight: 800 !important;
    border: 1px solid #000000 !important;
    padding: 6px 8px !important;
  }

  .voucher-items-table td {
    font-size: 14.5px !important;
    font-weight: 600 !important;
    color: #000000 !important;
    border: 1px solid #4b5563 !important;
    padding: 6px 8px !important;
    white-space: normal !important;
    overflow: visible !important;
  }

  .voucher-items-table tfoot {
    display: table-row-group !important;
    page-break-inside: avoid !important;
    break-inside: avoid !important;
  }

  .voucher-items-table tfoot tr {
    page-break-inside: avoid !important;
    break-inside: avoid !important;
  }

  .voucher-items-table tfoot td {
    background-color: #f3f4f6 !important;
    border: 1px solid #000000 !important;
    border-top: 1.5px solid #000000 !important;
    font-size: 15px !important;
    font-weight: 900 !important;
    padding: 6px 8px !important;
  }

  .text-primary-print {
    color: #000000 !important;
  }

  .delivery-print-footer {
    border-top: 1px solid #9ca3af !important;
    padding-top: 8px !important;
    font-size: 12px !important;
    color: #000000 !important;
    page-break-inside: avoid !important;
    break-inside: avoid !important;
  }
}
</style>

<script>
$(document).ready(function(){
  // Auto-submit dropdown filters when changed
  $('.auto-submit-select').on('change', function(){
    $('#totalSaleInvoicesFilterForm').submit();
  });

  // ===== ORDER BOOKER MULTI-SELECT =====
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

  $(document).on('click', '.dropdown-menu label, .dropdown-menu .ob-filter-cb', function(e){
    e.stopPropagation();
  });

  refreshObFilterLabel();

  // Live on-screen search filter
  function filterVouchers() {
    var q = $.trim($('#liveVoucherSearch').val()).toLowerCase();

    if (!q) {
      $('.voucher-wrapper').show();
      return;
    }

    $('.voucher-wrapper').each(function(){
      var data = $(this).attr('data-search') || '';
      if (data.indexOf(q) !== -1) {
        $(this).show();
      } else {
        $(this).hide();
      }
    });
  }

  $('#liveVoucherSearch').on('keyup input', filterVouchers);

  $('#clearLiveSearch').on('click', function(){
    $('#liveVoucherSearch').val('');
    filterVouchers();
    $('#liveVoucherSearch').focus();
  });
});
</script>

<?php require_once dirname(__DIR__, 2) . '/includes/footer.php'; ?>