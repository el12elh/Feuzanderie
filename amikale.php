<?php
include 'security.php';
?>

<article id="amikale">
    <h2 class="major">Amikale</h2>

    <style>
        #amikale { --ok: rgb(42, 201, 134); --bad: rgb(255, 95, 109); --line: rgba(255,255,255,.14); --soft: rgba(255,255,255,.06); }
        #amikale .num { font-variant-numeric: tabular-nums; }

        /* History */
        #amikale .w-history h3 { margin-bottom: .5rem; }
        #amikale .w-day { margin: 1.75rem 0 .4rem; font-size: .85rem; letter-spacing: 0; text-transform: none; opacity: .65; }
        #amikale .w-row { display: grid; grid-template-columns: 2.5rem 1fr auto; align-items: center; gap: 1rem;
            padding: .85rem 0; border-bottom: 1px solid var(--line); }
        #amikale .w-ico { width: 2.5rem; height: 2.5rem; border-radius: 50%; display: grid; place-items: center; font-size: .95rem;
            background: rgba(42,201,134,.16); color: var(--ok); }
        #amikale .w-row.out .w-ico { background: rgba(255,95,109,.16); color: var(--bad); }
        #amikale .w-ico .icon:before { margin: 0; }
        #amikale .w-ico svg { width: 1.25rem; height: 1.25rem; display: block; }
        #amikale .w-label { font-weight: 600; line-height: 1.3; }
        #amikale .w-meta { font-size: .82rem; opacity: .65; margin-top: .15rem; }
        #amikale .w-val { font-weight: 600; font-size: 1.05rem; color: var(--ok); white-space: nowrap; }
        #amikale .w-row.out .w-val { color: var(--bad); }
        #amikale .w-empty { text-align: center; padding: 2.5rem 0; opacity: .7; }
        #amikale .w-net { display: flex; justify-content: space-between; padding: 1.1rem 0 0; font-weight: 600; }

        #amikale .am-card { border: 1px solid var(--line); border-radius: .75rem; background: var(--soft);
            padding: 1.5rem 1.5rem 1.25rem; margin-bottom: 1.25rem; }
        #amikale .am-card h3 { display: flex; align-items: center; gap: .6rem; margin: 0 0 .25rem; font-size: 1.15rem; }
        #amikale .am-card h3 .icon:before { margin: 0; }
        #amikale .am-hint { margin: 0 0 1.25rem; font-size: .85rem; opacity: .65; }
        #amikale .am-card label { text-transform: none; letter-spacing: 0; font-size: .85rem; font-weight: 600; margin: 0 0 .4rem; opacity: .85; }
        #amikale .am-card button.fit { width: 100%; }

        #amikale .am-card button.primary:hover { filter: brightness(1.08); }
        #amikale .am-card button.primary:active { filter: brightness(.94); }

        /* Product tiles */
        #amikale .am-products { display: grid; grid-template-columns: repeat(auto-fill, minmax(8.5rem, 1fr)); gap: .75rem; }
        #amikale .am-prod { display: flex; flex-direction: column; align-items: center; text-align: center; gap: .35rem;
            padding: .9rem .6rem; border: 1px solid var(--line); border-radius: .75rem; background: var(--soft);
            transition: border-color .15s, background .15s, transform .15s; }
        #amikale .am-prod .w-ico { width: 3rem; height: 3rem; font-size: 1.15rem; }
        #amikale .am-prod .w-ico { background: #2457d6; color: #ffd43b; }
        #amikale .am-prod .w-ico svg { width: 1.5rem; height: 1.5rem; }
        #amikale .am-prod-name { font-weight: 600; font-size: .9rem; line-height: 1.2; }
        #amikale .am-prod-price { font-size: .8rem; opacity: .65; }
        #amikale .am-prod.active { border-color: #6c93e8; background: rgba(108,147,232,.10); transform: translateY(-2px); }

        /* Stepper */
        #amikale .am-qty { display: flex; align-items: center; gap: .3rem; margin-top: .3rem; }
        #amikale .am-qty button { width: 2rem; height: 2rem; min-width: 0; padding: 0; line-height: 1; border-radius: 50%;
            display: grid; place-items: center; font-size: 1.1rem; box-shadow: inset 0 0 0 1px var(--line);
            touch-action: manipulation; -webkit-user-select: none; user-select: none; }
        #amikale .am-qty input { width: 2.6rem; height: 2rem; padding: 0; text-align: center; -moz-appearance: textfield; }
        #amikale .am-qty input::-webkit-outer-spin-button,
        #amikale .am-qty input::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }

        /* Top-up method tiles (radio) */
        #amikale .am-types { display: grid; grid-template-columns: repeat(auto-fill, minmax(6.5rem, 1fr)); gap: .75rem; }
        #amikale .am-card label.am-type { position: relative; display: flex; flex-direction: column; align-items: center; text-align: center; gap: .4rem;
            margin: 0; padding: .9rem .5rem; opacity: 1; cursor: pointer; border: 1px solid var(--line); border-radius: .75rem; background: var(--soft);
            transition: border-color .15s, background .15s, transform .15s; -webkit-user-select: none; user-select: none; touch-action: manipulation; }
        #amikale .am-type input { position: absolute; opacity: 0; width: 1px; height: 1px; margin: 0; float: none; z-index: auto; pointer-events: none; }
        #amikale .am-type .w-ico { width: 3rem; height: 3rem; font-size: 1.15rem; background: #2457d6; color: #ffd43b; }
        #amikale .am-type .w-ico svg { width: 1.5rem; height: 1.5rem; }
        #amikale .am-type-name { font-weight: 600; font-size: .85rem; line-height: 1.2; }
        #amikale .am-type:hover { border-color: rgba(108,147,232,.5); }
        #amikale .am-type.active { border-color: #6c93e8; background: rgba(108,147,232,.10); transform: translateY(-2px); }
        #amikale .am-type.active .w-ico { background: #ffd43b; color: #2457d6; }
        #amikale .am-type:focus-within { outline: 2px solid #6c93e8; outline-offset: 2px; }

        /* Summary bar */
        #amikale .am-cart { display: flex; justify-content: space-between; align-items: center; gap: 1rem;
            padding: .9rem 1.1rem; border: 1px dashed var(--line); border-radius: .75rem; font-size: .9rem; }
        #amikale .am-cart strong { font-size: 1.25rem; color: #6c93e8; font-weight: 700; }

        #amikale .w-receipt { display: inline-block; margin-top: .3rem; font-size: .8rem; text-decoration: none;
            border-bottom: 1px dashed currentColor; }
        #amikale .w-row.in .w-receipt { color: var(--ok); }
        #amikale .w-row.out .w-receipt { color: var(--bad); }
        #amikale .am-download { margin-top: 1.5rem; }

        @media (max-width: 736px) {
            #amikale .am-card { padding: 1.25rem 1rem 1rem; }
        }
    </style>

    <!-- Toast -->
    <div class="toast-container toast">
        <span class="toast-message"></span>
        <div class="toast-progress"></div>
    </div>

    <!-- =================== Sell Product =================== -->
    <section id="sell-product" class="am-card am-sell">
        <h3><span class="icon solid fa-shopping-cart"></span> Sell products</h3>
        <p class="am-hint">Pick one or more members, then add articles with +/- Each selected member is charged the full basket.</p>
        <form method="post" id="sellForm">
            <div class="fields">
                <div class="field">
                    <label for="members">Members</label>
                    <select id="members" name="id_customer[]" multiple required>
                        <?php foreach ($customers_1 as $c):
                            $plus = $c['BALANCE'] > 0 ? '+' : '';
                        ?>
                        <option value="<?= $c['ID_CUSTOMER']; ?>"
                                data-balance="<?= htmlspecialchars($c['BALANCE'], ENT_QUOTES, 'UTF-8'); ?>"
                                data-trusted="<?= (int)$c['IS_TRUSTED']; ?>">
                            <?= htmlspecialchars($c['FIRST_NAME'] . ' ' . $c['LAST_NAME']) . ' ' . eur($c['BALANCE'], true); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label>Articles</label>
                    <div class="am-products" id="amProducts">
                        <?php foreach ($products as $p): ?>
                        <div class="am-prod" data-price="<?= htmlspecialchars($p['PRICE'], ENT_QUOTES, 'UTF-8'); ?>">
                            <div class="w-ico" aria-hidden="true"><?= activity_icon('PURCHASE', $p['NAME']) ?></div>
                            <div class="am-prod-name"><?= htmlspecialchars($p['NAME']) ?></div>
                            <div class="am-prod-price num"><?= eur($p['PRICE']) ?></div>
                            <div class="am-qty">
                                <button type="button" class="am-minus" aria-label="Remove one">−</button>
                                <input type="number" class="num" name="items[<?= (int)$p['ID_PRODUCT'] ?>]"
                                       value="0" min="0" max="500" inputmode="numeric" aria-label="Quantity">
                                <button type="button" class="am-plus" aria-label="Add one">+</button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="field">
                    <div class="am-cart" id="amCart">
                        <span id="amCartInfo">No article selected</span>
                        <strong class="num" id="amCartTotal">0€</strong>
                    </div>
                </div>

                <input type="hidden" name="token" value="<?= $_SESSION['submit_token']; ?>">
                <div class="field">
                    <button type="submit" name="sell" class="primary fit">
                        <i class="fa fa-shopping-cart"></i> Sell
                    </button>
                </div>
            </div>
        </form>
    </section>

    <!-- =================== Top-Up Wallet =================== -->
    <section id="topup-wallet" class="am-card am-topup">
        <h3><span class="icon solid fa-wallet"></span> Top up a wallet</h3>
        <p class="am-hint">Pick a member, an amount, then tap the payment method to choose how it was paid.</p>
        <form method="post">
            <div class="fields">
                <div class="field">
                    <label for="topup-member">Member</label>
                    <select name="id_customer" id="topup-member" class="js-member" required>
                        <option value="">-- Select Member --</option>
                        <?php foreach ($customers_2 as $c):
                            $plus = $c['BALANCE'] > 0 ? '+' : '';
                        ?>
                        <option value="<?= $c['ID_CUSTOMER']; ?>">
                            <?= htmlspecialchars($c['FIRST_NAME'] . ' ' . $c['LAST_NAME']) . ' ' . eur($c['BALANCE'], true); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="amount">Amount</label>
                    <select name="amount" id="amount" required>
                        <option value="">-- Select Amount --</option>
                        <?php for ($i = 1; $i <= 200; $i++): ?>
                        <option value="<?= $i ?>">+<?= $i ?>€</option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="field">
                    <label>Method</label>
                    <div class="am-types" id="amTypes">
                        <?php foreach ($topup_types as $t): ?>
                        <label class="am-type">
                            <input type="radio" name="id_type" value="<?= (int)$t['ID_TOPUP_TYPE']; ?>" required>
                            <span class="w-ico" aria-hidden="true"><?= activity_icon('TOPUP', $t['NAME']) ?></span>
                            <span class="am-type-name"><?= htmlspecialchars($t['NAME']); ?></span>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>
                <input type="hidden" name="token" value="<?= $_SESSION['submit_token']; ?>">
                <div class="field">
                    <button type="submit" name="do_topup" class="primary fit">
                        <i class="fa fa-wallet"></i> Top up
                    </button>
                </div>
            </div>
        </form>
    </section>

    <!-- =================== Purchase =================== -->
    <section id="purchase" class="am-card am-expense">
        <h3><span class="icon solid fa-receipt"></span> Record an expense</h3>
        <p class="am-hint">Money spent by Amikale: stock, restaurant, bar&hellip; Attach the receipt if you have one.</p>
        <form method="post" enctype="multipart/form-data">
            <div class="fields">
                <div class="field">
                    <label for="comment">What was it for?</label>
                    <input type="text" name="comment" id="comment" maxlength="100" placeholder="Stock, Resto, Bar, etc." required />
                </div>
                <div class="field half">
                    <label for="expense-amount">Amount (€)</label>
                    <input type="number" name="amount" id="expense-amount" step="0.01" placeholder="0" min="1" required />
                </div>
                <div class="field half">
                    <label for="receipt">Receipt (optional)</label>
                    <input type="file" name="receipt" id="receipt" accept="image/*,.pdf" />
                </div>
                <input type="hidden" name="token" value="<?= $_SESSION['submit_token']; ?>">
                <div class="field">
                    <button type="submit" name="do_purchase" class="primary fit">
                        <i class="fa fa-receipt"></i> Save expense
                    </button>
                </div>
            </div>
        </form>
    </section>

    <!-- =================== Latest Transactions =================== -->
    <section id="latest-transactions" class="w-history">
        <h3>Last 24 hours</h3>

        <?php if (empty($transactions)): ?>
            <p class="w-empty">No transactions in the last 24 hours.</p>
        <?php else: ?>
            <?php $current_day = null; ?>
            <?php foreach ($transactions as $tr): ?>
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
        <?php endif; ?>

        <ul class="actions am-download">
            <li><a href="export_transactions" class="button primary icon solid fa-download">Download all transactions</a></li>
        </ul>
    </section>
</article>