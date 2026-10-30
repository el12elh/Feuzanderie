<?php
$limit = 50;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

// ---- Filters ---------------------------------------------------------
// kind: all | topup | purchase. (To add a "Vente" filter, add a source here and in the SQL below.)
$kinds = ['all' => 'All', 'topup' => 'Top-Up', 'purchase' => 'Purchase'];
$kind  = $_GET['kind'] ?? 'all';
if (!isset($kinds[$kind])) $kind = 'all';
$supplier = trim((string)($_GET['supplier'] ?? ''));   // supplier = purchases.COMMENT
if ($supplier !== '') $kind = 'purchase';              // a supplier only exists on purchases

// Top-up types (for the Top-Up filter)
$topup_types = $pdo->query("SELECT ID_TOPUP_TYPE, NAME FROM ref_topup_type
    WHERE ID_TOPUP_TYPE IN (1, 2, 3, 4) ORDER BY ID_TOPUP_TYPE")->fetchAll();
$topup_type = ($kind === 'topup') ? (int)($_GET['type'] ?? 0) : 0;
if (!in_array($topup_type, array_map('intval', array_column($topup_types, 'ID_TOPUP_TYPE')), true)) {
    $topup_type = 0;                                   // unknown value = no type filter
}

$with_topups    = ($kind === 'all' || $kind === 'topup');
$with_purchases = ($kind === 'all' || $kind === 'purchase');
$filtered       = ($kind !== 'all');
$purchase_where = ($supplier !== '') ? ' WHERE TRIM(p.COMMENT) = :supplier' : '';
$topup_where    = ($topup_type > 0) ? ' AND t.ID_TOPUP_TYPE = :type' : '';

// Count + net amount of the filtered set (drives the pagination and the summary line)
$parts = [];
if ($with_topups)    $parts[] = "SELECT t.AMOUNT AS AMOUNT FROM wallet_topup t WHERE t.ID_TOPUP_TYPE IN (1, 2, 3, 4)" . $topup_where;
if ($with_purchases) $parts[] = "SELECT -p.AMOUNT AS AMOUNT FROM purchases p" . $purchase_where;
$stmt = $pdo->prepare("SELECT COUNT(*) AS N, COALESCE(SUM(AMOUNT), 0) AS NET FROM ("
    . implode(' UNION ALL ', $parts) . ") x");
if ($supplier !== '') $stmt->bindValue(':supplier', $supplier);
if ($topup_type > 0)  $stmt->bindValue(':type', $topup_type, PDO::PARAM_INT);
$stmt->execute();
$sum          = $stmt->fetch();
$total_rows   = (int)$sum['N'];
$filtered_net = (float)$sum['NET'];
$total_pages  = max(1, (int)ceil($total_rows / $limit));

// suppliers (purchases.COMMENT) with their number of receipts, for the dropdown + download
$suppliers = $pdo->query("SELECT TRIM(p.COMMENT) AS supplier, COUNT(*) AS N,
        SUM(p.RECEIPT_PATH IS NOT NULL AND p.RECEIPT_PATH <> '') AS RECEIPTS
    FROM purchases p
    WHERE p.COMMENT IS NOT NULL AND TRIM(p.COMMENT) <> ''
    GROUP BY TRIM(p.COMMENT)
    ORDER BY supplier")->fetchAll();
$supplier_receipts = 0;
foreach ($suppliers as $sh) {
    if ($sh['supplier'] === $supplier) $supplier_receipts = (int)$sh['RECEIPTS'];
}

// Global totals (money in / money out)
$totals = $pdo->query("SELECT
    (SELECT COALESCE(SUM(t.AMOUNT), 0) FROM wallet_topup t WHERE t.ID_TOPUP_TYPE IN (1, 2, 3, 4)) AS TOTAL_IN,
    (SELECT COALESCE(SUM(p.AMOUNT), 0) FROM purchases p) AS TOTAL_OUT
")->fetch();
$global_in    = (int)$totals['TOTAL_IN'];
$global_out   = -(int) round($totals['TOTAL_OUT']);   // shown as a negative number
$global_total = $global_in + $global_out;

$selects = [];
if ($with_topups) {
    $selects[] = "SELECT
        c.FIRST_NAME AS FIRST_NAME,
        c.LAST_NAME AS LAST_NAME,
        t.AMOUNT AS AMOUNT,
        r.NAME AS LABEL,
        t.CREATED_AT AS CREATED_AT,
        a.FIRST_NAME AS BY_FIRST_NAME,
        a.LAST_NAME AS BY_LAST_NAME,
        NULL AS RECEIPT_PATH
    FROM wallet_topup t
    JOIN customers c ON t.ID_CUSTOMER = c.ID_CUSTOMER
    LEFT JOIN users_customers uc ON t.ID_USER = uc.ID_USER
    LEFT JOIN customers a ON uc.ID_CUSTOMER = a.ID_CUSTOMER
    LEFT JOIN ref_topup_type r ON t.ID_TOPUP_TYPE = r.ID_TOPUP_TYPE
    WHERE t.ID_TOPUP_TYPE IN (1, 2, 3, 4)" . $topup_where;
}
if ($with_purchases) {
    $selects[] = "SELECT
        '-Amikale' AS FIRST_NAME,
        '' AS LAST_NAME,
        -p.AMOUNT AS AMOUNT,
        p.COMMENT AS LABEL,
        p.CREATED_AT AS CREATED_AT,
        a.FIRST_NAME AS BY_FIRST_NAME,
        a.LAST_NAME AS BY_LAST_NAME,
        p.RECEIPT_PATH AS RECEIPT_PATH
    FROM purchases p
    LEFT JOIN users_customers uc ON p.ID_USER = uc.ID_USER
    LEFT JOIN customers a ON uc.ID_CUSTOMER = a.ID_CUSTOMER" . $purchase_where;
}
// UNION ALL (not UNION): two identical rows must both stay, otherwise the counts and pages drift
$sql = "SELECT * FROM (" . implode(' UNION ALL ', $selects) . ") u
    ORDER BY CREATED_AT DESC, FIRST_NAME, LAST_NAME, LABEL
    LIMIT :limit OFFSET :offset";
$stmt = $pdo->prepare($sql);
if ($supplier !== '') $stmt->bindValue(':supplier', $supplier);
if ($topup_type > 0)  $stmt->bindValue(':type', $topup_type, PDO::PARAM_INT);
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$cash_flow = $stmt->fetchAll();

// Helpers
if (!function_exists('eur')) {
    // 12 -> "12€", 12.5 -> "12.50€"
    function eur($v, $signed = false) {
        $dec  = (abs($v - round($v)) > 0.001) ? 2 : 0;
        $sign = ($signed && $v > 0) ? '+' : '';
        return $sign . number_format($v, $dec, '.', '') . '€';
    }
}
if (!function_exists('cf_url')) {
    // Link to the cash-flow page keeping the filters (page 1 is omitted)
    function cf_url($kind, $supplier, $page = 1, $type = 0) {
        $q = [];
        if ($kind !== 'all')  $q['kind'] = $kind;
        if ($supplier !== '') $q['supplier'] = $supplier;
        if ($type > 0)        $q['type'] = $type;
        if ($page > 1)        $q['page'] = $page;
        return '?' . http_build_query($q) . '#cashflow';
    }
}
if (!function_exists('day_label')) {
    function day_label($datetime) {
        $d = date('Y-m-d', strtotime($datetime));
        if ($d === date('Y-m-d'))                      return 'Today';
        if ($d === date('Y-m-d', strtotime('-1 day'))) return 'Yesterday';
        return date('d/m/Y', strtotime($datetime));
    }
}

if (!function_exists('activity_icon')) {
    // Returns the icon markup (FontAwesome class or inline SVG) for a top-up type / product name
    function activity_icon($type, $label) {
        $l  = mb_strtolower((string)$label);
        $fa = function ($c) { return '<span class="icon solid ' . $c . '"></span>'; };

        // Custom SVGs (FontAwesome has no peanut / saucisson); they inherit the circle colour
        $svg_peanut = '<svg viewBox="0 0 24 24" aria-hidden="true"><g transform="rotate(-45 12 12)" fill="currentColor">'
            . '<ellipse cx="7.5" cy="12" rx="5.5" ry="5"/><ellipse cx="16.5" cy="12" rx="5.5" ry="5"/></g>'
            . '<g fill="rgba(0,0,0,.35)"><circle cx="6.5" cy="15" r=".8"/><circle cx="9" cy="17" r=".8"/>'
            . '<circle cx="15" cy="7" r=".8"/><circle cx="17.5" cy="9" r=".8"/></g></svg>';
        $svg_saucisson = '<svg viewBox="0 0 24 24" aria-hidden="true"><g transform="rotate(-30 12 12)">'
            . '<rect x="4" y="8.5" width="16" height="7" rx="3.5" fill="currentColor"/>'
            . '<path d="M4 12H1.5M20 12h2.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>'
            . '<path d="M9 9.5v5M12.5 9.5v5M16 9.5v5" stroke="rgba(0,0,0,.35)" stroke-width="1.2" stroke-linecap="round"/></g></svg>';

        $svg_shot = '<svg viewBox="0 0 24 24" aria-hidden="true">'
            . '<path d="M5.5 3h13l-1.7 16.6a2 2 0 0 1-2 1.8H9.2a2 2 0 0 1-2-1.8z" fill="currentColor"/>'
            . '<path d="M6.6 8.5h10.8" stroke="rgba(0,0,0,.35)" stroke-width="1.3" stroke-linecap="round"/></svg>';

        if ($type === 'PURCHASE') {
            $map = [
                '/member|cotisation|adh[eé]sion|licen[cs]e/' => $fa('fa-id-card'),
                '/peanut|cacahu[eè]te|chips/'                => $svg_peanut,
                '/saucisson|sausage/'                        => $svg_saucisson,
                '/beer|bi[eè]re|soft/'                       => $fa('fa-beer'),
                '/cocktail|coktail/'                         => $fa('fa-cocktail'),
                '/repas|meal|food/'                          => $fa('fa-utensils'),
                '/glaci[eè]re|fridge|cooler/'                => $fa('fa-snowflake'),
                '/sho{1,2}t/'                                => $svg_shot,
            ];
            foreach ($map as $re => $html) {
                if (preg_match($re, $l)) return $html;
            }
            return $fa('fa-supplierping-basket');
        }
        if (preg_match('/refund|rembours/', $l))                    return $fa('fa-undo');
        if (preg_match('/cash|esp[eè]ces?/', $l))                   return $fa('fa-money-bill-wave');
        if (preg_match('/sumup|stripe|card|carte|cb/', $l))         return $fa('fa-credit-card');
        if (preg_match('/bank|banque|transfer|virement|wire/', $l)) return $fa('fa-university');
        return $fa('fa-coins'); // unknown top-up type
    }
}

$state_class = $global_total < 0 ? 'is-negative' : 'is-positive';
?>

<article id="cashflow">
    <h2 class="major">Cash Flow</h2>

    <style>
        #cashflow { --ok: rgb(42, 201, 134); --bad: rgb(255, 95, 109); --line: rgba(255,255,255,.14); --soft: rgba(255,255,255,.06); }
        #cashflow .num { font-variant-numeric: tabular-nums; }

        /* Balance */
        #cashflow .w-balance { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 1.5rem;
            padding: 1.75rem; border: 1px solid var(--line); border-radius: .75rem; background: var(--soft);
            border-left: 6px solid var(--ok); margin-bottom: 1.25rem; }
        #cashflow .w-balance.is-negative { border-left-color: var(--bad); }
        #cashflow .w-name { margin: 0 0 .25rem; font-size: .95rem; opacity: .8; }
        #cashflow .w-amount { margin: 0; font-size: 3.25rem; line-height: 1; font-weight: 600; letter-spacing: -.02em; color: var(--ok); }
        #cashflow .is-negative .w-amount { color: var(--bad); }
        #cashflow .w-status { margin: .6rem 0 0; font-size: .9rem; color: var(--ok); }
        #cashflow .is-negative .w-status { color: var(--bad); font-weight: 600; }

        /* Stats */
        #cashflow .w-stats { display: flex; gap: 2rem; }
        #cashflow .w-stat span { display: block; font-size: .8rem; opacity: .7; }
        #cashflow .w-stat strong { font-size: 1.15rem; }
        #cashflow .w-stat .in  { color: var(--ok); }
        #cashflow .w-stat .out { color: var(--bad); }

        /* History */
        #cashflow .w-history h3 { margin-bottom: .5rem; }
        #cashflow .w-day { margin: 1.75rem 0 .4rem; font-size: .85rem; letter-spacing: 0; text-transform: none; opacity: .65; }
        #cashflow .w-row { display: grid; grid-template-columns: 2.5rem 1fr auto; align-items: center; gap: 1rem;
            padding: .85rem 0; border-bottom: 1px solid var(--line); }
        #cashflow .w-ico { width: 2.5rem; height: 2.5rem; border-radius: 50%; display: grid; place-items: center; font-size: .95rem;
            background: rgba(42,201,134,.16); color: var(--ok); }
        #cashflow .w-row.out .w-ico { background: rgba(255,95,109,.16); color: var(--bad); }
        #cashflow .w-ico .icon:before { margin: 0; }
        #cashflow .w-ico svg { width: 1.25rem; height: 1.25rem; display: block; }
        #cashflow .w-label { font-weight: 600; line-height: 1.3; }
        #cashflow .w-meta { font-size: .82rem; opacity: .65; margin-top: .15rem; }
        #cashflow .w-val { font-weight: 600; font-size: 1.05rem; color: var(--ok); white-space: nowrap; }
        #cashflow .w-row.out .w-val { color: var(--bad); }
        #cashflow .w-receipt { display: inline-block; margin-top: .3rem; font-size: .8rem; text-decoration: none;
            border-bottom: 1px dashed currentColor; color: inherit; opacity: .85; }
        #cashflow .w-row.in .w-receipt { color: var(--ok); }
        #cashflow .w-row.out .w-receipt { color: var(--bad); }
        #cashflow .w-pager { display: flex; justify-content: center; align-items: center; gap: 1rem; margin-top: 2rem; }
        #cashflow .w-empty { text-align: center; padding: 2.5rem 0; opacity: .7; }
        #cashflow .w-net { display: flex; justify-content: space-between; padding: 1.1rem 0 0; font-weight: 600; }

        /* Filters */
        #cashflow .w-filters { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem 1rem; margin: .5rem 0 1rem; }
        #cashflow .w-chips { display: flex; flex-wrap: wrap; gap: .5rem; }
        #cashflow .w-chip { display: inline-block; padding: .35rem .95rem; border: 1px solid var(--line); border-radius: 999px;
            font-size: .85rem; text-decoration: none; color: inherit; }
        #cashflow .w-chip.is-active { background: rgba(255,255,255,.18); border-color: rgba(255,255,255,.5); font-weight: 600; }
        #cashflow .w-supplier { display: flex; flex-wrap: wrap; align-items: center; gap: .6rem; margin: 0; }
        #cashflow .w-supplier select { min-width: 14rem; margin: 0; }
        #cashflow .w-supplier .button { margin: 0; }

        @media (max-width: 480px) {
            #cashflow .w-amount { font-size: 2.6rem; }
            #cashflow .w-stats { width: 100%; justify-content: space-between; }
        }
    </style>

    <!-- Global total -->
    <section class="w-balance <?= $state_class ?>">
        <div>
            <p class="w-name">Total balance</p>
            <h4 class="w-amount num"><?= eur($global_total, true) ?></h4>
        </div>
        <div class="w-stats">
            <div class="w-stat"><span>Money in</span><strong class="in num"><?= eur($global_in, true) ?></strong></div>
            <div class="w-stat"><span>Money out</span><strong class="out num"><?= eur($global_out) ?></strong></div>
        </div>
    </section>

    <!-- History -->
    <section class="w-history">
        <h3>Transactions</h3>

        <div class="w-filters">
            <div class="w-chips">
                <?php foreach ($kinds as $k => $label): ?>
                    <a href="<?= htmlspecialchars(cf_url($k, '')) ?>"
                       class="w-chip<?= $kind === $k ? ' is-active' : '' ?>"><?= htmlspecialchars($label) ?></a>
                <?php endforeach; ?>
            </div>

            <?php if ($kind === 'purchase' && !empty($suppliers)): ?>
                <form method="get" action="?#cashflow" class="w-supplier">
                    <input type="hidden" name="kind" value="purchase">
                    <select name="supplier" aria-label="supplier" onchange="this.form.submit()">
                        <option value="">All suppliers</option>
                        <?php foreach ($suppliers as $sh): ?>
                            <option value="<?= htmlspecialchars($sh['supplier']) ?>"<?= $sh['supplier'] === $supplier ? ' selected' : '' ?>>
                                <?= htmlspecialchars($sh['supplier']) ?> (<?= (int)$sh['RECEIPTS'] ?> receipt<?= (int)$sh['RECEIPTS'] > 1 ? 's' : '' ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if ($supplier !== '' && $supplier_receipts > 0): ?>
                        <a class="button small icon solid fa-download"
                           href="cashflow_receipts?supplier=<?= urlencode($supplier) ?>">Download receipts (<?= $supplier_receipts ?>)</a>
                    <?php elseif ($supplier !== ''): ?>
                        <span class="w-meta">No receipt for this supplier</span>
                    <?php endif; ?>
                </form>
            <?php endif; ?>

            <?php if ($kind === 'topup' && !empty($topup_types)): ?>
                <form method="get" action="?#cashflow" class="w-supplier">
                    <input type="hidden" name="kind" value="topup">
                    <select name="type" aria-label="top-up type" onchange="this.form.submit()">
                        <option value="0">All types</option>
                        <?php foreach ($topup_types as $tt): ?>
                            <option value="<?= (int)$tt['ID_TOPUP_TYPE'] ?>"<?= (int)$tt['ID_TOPUP_TYPE'] === $topup_type ? ' selected' : '' ?>>
                                <?= htmlspecialchars($tt['NAME']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </form>
            <?php endif; ?>
        </div>

        <?php if ($filtered): ?>
            <div class="w-net">
                <span class="num"><?= $total_rows ?> transaction<?= $total_rows > 1 ? 's' : '' ?></span>
                <span class="num"><?= eur($filtered_net, true) ?></span>
            </div>
        <?php endif; ?>

        <?php if (empty($cash_flow)): ?>
            <p class="w-empty"><?= $filtered ? 'No transaction matches this filter.' : 'No activity yet.' ?></p>
        <?php else: ?>
            <?php $current_day = null; ?>
            <?php foreach ($cash_flow as $tr): ?>
                <?php
                    $is_in = $tr['AMOUNT'] > 0;
                    $day   = date('Y-m-d', strtotime($tr['CREATED_AT']));
                    $who   = trim($tr['FIRST_NAME'] . ' ' . ($tr['LAST_NAME'] ?? ''));
                    $by    = trim(($tr['BY_FIRST_NAME'] ?? '') . ' ' . ($tr['BY_LAST_NAME'] ?? ''));
                    $type  = $is_in ? 'TOPUP' : 'PURCHASE';
                ?>
                <?php if ($day !== $current_day): $current_day = $day; ?>
                    <h5 class="w-day"><?= htmlspecialchars(day_label($tr['CREATED_AT'])) ?></h5>
                <?php endif; ?>

                <div class="w-row <?= $is_in ? 'in' : 'out' ?>">
                    <div class="w-ico" aria-hidden="true">
                        <?= activity_icon($type, $tr['LABEL']) ?>
                    </div>
                    <div>
                        <div class="w-label"><?= htmlspecialchars($who) ?></div>
                        <div class="w-meta num">
                            <?php if (!empty($tr['LABEL'])): ?><?= htmlspecialchars($tr['LABEL']) ?> · <?php endif; ?>
                            <?= date('H:i', strtotime($tr['CREATED_AT'])) ?>
                            <?php if ($by !== ''): ?>· by <?= htmlspecialchars($by) ?><?php endif; ?>
                        </div>
                        <?php if (!empty($tr['RECEIPT_PATH'])): ?>
                            <a href="javascript:void(0);" class="w-receipt"
                               onclick="viewReceipt(<?= htmlspecialchars(json_encode($tr['RECEIPT_PATH']), ENT_QUOTES) ?>)">
                                <i class="fa fa-paperclip"></i> Receipt
                            </a>
                        <?php endif; ?>
                    </div>
                    <div class="w-val num"><?= eur($tr['AMOUNT'], true) ?></div>
                </div>
            <?php endforeach; ?>

            <div class="w-pager">
                <?php if ($page > 1): ?>
                    <a href="<?= htmlspecialchars(cf_url($kind, $supplier, $page - 1, $topup_type)) ?>" class="button small">Previous</a>
                <?php endif; ?>
                <span class="num">Page <?= $page ?> / <?= $total_pages ?></span>
                <?php if ($page < $total_pages): ?>
                    <a href="<?= htmlspecialchars(cf_url($kind, $supplier, $page + 1, $topup_type)) ?>" class="button small">Next</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </section>
</article>