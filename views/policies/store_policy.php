<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../services/DeliveryPolicy.php';

$pageTitle = 'Delivery, Pickup & Returns | Bintu Évora Fragrances';
$pageDescription = 'Delivery rates, pickup details, payment options, and customer support for Bintu Évora Fragrances.';
$baseUrl = rtrim(APP_BASE_URL, '/');

require_once __DIR__ . '/../../includes/header.php';
?>

<main class="policy-page">
    <span class="section-label">CUSTOMER INFORMATION</span>
    <h1>Delivery, Pickup & Returns</h1>
    <p>
        Bintu Évora Fragrances is based at Nima Market, Accra, Ghana, and
        serves retail customers and bulk buyers across Ghana.
    </p>

    <section>
        <h2>Delivery</h2>
        <p>
            Delivery is available across Ghana. The checkout fee is based on
            the selected region. Delivery may take up to one day, depending on
            the destination.
        </p>
        <div class="policy-fee-table-wrap">
            <table class="policy-fee-table">
                <thead>
                    <tr><th>Region</th><th>Delivery fee</th></tr>
                </thead>
                <tbody>
                    <?php foreach (DeliveryPolicy::regionFees() as $region => $fee): ?>
                        <tr>
                            <td><?= htmlspecialchars($region, ENT_QUOTES, 'UTF-8'); ?></td>
                            <td>GHS <?= number_format($fee, 2); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section>
        <h2>Order pickup</h2>
        <p>
            Customers may collect orders from Bintu Évora Fragrances at
            Nima Market, Accra, between 9:00 AM and 5:00 PM.
        </p>
    </section>

    <section>
        <h2>Payment</h2>
        <p>
            Paystack hosted checkout offers card and Mobile Money payment
            options, including Telecel when enabled and available. Payment
            options depend on the Paystack account and transaction. Online
            product payments are confirmed before the order is processed.
            Customers may include the delivery fee in that payment or pay the
            delivery fee in cash when the order arrives.
        </p>
    </section>

    <section>
        <h2>Order accuracy and returns</h2>
        <p>
            Please review your order and contact details before placing it.
            For damaged, incorrect, or unsatisfactory orders, contact the
            business. Return and refund requests are reviewed individually
            in line with applicable consumer protection requirements.
        </p>
    </section>

    <section>
        <h2>Contact and location</h2>
        <p>
            <a href="mailto:<?= htmlspecialchars(APP_SUPPORT_EMAIL, ENT_QUOTES, 'UTF-8'); ?>">
                <?= htmlspecialchars(APP_SUPPORT_EMAIL, ENT_QUOTES, 'UTF-8'); ?>
            </a><br>
            <a href="tel:<?= htmlspecialchars(preg_replace('/\s+/', '', APP_SUPPORT_PHONE), ENT_QUOTES, 'UTF-8'); ?>">
                <?= htmlspecialchars(APP_SUPPORT_PHONE, ENT_QUOTES, 'UTF-8'); ?>
            </a><br>
            Nima Market, Accra, Ghana
        </p>
    </section>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
